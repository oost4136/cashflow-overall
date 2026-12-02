<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('push_subscriptions')) {
            return;
        }

        Schema::table('push_subscriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('push_subscriptions', 'token')) {
                $table->text('token')->nullable()->after('endpoint');
            }

            if (! Schema::hasColumn('push_subscriptions', 'platform')) {
                $table->string('platform')->nullable()->default('web')->after('token');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('push_subscriptions')) {
            return;
        }

        Schema::table('push_subscriptions', function (Blueprint $table) {
            if (Schema::hasColumn('push_subscriptions', 'platform')) {
                $table->dropColumn('platform');
            }

            if (Schema::hasColumn('push_subscriptions', 'token')) {
                $table->dropColumn('token');
            }
        });
    }
};
