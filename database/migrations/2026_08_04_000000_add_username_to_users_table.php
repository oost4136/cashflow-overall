<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->after('name');
        });

        $users = DB::table('users')->get();
        foreach ($users as $user) {
            $base = strtolower(trim($user->name)) !== ''
                ? preg_replace('/[^a-z0-9._]+/i', '.', strtolower($user->name))
                : null;

            if ($user->email) {
                $base = strtolower(strtok($user->email, '@'));
            }

            $username = $base ?: 'user'.$user->id;
            $username = substr($username, 0, 50);

            $counter = 1;
            $candidate = $username;
            while (DB::table('users')->where('username', $candidate)->where('id', '!=', $user->id)->exists()) {
                $suffix = '-'.$counter++;
                $candidate = substr($username, 0, 50 - strlen($suffix)).$suffix;
            }

            DB::table('users')->where('id', $user->id)->update(['username' => $candidate]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_username_unique');
            $table->dropColumn('username');
        });
    }
};
