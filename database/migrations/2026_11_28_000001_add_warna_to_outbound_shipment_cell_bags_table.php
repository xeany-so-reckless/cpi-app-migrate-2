<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Warna karung (merah|biru|hijau|kuning) untuk bag Stock Adjustment
     * yang diambil sebagian di Outbound (1 baris = 1 bag, kg input manual).
     *
     * NULL untuk bag batch (warnanya dihitung dari tanggal_produksi batch).
     */
    public function up(): void
    {
        Schema::table('outbound_shipment_cell_bags', function (Blueprint $table) {
            $table->string('warna', 10)->nullable()->after('keterangan');
        });
    }

    public function down(): void
    {
        Schema::table('outbound_shipment_cell_bags', function (Blueprint $table) {
            $table->dropColumn('warna');
        });
    }
};
