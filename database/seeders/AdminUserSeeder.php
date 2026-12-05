<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $staff = [
            ['name' => 'مدير نقشة', 'email' => 'admin@naqsha.test', 'role' => Roles::ADMIN],
            ['name' => 'مسؤول الطلبات', 'email' => 'orders@naqsha.test', 'role' => Roles::ORDER_MANAGER],
            ['name' => 'مغلِّف', 'email' => 'packer@naqsha.test', 'role' => Roles::PACKER],
        ];

        foreach ($staff as $member) {
            $user = User::updateOrCreate(
                ['email' => $member['email']],
                [
                    'name' => $member['name'],
                    'password' => Hash::make('password'),
                    'locale' => 'ar',
                    'is_active' => true,
                ],
            );

            $user->syncRoles([$member['role']]);
        }
    }
}
