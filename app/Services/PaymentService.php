<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentChannel;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\InvalidSignatureException;
use App\Exceptions\PaymentGatewayException;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\Midtrans\SnapGateway;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PaymentService
{
    // status midtrans yg artinya udah bayar
    private const PAID_STATUSES = ['settlement'];

    // status midtrans yg artinya gagal / expired
    private const FAILED_STATUSES = ['expire', 'cancel', 'deny', 'failure'];

    public function __construct(
        private SnapGateway $gateway,
        private BookingService $bookings,
    ) {
    }

    /**
     * bikin snap_token buat booking pending. kalau metode bayarnya diganti,
     * order_id ditambah -2, -3 dst karena midtrans ga bisa pakai order_id yg sama
     *
     * @throws BusinessRuleException
     * @throws PaymentGatewayException
     */
    public function createSnapToken(Booking $booking, PaymentChannel $channel): string
    {
        $booking = $this->bookings->ensureFresh($booking);

        if ($booking->status !== BookingStatus::Pending) {
            throw new BusinessRuleException(match ($booking->status) {
                BookingStatus::Paid => 'Pemesanan ini sudah dibayar.',
                BookingStatus::Expired => 'Batas waktu pembayaran sudah lewat. Silakan pesan ulang.',
                default => 'Pemesanan ini tidak bisa dibayar.',
            });
        }

        return DB::transaction(function () use ($booking, $channel) {
            // lock biar double klik ga bikin 2 transaksi
            $booking = Booking::with(['payment', 'user', 'bookingSeats.seat', 'showtime.film'])
                ->lockForUpdate()
                ->findOrFail($booking->id);

            $payment = $booking->payment;

            if ($payment?->snap_token && $payment->channel === $channel) {
                return $payment->snap_token;
            }

            $orderId = $payment ? $this->nextOrderId($booking->booking_code, $payment->midtrans_order_id) : $booking->booking_code;

            try {
                $token = $this->gateway->createToken($this->snapParams($booking, $channel, $orderId));
            } catch (Throwable $e) {
                Log::error('Midtrans gagal membuat snap token', [
                    'booking_code' => $booking->booking_code,
                    'error' => $e->getMessage(),
                ]);

                throw new PaymentGatewayException('Layanan pembayaran sedang tidak dapat dihubungi. Silakan coba lagi.', previous: $e);
            }

            Payment::updateOrCreate(
                ['booking_id' => $booking->id],
                [
                    'midtrans_order_id' => $orderId,
                    'channel' => $channel,
                    'snap_token' => $token,
                    'status' => 'pending',
                ],
            );

            return $token;
        });
    }

    // TTX-AB12CD34, TTX-AB12CD34-2, TTX-AB12CD34-3, dst
    private function nextOrderId(string $bookingCode, ?string $currentOrderId): string
    {
        $attempt = preg_match('/^'.preg_quote($bookingCode, '/').'-(\d+)$/', (string) $currentOrderId, $m)
            ? (int) $m[1] + 1
            : 2;

        return "{$bookingCode}-{$attempt}";
    }

    /**
     * parameter snap. expiry ngikutin sisa waktu hold
     */
    public function snapParams(Booking $booking, PaymentChannel $channel, ?string $orderId = null): array
    {
        $title = Str::limit($booking->showtime->film->title, 30, '');

        $items = $booking->bookingSeats
            ->sortBy(fn ($bs) => $bs->seat->code, SORT_NATURAL)
            ->map(fn ($bs) => [
                'id' => 'SEAT-'.$bs->seat->code,
                'price' => (int) $bs->price,
                'quantity' => 1,
                'name' => Str::limit("Tiket {$title} - {$bs->seat->code}", 50, ''),
            ])
            ->values()
            ->all();

        $secondsLeft = max(0, (int) now()->diffInSeconds($booking->expires_at, false));

        return [
            'transaction_details' => [
                'order_id' => $orderId ?? $booking->booking_code,
                'gross_amount' => (int) $booking->total_price,
            ],
            'enabled_payments' => $channel->enabledPayments(),
            'item_details' => $items,
            'customer_details' => [
                'first_name' => $booking->user->name,
                'email' => $booking->user->email,
                'phone' => $booking->user->phone,
            ],
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => max(1, intdiv($secondsLeft, 60)),
            ],
            'callbacks' => [
                'finish' => route('bookings.show', $booking),
            ],
        ];
    }

    /**
     * proses webhook dari midtrans
     *
     * @return string
     *
     * @throws InvalidSignatureException
     * @throws ModelNotFoundException
     * @throws BusinessRuleException
     */
    public function handleNotification(array $payload): string
    {
        $this->verifySignature($payload);

        $orderId = (string) $payload['order_id'];

        return $this->applyTransaction($this->resolvePayment($orderId), $payload, $orderId);
    }

    /**
     * cek status langsung ke api midtrans lalu update booking, buat di localhost
     * yg webhooknya ga nyampe
     *
     * @throws BusinessRuleException
     * @throws PaymentGatewayException
     */
    public function syncStatus(Booking $booking): Booking
    {
        if ($booking->status !== BookingStatus::Pending) {
            return $booking;
        }

        $payment = $booking->payment()->first();

        if (! $payment?->midtrans_order_id) {
            throw new BusinessRuleException('Anda belum memulai pembayaran untuk pemesanan ini.');
        }

        try {
            $transaction = $this->gateway->transactionStatus($payment->midtrans_order_id);
        } catch (Throwable $e) {
            Log::error('Midtrans gagal mengecek status transaksi', [
                'booking_code' => $booking->booking_code,
                'order_id' => $payment->midtrans_order_id,
                'error' => $e->getMessage(),
            ]);

            throw new PaymentGatewayException('Status pembayaran belum bisa dicek. Silakan coba lagi.', previous: $e);
        }

        if ($transaction === null) {
            return $booking->refresh();
        }

        $result = $this->applyTransaction($payment, $transaction, $payment->midtrans_order_id);

        Log::info('Status Midtrans dicek manual', [
            'order_id' => $payment->midtrans_order_id,
            'transaction_status' => $transaction['transaction_status'] ?? null,
            'result' => $result,
        ]);

        return $booking->refresh();
    }

    /**
     * update status booking sesuai status dari midtrans
     *
     * @return string
     *
     * @throws BusinessRuleException
     */
    private function applyTransaction(Payment $payment, array $payload, string $orderId): string
    {
        return DB::transaction(function () use ($payment, $payload, $orderId) {
            $booking = Booking::lockForUpdate()->findOrFail($payment->booking_id);
            $payment->refresh();

            if ((int) round((float) $payload['gross_amount']) !== (int) $booking->total_price) {
                Log::warning('Notifikasi Midtrans: nominal tidak cocok', [
                    'order_id' => $payload['order_id'],
                    'gross_amount' => $payload['gross_amount'],
                    'total_price' => $booking->total_price,
                ]);

                throw new BusinessRuleException('Nominal pembayaran tidak sesuai dengan pemesanan.');
            }

            $transactionStatus = (string) ($payload['transaction_status'] ?? '');
            $fraudStatus = (string) ($payload['fraud_status'] ?? '');

            $isPaid = in_array($transactionStatus, self::PAID_STATUSES, true)
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept');
            $isFailed = in_array($transactionStatus, self::FAILED_STATUSES, true);
            $isCurrentOrder = $orderId === $payment->midtrans_order_id;

            if (! $isCurrentOrder && ! $isPaid) {
                // order lama (udah ganti metode), jangan sampe ngebatalin booking
                return 'notifikasi order lama, diabaikan';
            }

            if ($booking->status === BookingStatus::Paid) {
                if ($isPaid && ! $isCurrentOrder) {
                    Log::warning('Pembayaran ganda untuk booking yang sudah lunas: perlu refund manual', [
                        'booking_code' => $booking->booking_code,
                        'order_id' => $orderId,
                        'paid_order_id' => $payment->midtrans_order_id,
                    ]);

                    return 'pembayaran ganda, perlu refund manual';
                }

                // yg udah lunas jangan diubah lagi
                $payment->update(['status' => $transactionStatus, 'raw_response' => $payload]);

                return 'sudah lunas, diabaikan';
            }

            // ternyata order lama yg dibayar, pakai order ini
            $payment->update([
                'midtrans_order_id' => $orderId,
                'status' => $transactionStatus,
                'method' => $payload['payment_type'] ?? $payment->method,
                'raw_response' => $payload,
            ]);

            if ($isPaid) {
                if ($booking->status !== BookingStatus::Pending) {
                    // kursinya udah lepas
                    Log::warning('Pembayaran diterima untuk booking yang tidak lagi pending: perlu refund manual', [
                        'booking_code' => $booking->booking_code,
                        'booking_status' => $booking->status->value,
                        'transaction_status' => $transactionStatus,
                    ]);

                    return 'booking tidak pending, perlu refund manual';
                }

                $booking->update(['status' => BookingStatus::Paid, 'paid_at' => now()]);

                return 'booking lunas';
            }

            if ($isFailed && $booking->status === BookingStatus::Pending) {
                $booking->bookingSeats()->delete();
                $booking->update(['status' => BookingStatus::Expired]);

                return 'booking kedaluwarsa, kursi dilepas';
            }

            return 'tidak ada perubahan status booking';
        });
    }

    /**
     * cari payment dari order_id (bisa order baru atau yg lama)
     *
     * @throws ModelNotFoundException
     */
    private function resolvePayment(string $orderId): Payment
    {
        $payment = Payment::where('midtrans_order_id', $orderId)->first();

        if ($payment) {
            return $payment;
        }

        $codes = [$orderId];
        if (preg_match('/^(.+)-\d+$/', $orderId, $m)) {
            $codes[] = $m[1];
        }

        return Payment::whereHas('booking', fn ($q) => $q->whereIn('booking_code', $codes))->firstOrFail();
    }

    // sha512(order_id + status_code + gross_amount + server_key)
    public function verifySignature(array $payload): void
    {
        $serverKey = (string) config('services.midtrans.server_key');

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (! isset($payload[$field]) || ! is_scalar($payload[$field])) {
                throw new InvalidSignatureException("Field {$field} tidak ada.");
            }
        }

        if ($serverKey === '') {
            throw new InvalidSignatureException('MIDTRANS_SERVER_KEY belum diisi.');
        }

        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey);

        if (! hash_equals($expected, (string) $payload['signature_key'])) {
            throw new InvalidSignatureException('signature_key tidak cocok.');
        }
    }
}
