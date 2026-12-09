<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Production Clearance Record (FM-PROD-017).
 *
 * Dua tabel BARU, tidak mengubah tabel yang sudah ada:
 *
 * 1. production_clearances         - satu form per TANGGAL PRODUKSI.
 *    Isinya isian manual (QC/foreman) + "foto" (snapshot) data otomatis
 *    saat closing, supaya angka di form lama tidak berubah kalau data
 *    sumbernya (LB, Tally, Fresh, dst.) diedit belakangan.
 *
 * 2. production_clearance_closings - riwayat (append-only) setiap closing
 *    dan setiap pembukaan kembali: siapa, kapan, alasan, dan isi QR.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_clearances', function (Blueprint $table) {
            $table->id();

            // Satu form per tanggal produksi.
            $table->date('tanggal_produksi')->unique();

            // Shift Dirty dan Clean bisa berbeda, diketik manual.
            $table->string('shift_dirty', 30)->nullable();
            $table->string('shift_clean', 30)->nullable();

            // Terisi otomatis (format Serah Terima), tapi bisa diedit.
            // Kalau ada dua kategori (01 dan 02) disimpan sebagai teks bebas.
            $table->string('kode_produksi', 150)->nullable();

            // draft | terkunci (terkunci = closing SPV sudah dilakukan)
            $table->string('status', 20)->default('draft')->index();

            // Isian manual halaman Dirty: gagal stunning, over scalder,
            // merah/gagal sembelih, defect 1-4 (ekor & kg), downtime, root cause.
            $table->json('isian_dirty')->nullable();

            // Isian manual halaman Clean: packing (rit), jenis bahan
            // parting/boneless (fresh/thawing), downtime, root cause.
            $table->json('isian_clean')->nullable();

            // Baris checklist harian (diserahkan oleh, keterangan).
            $table->json('checklist_dirty')->nullable();
            $table->json('checklist_clean')->nullable();

            // Pertanyaan sebelum closing: apakah plastik & karung dipakai
            // saat proses? null = belum dijawab.
            $table->boolean('memakai_plastik_karung')->nullable();

            // Tabel Packaging & Labelling (plastik, karung, isolasi, tinta).
            $table->json('packaging')->nullable();

            $table->text('outstanding_dirty')->nullable();
            $table->text('outstanding_clean')->nullable();

            // Snapshot data otomatis, dibekukan saat closing Dirty / Clean.
            $table->json('snapshot_dirty')->nullable();
            $table->json('snapshot_clean')->nullable();

            // Dipakai untuk mencegah dua orang saling menimpa isian.
            $table->unsignedInteger('versi')->default(1);

            $table->timestamps();
        });

        Schema::create('production_clearance_closings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('production_clearance_id')
                ->constrained('production_clearances')
                ->cascadeOnDelete();

            // dirty | clean | spv
            $table->string('tahap', 10);

            // closing | buka_kembali
            $table->string('aksi', 15)->default('closing');

            // Identitas penutup disalin (bukan hanya relasi), supaya riwayat
            // tetap terbaca walau akun diubah atau dihapus.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('employee_code', 50)->nullable();
            $table->string('nama', 150);
            $table->string('role', 50)->nullable();

            // Wajib diisi untuk aksi buka_kembali.
            $table->text('alasan')->nullable();

            // Isi QR code tanda tangan (hanya untuk aksi closing).
            $table->text('qr_payload')->nullable();

            // Terisi saat form dibuka kembali: closing ini tidak berlaku lagi
            // tapi barisnya tetap ada sebagai riwayat.
            $table->timestamp('dibatalkan_pada')->nullable();

            $table->timestamps();

            $table->index(['production_clearance_id', 'tahap', 'aksi'], 'pcc_clearance_tahap_aksi_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_clearance_closings');
        Schema::dropIfExists('production_clearances');
    }
};
