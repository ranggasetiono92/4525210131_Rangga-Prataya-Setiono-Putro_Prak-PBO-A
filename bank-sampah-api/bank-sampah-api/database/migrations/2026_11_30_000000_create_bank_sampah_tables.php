<?php

use App\Storage\DatabaseManager;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DatabaseManager::runMigrations();
    }

    public function down(): void
    {
        $database = DatabaseManager::getConnection();

        if (config('database.default') === 'mysql') {
            $database->exec('SET FOREIGN_KEY_CHECKS = 0');

            try {
                foreach (['transaction_details', 'transactions', 'wallets', 'members', 'addresses', 'waste_items'] as $table) {
                    $database->exec("DROP TABLE IF EXISTS {$table}");
                }
            } finally {
                $database->exec('SET FOREIGN_KEY_CHECKS = 1');
            }

            DB::purge(config('database.default'));
            return;
        }

        $database->exec('PRAGMA foreign_keys = OFF');

        foreach (['transaction_details', 'transactions', 'wallets', 'members', 'addresses', 'waste_items'] as $table) {
            $database->exec("DROP TABLE IF EXISTS {$table}");
        }

        $database->exec('PRAGMA foreign_keys = ON');
        DB::purge(config('database.default'));
    }
};
