<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@example.com']);

        $admin->name = 'Administrator';
        $admin->password = 'Admin#12345'; // otomatis di-hash oleh cast 'hashed'
        $admin->email_verified_at = now();
        $admin->role = UserRole::Admin;
        $admin->save();
    }
}
