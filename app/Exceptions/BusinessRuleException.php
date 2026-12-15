<?php

namespace App\Exceptions;

use RuntimeException;

// error aturan bisnis (misal hapus film yg masih ada jadwal), pesannya langsung ditampilin ke user
class BusinessRuleException extends RuntimeException
{
}
