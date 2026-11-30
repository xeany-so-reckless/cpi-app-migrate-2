<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ManagerUserSeeder extends Seeder
{
    /**
     * Akun MGR01 (DENDI SUSILO) - ditempelkan SEMUA role
     * supaya bisa mengakses semua menu.
     */
    public function run(): void
    {
        $roleIds = DB::table('roles')->pluck('id');

        if ($roleIds->isEmpty()) {
            $this->command?->warn('Belum ada role. Jalankan seeder/migration role terlebih dahulu.');
            return;
        }

        $employeeCode = 'MGR01';
        $userId = DB::table('users')->where('employee_code', $employeeCode)->value('id');

        if (! $userId) {
            $userId = DB::table('users')->insertGetId([
                'employee_code' => $employeeCode,
                'name'          => 'DENDI SUSILO',
                'password'      => Hash::make('dendi123#'),
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        } else {
            DB::table('users')->where('id', $userId)->update([
                'name'       => 'DENDI SUSILO',
                'password'   => Hash::make('dendi123#'),
                'updated_at' => now(),
            ]);
        }

        foreach ($roleIds as $roleId) {
            DB::table('role_user')->updateOrInsert(
                ['user_id' => $userId, 'role_id' => $roleId],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}