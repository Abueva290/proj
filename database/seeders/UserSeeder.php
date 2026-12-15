<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Erica', 'username' => 'supervisor', 'email' => env('SEED_SUPERVISOR_EMAIL'), 'role' => User::ROLE_SUPERVISOR],
            ['name' => 'RJ', 'username' => 'staff', 'email' => env('SEED_STAFF_EMAIL'), 'role' => User::ROLE_STAFF],
            ['name' => 'Grace', 'username' => 'controller', 'email' => env('SEED_CONTROLLER_EMAIL'), 'role' => User::ROLE_CONTROLLER],
        ];

        foreach ($users as $user) {
            $existing = User::where('username', $user['username'])->first();

            if ($existing) {
                $existing->update(array_filter(['name' => $user['name'], 'role' => $user['role'], 'email' => $user['email']]));

                continue;
            }

            User::create($user + ['password' => config('lemongrass.seed_password')]);
        }
    }
}
