<?php

namespace App\Support;

use Illuminate\Database\ConnectionInterface;

class TicketTransactionNumber
{
    public function generate(ConnectionInterface $connection, string $date): string
    {
        $prefix = 'TRX-' . str_replace('-', '', $date) . '-';

        // Mengunci pembuatan nomor transaksi untuk tanggal yang sama.
        $connection->select(
            'SELECT pg_advisory_xact_lock(hashtext(?))',
            ['ticket_orders:' . $date]
        );

        $numbers = $connection->table('ticket_orders')
            ->where('transaction_number', 'like', $prefix . '%')
            ->pluck('transaction_number');

        $lastSequence = $numbers
            ->map(fn ($number) => (int) substr($number, strlen($prefix)))
            ->max() ?? 0;

        $nextSequence = $lastSequence + 1;

        return $prefix . str_pad(
            (string) $nextSequence,
            3,
            '0',
            STR_PAD_LEFT
        );
    }
}
