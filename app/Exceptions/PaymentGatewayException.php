<?php

namespace App\Exceptions;

use RuntimeException;

// gagal bikin transaksi di midtrans
class PaymentGatewayException extends RuntimeException
{
}
