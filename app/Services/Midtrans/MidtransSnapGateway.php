<?php

namespace App\Services\Midtrans;

use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use RuntimeException;

class MidtransSnapGateway implements SnapGateway
{
    public function __construct(
        private ?string $serverKey,
        private bool $isProduction,
    ) {
    }

    public function createToken(array $params): string
    {
        $this->configure();

        return Snap::getSnapToken($params);
    }

    public function transactionStatus(string $orderId): ?array
    {
        $this->configure();

        try {
            $response = Transaction::status($orderId);
        } catch (\Exception $e) {
            // 404: transaksi belum dibuat di Midtrans (metode bayar belum dipilih).
            if ((int) $e->getCode() === 404) {
                return null;
            }

            throw $e;
        }

        return json_decode(json_encode($response), true);
    }

    private function configure(): void
    {
        if (blank($this->serverKey)) {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diisi di .env.');
        }

        Config::$serverKey = $this->serverKey;
        Config::$isProduction = $this->isProduction;
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }
}
