<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// ubah booking pending yg lewat expires_at jadi expired + lepas kursinya, jalan tiap menit
class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Tandai booking pending yang lewat batas waktu sebagai expired dan bebaskan kursinya';

    public function handle(BookingService $bookings): int
    {
        $count = DB::transaction(fn () => $bookings->releaseExpired());

        $this->info("{$count} pemesanan kedaluwarsa dilepas.");

        return self::SUCCESS;
    }
}
