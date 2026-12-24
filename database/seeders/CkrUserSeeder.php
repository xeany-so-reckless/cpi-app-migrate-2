<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CkrUserSeeder extends Seeder
{
    /**
     * Akun CKR01 (RIA DWI SAFITRI) - bisa input di Tally Pro,
     * Serah Terima (batch produksi), dan LB Report.
     */
    public function run(): void
    {
        $roleNames = [
            'tally',
            'tally_produksi',
            'lb_penerimaan_awal',
            'lb_penerimaan_akhir',
            'lb_hanging',
        ];

        $roles = DB::table('roles')->whereIn('name', $roleNames)->pluck('id', 'name');
        $missing = array_diff($roleNames, $roles->keys()->all());

        if ($missing) {
            $this->command?->warn('Role belum ada: '.implode(', ', $missing).'. Seeder dibatalkan.');
            return;
        }

        $employeeCode = 'CKR01';
        $data = [
            'name'       => 'RIA DWI SAFITRI',
            'password'   => Hash::make('CKRJBG01'),
            'updated_at' => now(),
        ];

        $userId = DB::table('users')->where('employee_code', $employeeCode)->value('id');

        if (! $userId) {
            $userId = DB::table('users')->insertGetId($data + [
                'employee_code' => $employeeCode,
                'created_at'    => now(),
            ]);
        } else {
            DB::table('users')->where('id', $userId)->update($data);
        }

        // Lepas role lain supaya akses CKR01 persis sesuai daftar di atas.
        DB::table('role_user')
            ->where('user_id', $userId)
            ->whereNotIn('role_id', $roles->values())
            ->delete();

        foreach ($roles as $roleId) {
            DB::table('role_user')->updateOrInsert(
                ['user_id' => $userId, 'role_id' => $roleId],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }

        $this->command?->info('User CKR01 berhasil dibuat.');
    }
}
