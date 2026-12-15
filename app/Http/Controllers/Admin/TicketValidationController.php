<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketValidationController extends Controller
{
    public function __construct(private TicketService $tickets)
    {
    }

    // halaman cek tiket, kalau ada ?kode= langsung divalidasi
    public function index(Request $request): View
    {
        $result = null;
        $code = null;

        if ($request->has('kode')) {
            $validated = $request->validate(
                ['kode' => ['required', 'string', 'max:30']],
                ['kode.required' => 'Masukkan kode booking.'],
            );

            $code = $this->tickets->normalizeCode($validated['kode']);
            $result = $this->tickets->validate($code);
        }

        return view('admin.tickets.index', compact('result', 'code'));
    }

    public function checkIn(Booking $booking): RedirectResponse
    {
        // tiket ga valid / udah dipakai -> balik dgn pesan error
        $this->tickets->checkIn($booking);

        return redirect()
            ->route('admin.tickets.index', ['kode' => $booking->booking_code])
            ->with('success', "Tiket {$booking->booking_code} berhasil ditandai masuk.");
    }
}
