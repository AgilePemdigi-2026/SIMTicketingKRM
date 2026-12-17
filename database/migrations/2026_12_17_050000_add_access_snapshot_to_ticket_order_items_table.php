<?php

use App\Support\TicketPurchaseDatabase;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $database = app(TicketPurchaseDatabase::class);
        if (! $database->supportsEnvironment()) {
            return;
        }

        $database->connection()->getSchemaBuilder()
            ->table('ticket_order_items', function (Blueprint $table) {
                $table->json('access_snapshot')->nullable();
            });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        $database = app(TicketPurchaseDatabase::class);
        if (! $database->supportsEnvironment()) {
            return;
        }

        $database->connection()->getSchemaBuilder()
            ->table('ticket_order_items', function (Blueprint $table) {
                $table->dropColumn('access_snapshot');
            });
    }
};
