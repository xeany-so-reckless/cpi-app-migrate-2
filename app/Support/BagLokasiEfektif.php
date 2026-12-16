<?php

namespace App\Support;

use App\Models\Cell;
use App\Models\SerahTerimaBatch;
use App\Models\StockTransferBag;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Menghitung LOKASI & TANGGAL EFEKTIF tiap bag untuk halaman Serah Terima.
 *
 * Data batch (serah_terima_batches) TIDAK pernah diubah oleh pemindahan.
 * Sumber kebenarannya riwayat stock_transfer_bags (satu baris = satu kali
 * pindah satu bag), diproses berurutan per id:
 *
 * - Belum pernah dipindah  -> reguler, tanggal = tanggal_produksi batch,
 *                             cell = kode_cell batch.
 * - Pindah KE cell simpanan -> di simpanan (tanggal/waktu = saat masuk).
 * - Pindah DARI simpanan KE cell reguler
 *                           -> reguler lagi, tanggal = tanggal pemindahan,
 *                              cell = cell tujuan.
 * - Pindah reguler -> reguler: DIABAIKAN dulu (belum diputuskan), tampilan
 *   tetap memakai cell & tanggal terakhir yang tercatat. Tapi tetap
 *   dihitung sebagai "pernah dipindah" (untuk blokir koreksi/hapus).
 *
 * kode_produksi, tanggal_produksi, approval, QR, dan barcode tidak tersentuh.
 */
class BagLokasiEfektif
{
    /**
     * Posisi efektif tiap bag untuk sekumpulan batch.
     *
     * @param  Collection<int, SerahTerimaBatch>  $batches
     * @return array<int, array<int, array>>  [batch_id => [nomor_bag => info]]
     *
     * Isi info:
     *  - batch_id, nomor_bag
     *  - di_simpanan            true kalau SAAT INI berada di cell simpanan
     *  - pernah_dipindah        true kalau bag ini punya riwayat pemindahan
     *  - kembali_dari_simpanan  true kalau posisi sekarang hasil kembali dari simpanan
     *  - tanggal                Y-m-d tanggal efektif (saat masuk simpanan, kalau di simpanan)
     *  - waktu                  Carbon waktu pemindahan terakhir yang berlaku (null kalau belum pernah dipindah)
     *  - kode_cell              cell efektif (cell simpanan kalau di simpanan)
     *  - asal_simpanan          kode cell simpanan asal (hanya kalau kembali_dari_simpanan)
     */
    public static function hitung(Collection $batches): array
    {
        if ($batches->isEmpty()) {
            return [];
        }

        $rows = StockTransferBag::whereIn('batch_id', $batches->pluck('id')->all())
            ->orderBy('id')
            ->get(['id', 'batch_id', 'nomor_bag', 'from_cell_id', 'to_cell_id', 'transferred_at']);

        $cells = Cell::whereIn(
            'id',
            $rows->pluck('from_cell_id')->merge($rows->pluck('to_cell_id'))->unique()->values()->all()
        )
            ->get(['id', 'kode_cell', 'is_simpanan'])
            ->keyBy('id');

        $perBag = $rows->groupBy(fn ($r) => $r->batch_id.'-'.$r->nomor_bag);

        $hasil = [];

        foreach ($batches as $batch) {
            $tanggalAwal = Carbon::parse($batch->tanggal_produksi)->format('Y-m-d');

            for ($i = 1; $i <= (int) $batch->jumlah_bag; $i++) {
                $lokasi = [
                    'batch_id'              => $batch->id,
                    'nomor_bag'             => $i,
                    'di_simpanan'           => false,
                    'pernah_dipindah'       => false,
                    'kembali_dari_simpanan' => false,
                    'tanggal'               => $tanggalAwal,
                    'waktu'                 => null,
                    'kode_cell'             => $batch->kode_cell,
                    'asal_simpanan'         => null,
                ];

                foreach ($perBag->get($batch->id.'-'.$i, []) as $row) {
                    $lokasi['pernah_dipindah'] = true;

                    $dari = $cells->get($row->from_cell_id);
                    $ke = $cells->get($row->to_cell_id);
                    $waktu = $row->transferred_at ? Carbon::parse($row->transferred_at) : null;

                    if ($ke && $ke->is_simpanan) {
                        // Masuk cell simpanan.
                        $lokasi['di_simpanan'] = true;
                        $lokasi['kembali_dari_simpanan'] = false;
                        $lokasi['asal_simpanan'] = null;
                        $lokasi['tanggal'] = $waktu ? $waktu->format('Y-m-d') : $lokasi['tanggal'];
                        $lokasi['waktu'] = $waktu;
                        $lokasi['kode_cell'] = $ke->kode_cell;
                    } elseif ($dari && $dari->is_simpanan) {
                        // Keluar dari simpanan ke cell reguler.
                        $lokasi['di_simpanan'] = false;
                        $lokasi['kembali_dari_simpanan'] = true;
                        $lokasi['asal_simpanan'] = $dari->kode_cell;
                        $lokasi['tanggal'] = $waktu ? $waktu->format('Y-m-d') : $lokasi['tanggal'];
                        $lokasi['waktu'] = $waktu;
                        $lokasi['kode_cell'] = $ke->kode_cell ?? $lokasi['kode_cell'];
                    }
                    // reguler -> reguler: sengaja diabaikan untuk tampilan.
                }

                $hasil[$batch->id][$i] = $lokasi;
            }
        }

        return $hasil;
    }

    /**
     * Kelompokkan bag menjadi KOLOM tabel Serah Terima.
     * Satu kolom = satu batch x satu status (reguler/simpanan) x satu
     * tanggal efektif x satu cell efektif. Contoh: 4 dari 10 bag kembali
     * tanggal 18 -> batch tampil sebagai 2 kolom (6 bag tgl 15, 4 bag tgl 18).
     *
     * @param  Collection<int, SerahTerimaBatch>  $batches
     * @param  array  $lokasi  hasil hitung()
     * @return array<int, array>  daftar kolom, tiap kolom berisi:
     *  - batch, batch_id
     *  - bag_slots              nomor bag asli yang ada di kolom ini (urut)
     *  - di_simpanan, tanggal, waktu, kode_cell
     *  - kembali_dari_simpanan, asal_simpanan
     *  - pernah_dipindah        tingkat BATCH: true kalau bag mana pun di batch ini pernah dipindah
     */
    public static function kolom(Collection $batches, array $lokasi): array
    {
        $kolom = [];

        foreach ($batches as $batch) {
            $bagBatch = $lokasi[$batch->id] ?? [];
            $batchPernahDipindah = collect($bagBatch)->contains('pernah_dipindah', true);

            foreach ($bagBatch as $nomor => $l) {
                $key = $batch->id.'|'.($l['di_simpanan'] ? 'S' : 'R').'|'.$l['tanggal'].'|'.$l['kode_cell'];

                if (! isset($kolom[$key])) {
                    $kolom[$key] = [
                        'batch'                 => $batch,
                        'batch_id'              => $batch->id,
                        'bag_slots'             => [],
                        'di_simpanan'           => $l['di_simpanan'],
                        'tanggal'               => $l['tanggal'],
                        'waktu'                 => $l['waktu'],
                        'kode_cell'             => $l['kode_cell'],
                        'kembali_dari_simpanan' => $l['kembali_dari_simpanan'],
                        'asal_simpanan'         => $l['asal_simpanan'],
                        'pernah_dipindah'       => $batchPernahDipindah,
                    ];
                }

                $kolom[$key]['bag_slots'][] = $nomor;

                // Kalau ada beberapa bag dengan waktu berbeda di hari & cell yang sama,
                // pakai waktu paling akhir.
                if ($l['waktu'] && (! $kolom[$key]['waktu'] || $l['waktu']->gt($kolom[$key]['waktu']))) {
                    $kolom[$key]['waktu'] = $l['waktu'];
                }

                if ($l['kembali_dari_simpanan']) {
                    $kolom[$key]['kembali_dari_simpanan'] = true;
                    $kolom[$key]['asal_simpanan'] = $l['asal_simpanan'];
                }
            }
        }

        return array_values($kolom);
    }

    /**
     * Id batch yang punya bag KELUAR dari simpanan ke cell reguler pada
     * rentang tanggal tertentu (inklusif). Dipakai sebagai KANDIDAT saat
     * menarik data per tanggal; posisi akhir tiap bag tetap ditentukan
     * oleh hitung() (bisa saja bag itu sudah dipindah lagi sesudahnya).
     *
     * Untuk satu tanggal, isi $dari dan $sampai sama.
     *
     * @return array<int, int>
     */
    public static function batchIdKembaliPada(string $dari, string $sampai): array
    {
        return StockTransferBag::query()
            ->join('cells as dari', 'dari.id', '=', 'stock_transfer_bags.from_cell_id')
            ->join('cells as ke', 'ke.id', '=', 'stock_transfer_bags.to_cell_id')
            ->where('dari.is_simpanan', true)
            ->where('ke.is_simpanan', false)
            ->whereDate('stock_transfer_bags.transferred_at', '>=', $dari)
            ->whereDate('stock_transfer_bags.transferred_at', '<=', $sampai)
            ->distinct()
            ->pluck('stock_transfer_bags.batch_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Id batch yang SAAT INI punya minimal satu bag di cell simpanan.
     * Dipakai untuk menarik kandidat data tab "Simpanan". Posisi akhir
     * tetap ditentukan oleh hitung().
     *
     * @return array<int, int>
     */
    public static function batchIdPernahMasukSimpanan(): array
    {
        return StockTransferBag::query()
            ->join('cells as ke', 'ke.id', '=', 'stock_transfer_bags.to_cell_id')
            ->where('ke.is_simpanan', true)
            ->distinct()
            ->pluck('stock_transfer_bags.batch_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * True kalau batch ini punya riwayat pemindahan (bag mana pun).
     * Dipakai untuk memblokir koreksi dan hapus.
     */
    public static function pernahDipindah(int $batchId): bool
    {
        return StockTransferBag::where('batch_id', $batchId)->exists();
    }
}
