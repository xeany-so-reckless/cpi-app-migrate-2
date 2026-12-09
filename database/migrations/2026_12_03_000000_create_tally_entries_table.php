<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Arsip inputan Tally Pro.
     * Satu baris = satu baris di tabel Input Tally.
     */
    public function up(): void
    {
        Schema::create('tally_entries', function (Blueprint $table) {
            $table->id();

            // Penanda satu kali kirim + urutan baris, untuk mencegah data dobel
            $table->uuid('submission_uuid');
            $table->unsignedInteger('baris_ke');

            $table->date('tanggal');

            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            // Salinan kode & nama saat disimpan, supaya arsip tidak berubah
            // kalau master produk diedit
            $table->string('kode');
            $table->string('nama_produk');

            $table->unsignedInteger('ekor');
            $table->decimal('berat', 10, 1); // kg

            // Pegawai yang login (guard tally -> tabel users)
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();

            $table->timestamps();

            $table->unique(['submission_uuid', 'baris_ke']);
            $table->index('tanggal'); // untuk Production Insight nanti
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tally_entries');
    }
};
