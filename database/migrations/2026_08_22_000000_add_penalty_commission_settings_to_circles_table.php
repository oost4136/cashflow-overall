<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('circles', function (Blueprint $table) {
            $table->enum('penalty_type', ['none', 'flat', 'rate'])->default('rate')->after('penalty_rate');
            $table->decimal('penalty_amount', 12, 2)->default(0)->after('penalty_type');
            $table->enum('commission_type', ['none', 'flat', 'rate'])->default('rate')->after('commission_rate');
            $table->decimal('commission_amount', 12, 2)->default(0)->after('commission_type');
        });
    }

    public function down(): void
    {
        Schema::table('circles', function (Blueprint $table) {
            $table->dropColumn(['penalty_type', 'penalty_amount', 'commission_type', 'commission_amount']);
        });
    }
};
