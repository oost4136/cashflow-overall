<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (config('database.default') === 'sqlite') {
            DB::statement('CREATE TABLE ledgers_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                circle_id INTEGER NOT NULL,
                user_id INTEGER NULL,
                type TEXT NOT NULL CHECK(type IN (\'contribution\', \'payout\', \'penalty\', \'refund\', \'lock\', \'release\', \'commission\')),
                amount NUMERIC(12,2) NOT NULL,
                cycle_number INTEGER NOT NULL,
                reference TEXT NOT NULL UNIQUE,
                description TEXT NULL,
                created_at TIMESTAMP NULL,
                updated_at TIMESTAMP NULL
            )');

            DB::statement('INSERT INTO ledgers_new (id, circle_id, user_id, type, amount, cycle_number, reference, description, created_at, updated_at)
                           SELECT id, circle_id, user_id, type, amount, cycle_number, reference, description, created_at, updated_at FROM ledgers');

            DB::statement('DROP TABLE ledgers');
            DB::statement('ALTER TABLE ledgers_new RENAME TO ledgers');

            DB::statement('CREATE INDEX ledgers_user_id_index ON ledgers (user_id)');
            DB::statement('CREATE INDEX ledgers_circle_id_cycle_number_index ON ledgers (circle_id, cycle_number)');
            DB::statement('CREATE INDEX ledgers_reference_index ON ledgers (reference)');
        } else {
            $this->dropForeignKeys('ledgers', 'user_id');

            Schema::table('ledgers', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->change();
            });

            Schema::table('ledgers', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (config('database.default') === 'sqlite') {
            DB::statement('CREATE TABLE ledgers_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                circle_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL DEFAULT 0,
                type TEXT NOT NULL CHECK(type IN (\'contribution\', \'payout\', \'penalty\', \'refund\', \'lock\', \'release\')),
                amount NUMERIC(12,2) NOT NULL,
                cycle_number INTEGER NOT NULL,
                reference TEXT NOT NULL UNIQUE,
                description TEXT NULL,
                created_at TIMESTAMP NULL,
                updated_at TIMESTAMP NULL
            )');

            DB::statement('INSERT INTO ledgers_new (id, circle_id, user_id, type, amount, cycle_number, reference, description, created_at, updated_at)
                           SELECT id, circle_id, COALESCE(user_id, 0), type, amount, cycle_number, reference, description, created_at, updated_at FROM ledgers');

            DB::statement('DROP TABLE ledgers');
            DB::statement('ALTER TABLE ledgers_new RENAME TO ledgers');

            DB::statement('CREATE INDEX ledgers_user_id_index ON ledgers (user_id)');
            DB::statement('CREATE INDEX ledgers_circle_id_cycle_number_index ON ledgers (circle_id, cycle_number)');
            DB::statement('CREATE INDEX ledgers_reference_index ON ledgers (reference)');
        } else {
            $this->dropForeignKeys('ledgers', 'user_id');

            Schema::table('ledgers', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable(false)->change();
            });

            Schema::table('ledgers', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }
    }

    private function dropForeignKeys(string $table, string $column): void
    {
        $constraints = DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$table, $column]
        );

        foreach ($constraints as $constraint) {
            DB::statement('ALTER TABLE `'.$table.'` DROP FOREIGN KEY `'.$constraint->CONSTRAINT_NAME.'`');
        }
    }
};
