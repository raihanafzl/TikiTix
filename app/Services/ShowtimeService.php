<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Film;
use App\Models\Showtime;
use App\Models\Studio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ShowtimeService
{
    // jeda bersih-bersih studio (menit)
    public const CLEANING_MINUTES = 15;

    /**
     * waktu studio kepakai: mulai sampai selesai + jeda
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function window(int $durationMin, string $date, string $time): array
    {
        $start = CarbonImmutable::parse($date.' '.$time);

        return [$start, $start->addMinutes($durationMin + self::CLEANING_MINUTES)];
    }

    /**
     * cari jadwal yg bentrok di studio yg sama (cek H-1 sampai H+1 buat yg lewat tengah malam)
     */
    public function findConflict(int $studioId, int $filmId, string $date, string $time, ?int $ignoreId = null): ?Showtime
    {
        $film = Film::findOrFail($filmId);
        [$start, $end] = $this->window($film->duration_min, $date, $time);

        $day = CarbonImmutable::parse($date);

        $candidates = Showtime::with('film')
            ->where('studio_id', $studioId)
            // pakai whereDate biar aman di sqlite
            ->whereDate('show_date', '>=', $day->subDay()->toDateString())
            ->whereDate('show_date', '<=', $day->addDay()->toDateString())
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->get();

        foreach ($candidates as $other) {
            [$otherStart, $otherEnd] = $this->window(
                $other->film->duration_min,
                $other->show_date->toDateString(),
                $other->start_time,
            );

            if ($start->lt($otherEnd) && $otherStart->lt($end)) {
                return $other;
            }
        }

        return null;
    }

    public function conflictMessage(Showtime $other): string
    {
        [$start, $end] = $this->window(
            $other->film->duration_min,
            $other->show_date->toDateString(),
            $other->start_time,
        );

        return sprintf(
            'Jadwal bentrok dengan "%s" pada %s pukul %s–%s (termasuk jeda %d menit) di studio yang sama.',
            $other->film->title,
            $start->format('d/m/Y'),
            $start->format('H:i'),
            $end->format('H:i'),
            self::CLEANING_MINUTES,
        );
    }

    public function create(array $data): Showtime
    {
        return DB::transaction(function () use ($data) {
            $this->lockStudioAndCheck($data);

            return Showtime::create($data);
        });
    }

    public function update(Showtime $showtime, array $data): Showtime
    {
        $this->ensureNoBookings($showtime, 'diubah');

        return DB::transaction(function () use ($showtime, $data) {
            $this->lockStudioAndCheck($data, $showtime->id);

            $showtime->update($data);

            return $showtime;
        });
    }

    public function delete(Showtime $showtime): void
    {
        $this->ensureNoBookings($showtime, 'dihapus');

        $showtime->delete();
    }

    /**
     * lock studio dulu biar 2 simpan barengan ga lolos cek bentrok
     */
    private function lockStudioAndCheck(array $data, ?int $ignoreId = null): void
    {
        Studio::whereKey($data['studio_id'])->lockForUpdate()->firstOrFail();

        $conflict = $this->findConflict(
            (int) $data['studio_id'],
            (int) $data['film_id'],
            $data['show_date'],
            $data['start_time'],
            $ignoreId,
        );

        if ($conflict) {
            throw new BusinessRuleException($this->conflictMessage($conflict));
        }
    }

    private function ensureNoBookings(Showtime $showtime, string $action): void
    {
        if ($showtime->bookings()->exists()) {
            throw new BusinessRuleException("Jadwal ini sudah memiliki pemesanan sehingga tidak bisa {$action}.");
        }
    }
}
