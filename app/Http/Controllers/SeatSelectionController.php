<?php

namespace App\Http\Controllers;

use App\Http\Requests\SeatSelectionRequest;
use App\Models\Showtime;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SeatSelectionController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    public function show(Showtime $showtime): View
    {
        $showtime->load(['film', 'studio.cinema']);

        abort_if($showtime->startsAt()->lte(now()), 404);

        return view('seats.show', [
            'showtime' => $showtime,
            'rows' => $this->bookings->seatMap($showtime),
            'price' => $showtime->price(),
            'maxSeats' => BookingService::MAX_SEATS,
        ]);
    }

    /**
     * Status kursi terkini untuk polling di halaman pilih kursi.
     * Hanya tampilan: penentu akhir tetap unique (showtime_id, seat_id) + lockForUpdate saat hold().
     */
    public function status(Showtime $showtime): JsonResponse
    {
        if ($showtime->startsAt()->lte(now())) {
            return response()
                ->json(['message' => 'Jadwal sudah dimulai.'], 410)
                ->header('Cache-Control', 'no-store, private');
        }

        return response()
            ->json([
                'occupied' => $this->bookings->currentOccupiedSeatIds($showtime),
                'checked_at' => now()->toIso8601String(),
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(SeatSelectionRequest $request, Showtime $showtime): RedirectResponse
    {
        $booking = $this->bookings->hold($request->user(), $showtime, $request->seatIds());

        return redirect()
            ->route('checkout.show', $booking)
            ->with('success', 'Kursi berhasil ditahan selama '.BookingService::HOLD_MINUTES.' menit. Selesaikan pembayaran sebelum waktu habis.');
    }
}
