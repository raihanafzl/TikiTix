<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Services\RecommendationService;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['user_id', 'showtime_id', 'booking_code', 'total_price', 'status', 'expires_at', 'paid_at', 'checked_in_at'])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        // Rekomendasi "Paling Laris" dihitung ulang begitu ada tiket yang lunas atau batal setelah lunas.
        static::saved(function (Booking $booking) {
            if ($booking->wasChanged('status') || $booking->wasRecentlyCreated) {
                if ($booking->status === BookingStatus::Paid || $booking->getOriginal('status') === BookingStatus::Paid) {
                    RecommendationService::forgetSales();
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'total_price' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'checked_in_at' => 'datetime',
        ];
    }

    /**
     * Status yang ditampilkan. Pending yang sudah lewat expires_at dianggap
     * kedaluwarsa meski scheduler bookings:expire belum sempat menandainya.
     */
    public function effectiveStatus(): BookingStatus
    {
        if ($this->status === BookingStatus::Pending && $this->expires_at?->lessThanOrEqualTo(now())) {
            return BookingStatus::Expired;
        }

        return $this->status;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function showtime(): BelongsTo
    {
        return $this->belongsTo(Showtime::class);
    }

    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
