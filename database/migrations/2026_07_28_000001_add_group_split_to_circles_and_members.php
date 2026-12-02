<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('circles', function (Blueprint $table) {
            $table->unsignedTinyInteger('admin_slots_reserved')
                ->nullable()
                ->after('max_members')
                ->comment('Number of slots reserved for admin-assigned members (50% of max_members)');
        });

        Schema::table('circle_members', function (Blueprint $table) {
            $table->enum('group_type', ['admin', 'open'])
                ->default('open')
                ->after('slots_count')
                ->comment('Whether member was added by admin or joined via open registration');
        });
    }

    public function down(): void
    {
        Schema::table('circles', function (Blueprint $table) {
            $table->dropColumn('admin_slots_reserved');
        });

        Schema::table('circle_members', function (Blueprint $table) {
            $table->dropColumn('group_type');
        });
    }
};
