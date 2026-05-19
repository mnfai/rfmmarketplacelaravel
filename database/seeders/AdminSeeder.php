<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $existing = User::where('email', 'mnfai.work@gmail.com')->first();

        if ($existing) {
            // User exists — only fix role if needed, NEVER touch password
            if ($existing->role !== 'admin') {
                $existing->role = 'admin';
                $existing->save();
            }
            $this->command->info('Admin already exists — password unchanged.');
        } else {
            User::create([
                'name'     => 'admin',
                'email'    => 'mnfai.work@gmail.com',
                'password' => bcrypt(env('ADMIN_DEFAULT_PASSWORD', 'Admin@1234!')),
                'role'     => 'admin',
            ]);
            $this->command->info('Admin created with default password.');
        }
    }
}
