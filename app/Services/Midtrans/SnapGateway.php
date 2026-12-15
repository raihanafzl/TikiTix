<?php

namespace App\Services\Midtrans;

/**
 * interface ke midtrans snap, biar di test bisa pakai versi palsu
 */
interface SnapGateway
{
    /**
     * bikin transaksi snap, return snap_token
     *
     * @throws \Throwable
     */
    public function createToken(array $params): string;

    /**
     * cek status transaksi ke midtrans
     *
     * @return array<string, mixed>|null null kalau transaksinya belum ada
     *
     * @throws \Throwable
     */
    public function transactionStatus(string $orderId): ?array;
}
