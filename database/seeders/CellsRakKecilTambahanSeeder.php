<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CellsRakKecilTambahanSeeder extends Seeder
{
    /**
     * 18 cell Rak Kecil yang ada di Excel stock tetapi belum ada di master.
     *
     * PENTING: kapasitas di sini PERKIRAAN, disalin dari cell RK lain di
     * blok yang sama (lihat komentar "acuan" tiap baris), bukan dari denah.
     *
     * Cell yang kodenya sudah ada TIDAK diubah, jadi aman dijalankan ulang.
     * Cell RK lama tidak diubah/dihapus.
     */
    public function run(): void
    {
        $cells = [
            ['kode_cell' => '1A01 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 1', 'kapasitas_max' => 28, 'kapasitas_max_kg' => 568.4], // acuan 1A07 (RK)
            ['kode_cell' => '1A03 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 1', 'kapasitas_max' => 28, 'kapasitas_max_kg' => 568.4], // acuan 1A12 (RK)
            ['kode_cell' => '1A06 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 1', 'kapasitas_max' => 28, 'kapasitas_max_kg' => 568.4], // acuan 1A43 (RK)
            ['kode_cell' => '1A37 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 1', 'kapasitas_max' => 28, 'kapasitas_max_kg' => 428.4], // acuan 1A45 (RK)
            ['kode_cell' => '1A42 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 1', 'kapasitas_max' => 28, 'kapasitas_max_kg' => 428.4], // acuan 1A48 (RK)
            ['kode_cell' => '1B01 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 2', 'kapasitas_max' => 24, 'kapasitas_max_kg' => 511.2], // acuan 1B07 (RK)
            ['kode_cell' => '1B03 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 2', 'kapasitas_max' => 24, 'kapasitas_max_kg' => 511.2], // acuan 1B12 (RK)
            ['kode_cell' => '1B06 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 2', 'kapasitas_max' => 24, 'kapasitas_max_kg' => 511.2], // acuan 1B43 (RK)
            ['kode_cell' => '1B37 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 2', 'kapasitas_max' => 20, 'kapasitas_max_kg' => 506], // acuan 1B45 (RK)
            ['kode_cell' => '1B42 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 2', 'kapasitas_max' => 20, 'kapasitas_max_kg' => 506], // acuan 1B48 (RK)
            ['kode_cell' => '1C01 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 3', 'kapasitas_max' => 28, 'kapasitas_max_kg' => 652.4], // acuan 1C07 (RK)
            ['kode_cell' => '1C03 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 3', 'kapasitas_max' => 28, 'kapasitas_max_kg' => 652.4], // acuan 1C12 (RK)
            ['kode_cell' => '1C06 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 3', 'kapasitas_max' => 28, 'kapasitas_max_kg' => 652.4], // acuan 1C43 (RK)
            ['kode_cell' => '1C37 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 3', 'kapasitas_max' => 28, 'kapasitas_max_kg' => 666.4], // acuan 1C45 (RK)
            ['kode_cell' => '1C42 (RK)', 'cold_storage' => 'CS 01', 'lantai' => 'LANTAI 3', 'kapasitas_max' => 24, 'kapasitas_max_kg' => 607.2], // acuan 1C48 (RK)
            ['kode_cell' => '3A42 (RK)', 'cold_storage' => 'CS 03', 'lantai' => 'LANTAI 1', 'kapasitas_max' => 28, 'kapasitas_max_kg' => 596.4], // acuan 3A47 (RK)
            ['kode_cell' => '3B42 (RK)', 'cold_storage' => 'CS 03', 'lantai' => 'LANTAI 2', 'kapasitas_max' => 24, 'kapasitas_max_kg' => 571.2], // acuan 3B47 (RK)
            ['kode_cell' => '3C42 (RK)', 'cold_storage' => 'CS 03', 'lantai' => 'LANTAI 3', 'kapasitas_max' => 28, 'kapasitas_max_kg' => 666.4], // acuan 3C47 (RK)
        ];

        foreach ($cells as $cell) {
            if (DB::table('cells')->where('kode_cell', $cell['kode_cell'])->exists()) {
                continue;
            }

            DB::table('cells')->insert($cell + [
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
