<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('circle_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['contribution', 'payout', 'penalty', 'refund', 'lock', 'release']);
            $table->decimal('amount', 12, 2);
            $table->integer('cycle_number');
            $table->string('reference')->unique();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['circle_id', 'cycle_number']);
            $table->index('user_id');
            $table->index('reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledgers');
    }
};
