<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['Super Admin', 'admin@mail.com', 'super_admin'],
            ['Operator Pelaut', 'pelaut@mail.com', 'operator_pelaut'],
            ['Verifikator', 'verifikator@mail.com', 'verifikator'],
            ['Viewer Pimpinan', 'viewer@mail.com', 'viewer'],
        ];

        foreach ($users as [$name, $email, $role]) {
            User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => 'password', 'role' => $role, 'status' => 'active'],
            );
        }
    }
}
