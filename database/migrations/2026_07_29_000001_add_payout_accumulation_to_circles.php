<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('circles', function (Blueprint $table) {
            $table->integer('payout_every_n_cycles')->default(1)->after('custom_cycle_days');
            $table->integer('accumulated_cycles')->default(0)->after('payout_every_n_cycles');
        });
    }

    public function down(): void
    {
        Schema::table('circles', function (Blueprint $table) {
            $table->dropColumn(['payout_every_n_cycles', 'accumulated_cycles']);
        });
    }
};
