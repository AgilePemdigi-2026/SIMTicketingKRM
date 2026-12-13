<?php

namespace App\Console\Commands;

use App\Models\FacilityReservation;
use App\Services\AuditLogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirePendingFacilityReservations extends Command
{
    protected $signature = 'reservations:expire-pending';

    protected $description =
        'Menandai reservasi yang melewati batas pembayaran sebagai kedaluwarsa.';

    public function handle(): int
    {
        $expiredCount = 0;

        FacilityReservation::query()
            ->where('administrative_status', 'pending')
            ->whereNotNull('capacity_hold_until')
            ->where('capacity_hold_until', '<=', now())
            ->where(function ($query) {
                $query->whereDoesntHave('payment')
                    ->orWhereHas('payment', function ($payment) {
                        $payment->where('status', '!=', 'paid');
                    });
            })
            ->select('id')
            ->chunkById(100, function ($reservations) use (&$expiredCount) {
                foreach ($reservations as $item) {
                    $didExpire = DB::connection('pgsql')->transaction(
                        function () use ($item) {
                            $reservation = FacilityReservation::query()
                                ->whereKey($item->id)
                                ->lockForUpdate()
                                ->first();

                            if (
                                !$reservation ||
                                $reservation->administrative_status !== 'pending' ||
                                !$reservation->capacity_hold_until ||
                                $reservation->capacity_hold_until->isFuture()
                            ) {
                                return false;
                            }

                            // Jangan kedaluwarsakan reservasi
                            // yang pembayarannya sudah lunas.
                            if (
                                $reservation->payment()
                                    ->where('status', 'paid')
                                    ->exists()
                            ) {
                                return false;
                            }

                            $reservation->update([
                                'administrative_status' => 'expired',
                            ]);

                            app(AuditLogService::class)->record(
                                actor: null,
                                module: 'Reservasi',
                                action: 'reservation_expired',
                                description: 'Reservasi otomatis kedaluwarsa karena melewati batas waktu pembayaran.',
                                subjectType: 'FacilityReservation',
                                subjectId: $reservation->getKey(),
                                oldValues: [
                                    'administrative_status' => 'pending',
                                ],
                                newValues: [
                                    'administrative_status' => 'expired',
                                ]
                            );

                            return true;
                        },
                        3
                    );

                    if ($didExpire) {
                        $expiredCount++;
                    }
                }
            });

        $this->info(
            "{$expiredCount} reservasi berhasil ditandai kedaluwarsa."
        );

        return self::SUCCESS;
    }
}
