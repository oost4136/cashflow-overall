<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->string('virtual_account_number')->nullable()->after('asset_savings_balance');
            $table->string('virtual_account_name')->nullable()->after('virtual_account_number');
            $table->string('virtual_bank_name')->nullable()->after('virtual_account_name');
            $table->string('kuda_tracking_reference')->nullable()->after('virtual_bank_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->dropColumn([
                'virtual_account_number',
                'virtual_account_name',
                'virtual_bank_name',
                'kuda_tracking_reference'
            ]);
        });
    }
};
