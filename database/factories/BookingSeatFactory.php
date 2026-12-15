<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Seat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * pakai forBookingSeat() biar seat sama booking-nya cocok
 *
 * @extends Factory<BookingSeat>
 */
class BookingSeatFactory extends Factory
{
    public function definition(): array
    {
        return [
            'price' => 40000,
        ];
    }

    public function forBookingSeat(Booking $booking, Seat $seat): static
    {
        return $this->state(fn () => [
            'booking_id' => $booking->id,
            'showtime_id' => $booking->showtime_id,
            'seat_id' => $seat->id,
        ]);
    }
}
