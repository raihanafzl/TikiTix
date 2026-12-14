<?php

namespace App\Services\Midtrans;

/**
 * Pembatas ke API Midtrans Snap agar bisa diganti versi palsu di test.
 */
interface SnapGateway
{
    /**
     * Buat transaksi Snap dan kembalikan snap_token.
     *
     * @throws \Throwable jika Midtrans menolak atau tidak bisa dihubungi
     */
    public function createToken(array $params): string;

    /**
     * Ambil status transaksi langsung dari API Midtrans (GET /v2/{order_id}/status).
     *
     * @return array<string, mixed>|null null jika transaksi belum ada di Midtrans
     *                                   (pembeli belum memilih/menyelesaikan pembayaran)
     *
     * @throws \Throwable jika Midtrans menolak atau tidak bisa dihubungi
     */
    public function transactionStatus(string $orderId): ?array;
}
