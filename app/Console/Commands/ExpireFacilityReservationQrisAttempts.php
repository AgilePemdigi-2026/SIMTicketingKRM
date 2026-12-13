<?php

namespace App\Console\Commands;

use App\Models\FacilityReservationPaymentAttempt;
use Illuminate\Console\Command;

class ExpireFacilityReservationQrisAttempts extends Command
{
    protected $signature = 'reservations:expire-qris-attempts';

    protected $description = 'Menandai attempt QRIS reservasi yang sudah kedaluwarsa.';

    public function handle(): int
    {
        $expiredCount = FacilityReservationPaymentAttempt::query()
            ->where('status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update([
                'status' => 'expired',
            ]);

        $this->info(
            "{$expiredCount} attempt QRIS berhasil diperiksa dan ditandai kedaluwarsa."
        );

        return self::SUCCESS;
    }
}