<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('circles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('contribution_amount', 12, 2);
            $table->integer('max_members');
            $table->enum('cycle_frequency', ['weekly', 'biweekly', 'monthly'])->default('monthly');
            $table->enum('status', ['pending', 'active', 'paused', 'completed'])->default('pending');
            $table->integer('current_cycle')->default(0);
            $table->foreignId('current_payout_member_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index('status');
            $table->index('cycle_frequency');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('circles');
    }
};
