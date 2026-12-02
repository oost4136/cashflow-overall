<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ContentSeeder::class);

        $name = env('ADMIN_NAME', 'Admin');
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command->warn('ADMIN_EMAIL / ADMIN_PASSWORD not set in .env — admin account not created.');
            $this->command->warn('Set them in .env and re-run: php artisan db:seed --class=ProductionSeeder --force');

            return;
        }

        if (strlen($password) < 12) {
            $this->command->error('ADMIN_PASSWORD must be at least 12 characters for production.');

            return;
        }

        $admin = User::where('email', $email)->first();

        if ($admin) {
            $admin->update([
                'role' => 'admin',
                'password' => Hash::make($password),
            ]);
            $this->command->info("Admin updated: {$email}");
        } else {
            $admin = User::create([
                'name' => $name,
                'email' => $email,
                'role' => 'admin',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]);
            Wallet::create(['user_id' => $admin->id]);
            $this->command->info("Admin created: {$email}");
        }
    }
}
