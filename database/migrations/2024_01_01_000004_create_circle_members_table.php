<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('circle_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('circle_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->integer('slots_count')->default(1);
            $table->integer('payout_order');
            $table->enum('status', ['active', 'inactive', 'defaulted', 'completed'])->default('active');
            $table->timestamp('joined_at');
            $table->timestamps();

            $table->unique(['circle_id', 'user_id']);
            $table->index(['circle_id', 'payout_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('circle_members');
    }
};
