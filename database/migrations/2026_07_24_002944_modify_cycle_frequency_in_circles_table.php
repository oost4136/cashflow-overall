<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('circles', function (Blueprint $table) {
            $table->string('cycle_frequency', 20)->default('monthly')->change();
            $table->unsignedSmallInteger('custom_cycle_days')->nullable()->after('cycle_frequency');
        });
    }

    public function down(): void
    {
        Schema::table('circles', function (Blueprint $table) {
            $table->enum('cycle_frequency', ['weekly', 'biweekly', 'monthly'])->default('monthly')->change();
            $table->dropColumn('custom_cycle_days');
        });
    }
};
