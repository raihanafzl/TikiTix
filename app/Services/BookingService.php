<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\SeatUnavailableException;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Seat;
use App\Models\Showtime;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    // lama kursi ditahan (menit)
    public const HOLD_MINUTES = 10;

    // max kursi sekali pesan
    public const MAX_SEATS = 8;

    /**
     * denah kursi per baris + status terisi
     *
     * @return Collection<string, Collection<int, array{seat: Seat, occupied: bool}>>
     */
    public function seatMap(Showtime $showtime): Collection
    {
        $occupied = array_flip($this->occupiedSeatIds($showtime));

        return $showtime->studio->seats()
            ->orderByRaw('LENGTH(row_label)')
            ->orderBy('row_label')
            ->orderBy('number')
            ->get()
            ->map(fn (Seat $seat) => ['seat' => $seat, 'occupied' => isset($occupied[$seat->id])])
            ->groupBy(fn (array $item) => $item['seat']->row_label);
    }

    /**
     * tahan kursi selama HOLD_MINUTES, lock showtime + unique di db biar ga double booking
     *
     * @param  array<int, int>  $seatIds
     *
     * @throws BusinessRuleException
     * @throws SeatUnavailableException
     */
    public function hold(User $user, Showtime $showtime, array $seatIds): Booking
    {
        $seatIds = array_values(array_unique(array_map('intval', $seatIds)));

        if ($seatIds === []) {
            throw new BusinessRuleException('Pilih minimal satu kursi.');
        }

        if (count($seatIds) > self::MAX_SEATS) {
            throw new BusinessRuleException('Maksimal '.self::MAX_SEATS.' kursi per pemesanan.');
        }

        try {
            return DB::transaction(function () use ($user, $showtime, $seatIds) {
                // lock jadwal biar antri satu-satu
                $showtime = Showtime::with('studio')->lockForUpdate()->findOrFail($showtime->id);

                if ($showtime->startsAt()->lte(now())) {
                    throw new BusinessRuleException('Jadwal ini sudah dimulai dan tidak bisa dipesan lagi.');
                }

                $this->releaseExpired($showtime);

                $seats = Seat::where('studio_id', $showtime->studio_id)->whereKey($seatIds)->get();

                if ($seats->count() !== count($seatIds)) {
                    throw new BusinessRuleException('Kursi yang dipilih tidak valid untuk jadwal ini.');
                }

                $taken = array_intersect($seatIds, $this->occupiedSeatIds($showtime));

                if ($taken !== []) {
                    throw SeatUnavailableException::forSeats(
                        $seats->whereIn('id', $taken)->map->code->sort()->values()->all()
                    );
                }

                $price = $showtime->price();

                $booking = Booking::create([
                    'user_id' => $user->id,
                    'showtime_id' => $showtime->id,
                    'booking_code' => $this->newBookingCode(),
                    'total_price' => $price * $seats->count(),
                    'status' => BookingStatus::Pending,
                    'expires_at' => now()->addMinutes(self::HOLD_MINUTES),
                ]);

                foreach ($seats as $seat) {
                    // kalau tetep lolos barengan, unique constraint nolak yg kedua
                    BookingSeat::create([
                        'booking_id' => $booking->id,
                        'showtime_id' => $showtime->id,
                        'seat_id' => $seat->id,
                        'price' => $price,
                    ]);
                }

                return $booking;
            });
        } catch (UniqueConstraintViolationException) {
            // udah di-rollback, ga ada booking setengah jadi
            throw SeatUnavailableException::forSeats([]);
        }
    }

    /**
     * pending yg lewat batas -> expired, kursinya dihapus biar kosong lagi
     */
    public function releaseExpired(?Showtime $showtime = null): int
    {
        $ids = Booking::query()
            ->where('status', BookingStatus::Pending)
            ->where('expires_at', '<=', now())
            ->when($showtime, fn (Builder $q) => $q->where('showtime_id', $showtime->id))
            ->lockForUpdate()
            ->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        BookingSeat::whereIn('booking_id', $ids)->delete();
        Booking::whereIn('id', $ids)->update(['status' => BookingStatus::Expired]);

        return $ids->count();
    }

    /**
     * kalau udah lewat expires_at langsung expired, ga nunggu scheduler
     */
    public function ensureFresh(Booking $booking): Booking
    {
        if ($booking->status !== BookingStatus::Pending || $booking->expires_at?->isFuture()) {
            return $booking;
        }

        DB::transaction(function () use ($booking) {
            $locked = Booking::lockForUpdate()->find($booking->id);

            if ($locked && $locked->status === BookingStatus::Pending && ! $locked->expires_at?->isFuture()) {
                $locked->bookingSeats()->delete();
                $locked->update(['status' => BookingStatus::Expired]);
            }
        });

        return $booking->refresh();
    }

    /**
     * id kursi yg terisi (paid / pending yg masih aktif)
     *
     * @return array<int, int>
     */
    /**
     * id kursi terisi buat endpoint status kursi
     *
     * @return list<int>
     */
    public function currentOccupiedSeatIds(Showtime $showtime): array
    {
        $ids = $this->occupiedSeatIds($showtime);
        sort($ids);

        return array_values($ids);
    }

    protected function occupiedSeatIds(Showtime $showtime): array
    {
        return BookingSeat::query()
            ->where('showtime_id', $showtime->id)
            ->whereHas('booking', function (Builder $q) {
                $q->where('status', BookingStatus::Paid)
                    ->orWhere(fn (Builder $p) => $p
                        ->where('status', BookingStatus::Pending)
                        ->where('expires_at', '>', now()));
            })
            ->pluck('seat_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function newBookingCode(): string
    {
        do {
            $code = 'TTX-'.Str::upper(Str::random(8));
        } while (Booking::where('booking_code', $code)->exists());

        return $code;
    }
}
