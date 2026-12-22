<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu Production Clearance Record (FM-PROD-017) per tanggal produksi.
 *
 * Alur status:
 *   draft     -> semua isian bisa diedit. Closing Dirty dan Clean boleh
 *                dilakukan dalam urutan apa pun.
 *   terkunci  -> setelah closing SPV (yang hanya boleh kalau Dirty dan
 *                Clean sudah closing). Form hanya bisa dilihat dan diunduh.
 *                Supervisor bisa membuka kembali dengan alasan; semua
 *                closing aktif dibatalkan dan tercatat di riwayat.
 */
class ProductionClearance extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_TERKUNCI = 'terkunci';

    protected $fillable = [
        'tanggal_produksi',
        'shift_dirty',
        'shift_clean',
        'kode_produksi',
        'status',
        'isian_dirty',
        'isian_clean',
        'checklist_dirty',
        'checklist_clean',
        // Jawaban "Apakah ada pengambilan stok dari warehouse?"
        // (true = Ada, false = Tidak ada). Nama kolom lama dipertahankan.
        'memakai_plastik_karung',
        'packaging',
        'outstanding_dirty',
        'outstanding_clean',
        'snapshot_dirty',
        'snapshot_clean',
        'versi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_produksi'       => 'date:Y-m-d',
            'isian_dirty'            => 'array',
            'isian_clean'            => 'array',
            'checklist_dirty'        => 'array',
            'checklist_clean'        => 'array',
            'packaging'              => 'array',
            'snapshot_dirty'         => 'array',
            'snapshot_clean'         => 'array',
            'memakai_plastik_karung' => 'boolean',
            'versi'                  => 'integer',
        ];
    }

    /**
     * Seluruh riwayat closing & pembukaan kembali, urut dari yang terlama.
     */
    public function closings(): HasMany
    {
        return $this->hasMany(ProductionClearanceClosing::class)->orderBy('id');
    }

    // ------------------------------------------------------------------
    // Status closing
    // ------------------------------------------------------------------

    /**
     * Closing yang masih berlaku untuk satu tahap (dirty / clean / spv),
     * atau null kalau belum / sudah dibatalkan.
     *
     * Memakai relasi yang sudah dimuat (tidak query berulang). Setelah
     * membuat closing baru, panggil $clearance->load('closings') dulu
     * supaya hasilnya tidak basi.
     */
    public function closingAktif(string $tahap): ?ProductionClearanceClosing
    {
        $this->loadMissing('closings');

        return $this->closings->first(
            fn (ProductionClearanceClosing $c) => $c->tahap === $tahap
                && $c->aksi === ProductionClearanceClosing::AKSI_CLOSING
                && $c->dibatalkan_pada === null
        );
    }

    public function sudahClosing(string $tahap): bool
    {
        return $this->closingAktif($tahap) !== null;
    }

    public function isTerkunci(): bool
    {
        return $this->status === self::STATUS_TERKUNCI;
    }

    /**
     * Isian manual hanya boleh diubah selama form belum terkunci.
     * Setelah closing Dirty, bagian Dirty ikut tidak boleh diubah
     * (dicek di controller per bagian).
     */
    public function bisaDiedit(): bool
    {
        return ! $this->isTerkunci();
    }

    /**
     * Closing SPV hanya boleh setelah Dirty dan Clean sama-sama closing.
     */
    public function bisaClosingSpv(): bool
    {
        return ! $this->isTerkunci()
            && $this->sudahClosing(ProductionClearanceClosing::TAHAP_DIRTY)
            && $this->sudahClosing(ProductionClearanceClosing::TAHAP_CLEAN)
            && ! $this->sudahClosing(ProductionClearanceClosing::TAHAP_SPV);
    }

    /**
     * Ringkasan untuk dikirim ke frontend.
     *
     * @return array{dirty: bool, clean: bool, spv: bool, terkunci: bool}
     */
    public function ringkasanStatus(): array
    {
        return [
            'dirty'    => $this->sudahClosing(ProductionClearanceClosing::TAHAP_DIRTY),
            'clean'    => $this->sudahClosing(ProductionClearanceClosing::TAHAP_CLEAN),
            'spv'      => $this->sudahClosing(ProductionClearanceClosing::TAHAP_SPV),
            'terkunci' => $this->isTerkunci(),
        ];
    }

    // ------------------------------------------------------------------
    // Bentuk isian bawaan (supaya controller dan view memakai kunci yang sama)
    // ------------------------------------------------------------------

    private static function ekorKg(): array
    {
        return ['ekor' => null, 'kg' => null];
    }

    public static function isianDirtyDefault(): array
    {
        return [
            // Baris yang normalnya otomatis dari Report LB. Isian ini hanya
            // dipakai kalau datanya kosong (diketik manual).
            'rit'                  => null,
            'berat_bersih'         => self::ekorKg(),
            'ayam_mati'            => self::ekorKg(),
            // Yield (%) manual, hanya dipakai kalau tidak ada data otomatis.
            'yield'                => [
                'usus'                => null,
                'hati_jantung_ampela' => null,
                'kepala_leher'        => null,
                'ceker'               => null,
            ],

            // Murni manual (diisi QC).
            'gagal_stunning'       => self::ekorKg(),
            'over_scalder'         => self::ekorKg(),
            'merah_gagal_sembelih' => self::ekorKg(),
            'defect_1'             => self::ekorKg(), // Patah sayap after plucker
            'defect_2'             => self::ekorKg(), // Defect after mesin leg cutter
            'defect_3'             => self::ekorKg(), // Patah paha kiri
            'defect_4'             => self::ekorKg(), // Pecah empedu
            'downtime_menit'       => null,
            'root_cause'           => '',
        ];
    }

    public static function isianCleanDefault(): array
    {
        return [
            'packing_rit'          => null,
            'bahan_parting_jenis'  => null, // fresh | thawing
            'bahan_boneless_jenis' => null, // fresh | thawing

            // Baris yang normalnya otomatis dari Tally Pro / Fresh. Isian ini
            // hanya dipakai kalau datanya kosong (diketik manual).
            'kw1'                  => self::ekorKg(),
            'kw2'                  => self::ekorKg(),
            'griller_mix'          => self::ekorKg(),
            'griller_fresh'        => self::ekorKg(),
            'bahan_parting'        => self::ekorKg(),
            'bahan_boneless'       => self::ekorKg(),
            'yield_fg_bp'          => null,

            // Tidak ada produknya di database -> selalu manual.
            // (kunci 'ekor' di sini berarti jumlah PACK)
            'hasil_marinasi'       => self::ekorKg(),

            'downtime_menit'       => null,
            'root_cause'           => '',

            // "Apakah terdapat sisa plastik kemasan yang tertinggal di area
            // proses?" null = belum dijawab, true = Ada, false = Tidak ada.
            // Keterangan wajib diisi kalau Ada.
            'sisa_plastik'            => null,
            'sisa_plastik_keterangan' => '',
        ];
    }

    /**
     * Lima baris checklist Dirty. Baris 1 (Form Sampling Uniformity) dan
     * 2 (Tally Sheet By Product Fresh) terisi otomatis keterangannya;
     * baris 3 sampai 5 diketik manual.
     */
    public static function checklistDirtyDefault(): array
    {
        return array_fill(0, 5, ['diserahkan_oleh' => '', 'keterangan' => '']);
    }

    /**
     * Lima baris checklist Clean (Tally Produksi Bersih sudah dihapus).
     * Baris 1 (Form Hasil Produksi Karkas) terisi otomatis dari Tally Pro.
     */
    public static function checklistCleanDefault(): array
    {
        return array_fill(0, 5, ['diserahkan_oleh' => '', 'keterangan' => '']);
    }

    /**
     * Tabel Packaging & Labelling. Tiap kelompok berisi daftar baris
     * {nama, qty, kode_karung, keterangan}.
     */
    public static function packagingDefault(): array
    {
        return ['plastik' => [], 'karung' => [], 'isolasi' => [], 'tinta' => []];
    }

    // ------------------------------------------------------------------
    // Isian tersimpan + bawaan (kunci yang belum pernah diisi tetap ada)
    // ------------------------------------------------------------------

    public function isianDirtyLengkap(): array
    {
        return array_replace_recursive(self::isianDirtyDefault(), $this->isian_dirty ?? []);
    }

    public function isianCleanLengkap(): array
    {
        return array_replace_recursive(self::isianCleanDefault(), $this->isian_clean ?? []);
    }

    public function checklistDirtyLengkap(): array
    {
        return $this->gabungChecklist(self::checklistDirtyDefault(), $this->checklist_dirty);
    }

    public function checklistCleanLengkap(): array
    {
        $tersimpan = array_values($this->checklist_clean ?? []);

        // Data lama berisi 6 baris, baris pertamanya Tally Produksi Bersih
        // yang sudah dihapus. Lewati saat ditampilkan; database tidak diubah.
        if (count($tersimpan) === 6) {
            $tersimpan = array_slice($tersimpan, 1);
        }

        return $this->gabungChecklist(self::checklistCleanDefault(), $tersimpan);
    }

    public function packagingLengkap(): array
    {
        return array_replace(self::packagingDefault(), $this->packaging ?? []);
    }

    /**
     * Gabungkan checklist tersimpan ke bentuk bawaan baris demi baris,
     * supaya jumlah baris selalu pas dengan form walau data lama lebih pendek.
     */
    private function gabungChecklist(array $default, ?array $tersimpan): array
    {
        $tersimpan = array_values($tersimpan ?? []);

        foreach ($default as $i => $baris) {
            if (isset($tersimpan[$i]) && is_array($tersimpan[$i])) {
                $default[$i] = array_replace($baris, $tersimpan[$i]);
            }
        }

        return $default;
    }
}