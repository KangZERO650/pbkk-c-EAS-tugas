<?php

namespace App\Commands;

use App\Services\BookingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ReleaseExpiredBookings extends BaseCommand
{
    protected $group       = 'TIKETIN';
    protected $name        = 'bookings:release-expired';
    protected $description = 'Membatalkan booking Pending yang kedaluwarsa dan mengembalikan reserved_qty ke stok tersedia.';

    public function run(array $params): void
    {
        $service  = new BookingService();
        $released = $service->releaseExpiredBookings();

        CLI::write("Selesai: {$released} booking kedaluwarsa telah dilepas stoknya.", 'green');
    }
}
