<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ledgers', function (Blueprint $table) {
            $table->string('method', 20)->nullable()->after('description');
        });

        DB::table('ledgers')
            ->where('type', 'contribution')
            ->where('description', 'like', '%(processed by admin)%')
            ->update(['method' => 'admin']);

        DB::table('ledgers')
            ->where('type', 'contribution')
            ->whereNull('method')
            ->where('description', 'like', '%slot(s)%')
            ->update(['method' => 'auto']);

        DB::table('ledgers')
            ->where('type', 'contribution')
            ->whereNull('method')
            ->update(['method' => 'wallet']);
    }

    public function down(): void
    {
        Schema::table('ledgers', function (Blueprint $table) {
            $table->dropColumn('method');
        });
    }
};
