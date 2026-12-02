<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->string('target_savings_goal_name')->nullable()->after('asset_savings_balance');
            $table->decimal('target_savings_goal', 12, 2)->nullable()->after('target_savings_goal_name');
            $table->string('asset_savings_goal_name')->nullable()->after('target_savings_goal');
            $table->decimal('asset_savings_goal', 12, 2)->nullable()->after('asset_savings_goal_name');
        });
    }

    public function down(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->dropColumn(['target_savings_goal_name', 'target_savings_goal', 'asset_savings_goal_name', 'asset_savings_goal']);
        });
    }
};
