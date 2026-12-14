<?php

namespace Tests\Feature\Payment;

use App\Services\Midtrans\SnapGateway;
use RuntimeException;

/** Pengganti Midtrans di test: mencatat parameter, tidak memanggil jaringan. */
class FakeSnapGateway implements SnapGateway
{
    /** @var array<int, array> */
    public array $calls = [];

    public bool $fail = false;

    /** Respons GET status; null = transaksi belum ada (404). */
    public ?array $status = null;

    public bool $failStatus = false;

    /** @var array<int, string> order_id yang dicek statusnya */
    public array $statusChecks = [];

    public function createToken(array $params): string
    {
        if ($this->fail) {
            throw new RuntimeException('Access denied due to unauthorized transaction');
        }

        $this->calls[] = $params;

        return 'snap-token-'.count($this->calls);
    }

    public function transactionStatus(string $orderId): ?array
    {
        $this->statusChecks[] = $orderId;

        if ($this->failStatus) {
            throw new RuntimeException('cURL Error: Could not resolve host api.sandbox.midtrans.com');
        }

        return $this->status;
    }
}
