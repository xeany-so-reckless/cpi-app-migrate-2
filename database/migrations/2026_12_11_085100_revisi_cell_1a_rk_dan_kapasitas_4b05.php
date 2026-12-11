<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Cell RK blok 1A yang dihapus dari halaman Stock Warehouse.
     * Dinonaktifkan (is_active = false), bukan dihapus permanen, supaya
     * riwayat reservasi/adjustment/transfer tetap utuh.
     */
    private array $cellRkDinonaktifkan = [
        '1A07 (RK)',
        '1A12 (RK)',
        '1A43 (RK)',
        '1A45 (RK)',
        '1A48 (RK)',
    ];

    public function up(): void
    {
        DB::table('cells')
            ->whereIn('kode_cell', $this->cellRkDinonaktifkan)
            ->update([
                'is_active'          => false,
                'current_product_id' => null,
                'updated_at'         => now(),
            ]);

        // Kapasitas default cell 4B05: 42 bag -> 84 bag, 684.6 kg -> 2436 kg.
        DB::table('cells')
            ->where('kode_cell', '4B05')
            ->update([
                'kapasitas_max'    => 84,
                'kapasitas_max_kg' => 2436,
                'updated_at'       => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('cells')
            ->whereIn('kode_cell', $this->cellRkDinonaktifkan)
            ->update([
                'is_active'  => true,
                'updated_at' => now(),
            ]);

        DB::table('cells')
            ->where('kode_cell', '4B05')
            ->update([
                'kapasitas_max'    => 42,
                'kapasitas_max_kg' => 684.6,
                'updated_at'       => now(),
            ]);
    }
};
