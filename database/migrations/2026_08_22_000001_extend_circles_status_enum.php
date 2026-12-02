<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('circles', function (Blueprint $table) {
            $table->enum('status', ['pending', 'active', 'paused', 'completed', 'expired'])
                ->default('pending')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('circles', function (Blueprint $table) {
            $table->enum('status', ['pending', 'active', 'paused', 'completed'])
                ->default('pending')
                ->change();
        });
    }
};
