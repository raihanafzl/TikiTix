<?php

namespace Tests\Feature\Payment;

use App\Enums\BookingStatus;
use App\Models\BookingSeat;
use App\Models\User;

/**
 * Cek status pembayaran langsung ke Midtrans (POST /pesanan/{booking}/cek-status),
 * agar status ter-update walau webhook tidak bisa menjangkau server (localhost).
 */
class PaymentStatusSyncTest extends PaymentTestCase
{
    private function sync($booking)
    {
        return $this->actingAs($booking->user)->post(route('payments.sync', $booking));
    }

    public function test_pembayaran_lunas_di_midtrans_membuat_booking_lunas(): void
    {
        $booking = $this->bookingWithPayment();
        $this->gateway->status = $this->notification($booking, 'settlement', ['payment_type' => 'qris']);

        $this->sync($booking)
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHas('success', 'Pembayaran berhasil! E-ticket Anda sudah terbit.');

        $booking->refresh();
        $this->assertSame(BookingStatus::Paid, $booking->status);
        $this->assertNotNull($booking->paid_at);
        $this->assertSame('qris', $booking->payment->method);
        $this->assertSame('settlement', $booking->payment->status);
        $this->assertSame([$booking->booking_code], $this->gateway->statusChecks);
    }

    public function test_kartu_capture_accept_dianggap_lunas(): void
    {
        $booking = $this->bookingWithPayment();
        $this->gateway->status = $this->notification($booking, 'capture', ['fraud_status' => 'accept']);

        $this->sync($booking);

        $this->assertBookingStatus($booking, BookingStatus::Paid);
    }

    public function test_masih_pending_di_midtrans_booking_tetap_pending(): void
    {
        $booking = $this->bookingWithPayment();
        $this->gateway->status = $this->notification($booking, 'pending');

        $this->sync($booking)
            ->assertSessionHas('info', 'Pembayaran belum kami terima. Selesaikan pembayaran, lalu cek lagi.');

        $this->assertBookingStatus($booking, BookingStatus::Pending);
        $this->assertSame(2, BookingSeat::where('booking_id', $booking->id)->count());
    }

    public function test_transaksi_belum_ada_di_midtrans_booking_tetap_pending(): void
    {
        $booking = $this->bookingWithPayment();
        $this->gateway->status = null;

        $this->sync($booking)->assertSessionHas('info');

        $this->assertBookingStatus($booking, BookingStatus::Pending);
    }

    public function test_transaksi_kedaluwarsa_melepas_kursi(): void
    {
        $booking = $this->bookingWithPayment();
        $this->gateway->status = $this->notification($booking, 'expire');

        $this->sync($booking)
            ->assertSessionHas('error', 'Pembayaran gagal atau kedaluwarsa, kursi sudah dilepas. Silakan pesan ulang.');

        $this->assertBookingStatus($booking, BookingStatus::Expired);
        $this->assertSame(0, BookingSeat::where('booking_id', $booking->id)->count());
    }

    public function test_nominal_tidak_cocok_ditolak(): void
    {
        $booking = $this->bookingWithPayment();
        $this->gateway->status = $this->notification($booking, 'settlement', ['gross_amount' => '1000.00']);

        $this->sync($booking)->assertSessionHas('error', 'Nominal pembayaran tidak sesuai dengan pemesanan.');

        $this->assertBookingStatus($booking, BookingStatus::Pending);
    }

    public function test_midtrans_tidak_bisa_dihubungi_menampilkan_pesan(): void
    {
        $booking = $this->bookingWithPayment();
        $this->gateway->failStatus = true;

        $this->sync($booking)->assertSessionHas('error', 'Status pembayaran belum bisa dicek. Silakan coba lagi.');

        $this->assertBookingStatus($booking, BookingStatus::Pending);
    }

    public function test_belum_memulai_pembayaran_tidak_memanggil_midtrans(): void
    {
        $booking = $this->heldBooking();

        $this->sync($booking)->assertSessionHas('error', 'Anda belum memulai pembayaran untuk pemesanan ini.');

        $this->assertSame([], $this->gateway->statusChecks);
    }

    public function test_booking_sudah_lunas_tidak_memanggil_midtrans(): void
    {
        $booking = $this->bookingWithPayment();
        $booking->update(['status' => BookingStatus::Paid, 'paid_at' => now()]);

        $this->sync($booking)->assertSessionHas('success');

        $this->assertSame([], $this->gateway->statusChecks);
    }

    public function test_memakai_order_id_terbaru_setelah_ganti_metode(): void
    {
        $booking = $this->bookingWithPayment();
        $booking->payment->update(['midtrans_order_id' => $booking->booking_code.'-2']);
        $this->gateway->status = $this->notification($booking, 'settlement', ['order_id' => $booking->booking_code.'-2']);

        $this->sync($booking);

        $this->assertSame([$booking->booking_code.'-2'], $this->gateway->statusChecks);
        $this->assertBookingStatus($booking, BookingStatus::Paid);
    }

    public function test_user_lain_tidak_bisa_mengecek_booking_orang(): void
    {
        $booking = $this->bookingWithPayment();

        $this->actingAs(User::factory()->create())
            ->post(route('payments.sync', $booking))
            ->assertForbidden();

        $this->assertSame([], $this->gateway->statusChecks);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $booking = $this->bookingWithPayment();
        auth()->logout();

        $this->post(route('payments.sync', $booking))->assertRedirect(route('login'));
        $this->assertSame([], $this->gateway->statusChecks);
    }

    public function test_tombol_cek_status_tampil_untuk_booking_yang_sudah_mulai_bayar(): void
    {
        $booking = $this->bookingWithPayment();

        $this->actingAs($booking->user)->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('data-sync-status', false)
            ->assertSee('Cek status pembayaran');
    }

    public function test_tombol_cek_status_tidak_tampil_sebelum_mulai_bayar(): void
    {
        $belumBayar = $this->heldBooking();
        $this->actingAs($belumBayar->user)->get(route('bookings.show', $belumBayar))
            ->assertOk()
            ->assertDontSee('data-sync-status', false);
    }

    public function test_checkout_mengecek_status_otomatis_setelah_popup_snap(): void
    {
        $booking = $this->heldBooking();

        $this->actingAs($booking->user)->get(route('checkout.show', $booking))
            ->assertOk()
            ->assertSee('data-sync-form', false)
            ->assertSee(route('payments.sync', $booking), false)
            ->assertSee('onSuccess: () => this.$refs.syncForm.submit()', false);
    }
}
