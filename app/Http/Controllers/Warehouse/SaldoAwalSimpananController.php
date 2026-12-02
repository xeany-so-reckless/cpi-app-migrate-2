<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\Cell;
use App\Models\Product;
use App\Models\SerahTerimaBatch;
use App\Models\StockTransferBag;
use App\Support\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Upload saldo awal CELL SIMPANAN (1C01-1C06) dari Excel hitungan lapangan.
 *
 * Format Excel (header baris pertama yang memuat CELL / KODE / ITEM / BAG / KG / TOTAL):
 *  - CELL  hanya terisi di baris pertama tiap cell
 *  - KODE, ITEM, BAG, TOTAL hanya terisi di baris pertama tiap produk
 *  - KG    terisi di SETIAP baris = berat satu bag
 *
 * Cara masuk ke sistem (tanpa migration, tanpa reservasi):
 *  1. Tiap grup produk dipecah per 10 bag -> 1 batch "saldo awal"
 *     (kode_produksi SALDO-<CELL>-<NNN>), dengan kg per bag dari Excel
 *     dan tanggal_produksi di Okt-Des (warna KUNING dihitung otomatis
 *     oleh sistem dari tanggal ini).
 *  2. Tiap bag dicatat sebagai pemindahan dari cell khusus "SALDO-AWAL"
 *     (cell tidak aktif, bukan simpanan) ke cell simpanan tujuan lewat
 *     stock_transfer_bags. Jadi semua fitur yang sudah ada (angka bag/kg,
 *     daftar produk, warna, daftar bag, filter, dan Pindahkan ke cell
 *     biasa) langsung jalan tanpa diubah.
 *
 * Alur dua langkah: preview() hanya validasi & ringkasan (tidak menulis
 * apa-apa), simpan() menulis semuanya dalam SATU transaksi. Keduanya
 * menerima file yang sama (stateless - tidak ada file disimpan di server).
 */
class SaldoAwalSimpananController extends Controller
{
    private const TANGGAL_DEFAULT = '2026-12-01';

    private const KODE_CELL_ASAL = 'SALDO-AWAL';

    private const PREFIX_KODE_PRODUKSI = 'SALDO';

    private const MAKS_BAG_PER_BATCH = 10;

    public function preview(Request $request): JsonResponse
    {
        $this->cekRole($request);

        $h = $this->analisis($request);

        return response()->json([
            'success'      => true,
            'bisaDisimpan' => count($h['errors']) === 0,
            'errors'       => $h['errors'],
            'warnings'     => $h['warnings'],
            'tanggal'      => $h['tanggal'],
            'namaFile'     => $h['namaFile'],
            'ringkasan'    => $h['ringkasan'],
            'detail'       => $h['detail'],
            'total'        => $h['total'],
        ]);
    }

    public function simpan(Request $request): JsonResponse
    {
        $user = $this->cekRole($request);

        $h = $this->analisis($request);

        if (count($h['errors']) > 0) {
            return response()->json([
                'message' => 'Data belum bisa disimpan: '.count($h['errors']).' masalah ditemukan. Jalankan preview lalu perbaiki Excel-nya.',
                'errors'  => $h['errors'],
            ], 422);
        }

        $groups = $h['groups'];
        $tanggal = $h['tanggal'];
        $namaFile = $h['namaFile'];

        $hasil = DB::transaction(function () use ($groups, $tanggal, $user) {
            // Cell asal khusus (dibuat sekali, otomatis). Tidak aktif &
            // bukan simpanan, jadi tidak muncul di tabel Stock maupun
            // dropdown cell manapun.
            $cellAsal = Cell::firstOrCreate(
                ['kode_cell' => self::KODE_CELL_ASAL],
                ['kapasitas_max' => 0, 'is_active' => false, 'is_simpanan' => false]
            );

            // Lock cell simpanan tujuan (urut by id supaya tidak deadlock),
            // lalu cek ulang "masih kosong" DI DALAM transaksi - aman dari
            // klik ganda / dua orang upload bersamaan.
            $kodeCells = collect($groups)->pluck('cell')->unique()->values()->all();
            $cells = Cell::whereIn('kode_cell', $kodeCells)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('kode_cell');

            foreach ($kodeCells as $kode) {
                $cell = $cells->get($kode);
                if (! $cell || ! $cell->isSimpanan() || ! $cell->is_active) {
                    abort(422, "Cell {$kode} bukan cell simpanan aktif.");
                }
            }

            $now = now();
            // cell_id => nomor urut batch saldo awal TERAKHIR. Mulai dari
            // nomor yang sudah ada (kalau cell pernah di-upload), supaya
            // kode_produksi tidak bentrok dan stock lama tidak tertimpa.
            $urut = [];
            foreach ($cells as $c) {
                $urut[$c->id] = $this->nomorBatchTerakhir($c);
            }
            $ringkas = [];       // kode_cell => ['bag' => , 'kg' => , 'batch' => ]
            $jumlahBatch = 0;
            $jumlahBag = 0;
            $totalKg = 0.0;

            foreach ($groups as $g) {
                $cell = $cells->get($g['cell']);

                foreach (array_chunk($g['kgs'], self::MAKS_BAG_PER_BATCH) as $potongan) {
                    $urut[$cell->id] = ($urut[$cell->id] ?? 0) + 1;
                    $kodeProduksi = sprintf('%s-%s-%03d', self::PREFIX_KODE_PRODUKSI, $cell->kode_cell, $urut[$cell->id]);

                    $attr = [
                        'kode_produksi'                => $kodeProduksi,
                        'tanggal_produksi'             => $tanggal,
                        'no_trolly'                    => $kodeProduksi,
                        'produk_id'                    => $g['produk_id'],
                        'jumlah_bag'                   => count($potongan),
                        'kode_cell'                    => null,
                        'status_approval'              => 'VERIFIED & APPROVED',
                        'status_approval_admin_gudang' => 'VERIFIED & APPROVED',
                        'status_approval_spv'          => 'VERIFIED & APPROVED',
                        'tally_produksi_user_id'       => $user->id,
                        'tally_gudang_user_id'         => $user->id,
                        'admin_gudang_user_id'         => $user->id,
                    ];

                    for ($i = 1; $i <= 10; $i++) {
                        $attr["kg_bag_{$i}"] = $potongan[$i - 1] ?? 0;
                        $attr["status_bag_{$i}"] = $i <= count($potongan) ? 'OK VERIFIED' : '-';
                    }

                    $batch = new SerahTerimaBatch();
                    $batch->forceFill($attr)->save();

                    $baris = [];
                    foreach ($potongan as $idx => $kg) {
                        $baris[] = [
                            'batch_id'       => $batch->id,
                            'nomor_bag'      => $idx + 1,
                            'from_cell_id'   => $cellAsal->id,
                            'to_cell_id'     => $cell->id,
                            'kg'             => $kg,
                            'user_id'        => $user->id,
                            'transferred_at' => $now,
                            'created_at'     => $now,
                            'updated_at'     => $now,
                        ];
                    }
                    StockTransferBag::insert($baris);

                    $kgBatch = array_sum($potongan);
                    $jumlahBatch++;
                    $jumlahBag += count($potongan);
                    $totalKg += $kgBatch;

                    $ringkas[$cell->kode_cell]['bag'] = ($ringkas[$cell->kode_cell]['bag'] ?? 0) + count($potongan);
                    $ringkas[$cell->kode_cell]['kg'] = ($ringkas[$cell->kode_cell]['kg'] ?? 0) + $kgBatch;
                    $ringkas[$cell->kode_cell]['batch'] = ($ringkas[$cell->kode_cell]['batch'] ?? 0) + 1;
                }
            }

            return [
                'jumlahBag'   => $jumlahBag,
                'jumlahBatch' => $jumlahBatch,
                'totalKg'     => round($totalKg, 2),
                'perCell'     => $ringkas,
            ];
        });

        $rincianCell = collect($hasil['perCell'])
            ->map(fn ($v, $kode) => "{$kode}: {$v['bag']} bag")
            ->implode(', ');

        ActivityLogger::log(
            'warehouse_stock',
            'create',
            "{$user->employee_code} ({$user->name}) upload saldo awal cell simpanan: {$namaFile} - {$hasil['jumlahBag']} bag ({$hasil['totalKg']} kg), {$hasil['jumlahBatch']} batch saldo awal, tanggal produksi {$tanggal} | {$rincianCell}",
            $user
        );

        return response()->json([
            'success'     => true,
            'message'     => "{$hasil['jumlahBag']} bag ({$hasil['totalKg']} kg) berhasil dimasukkan ke cell simpanan.",
            'jumlahBag'   => $hasil['jumlahBag'],
            'jumlahBatch' => $hasil['jumlahBatch'],
            'totalKg'     => $hasil['totalKg'],
        ]);
    }

    // =====================================================================
    // Internal
    // =====================================================================

    /**
     * Pengecekan role di server (selain middleware route), sama seperti
     * StockController::transfer().
     */
    private function cekRole(Request $request)
    {
        $user = $request->user('tally');

        if (! $user->hasAnyRole(['admin_gudang', 'supervisor_gudang'])) {
            ActivityLogger::log(
                'warehouse_stock',
                'create',
                "DITOLAK: {$user->employee_code} ({$user->name}) mencoba upload saldo awal cell simpanan tapi role tidak diizinkan",
                $user
            );

            abort(403, 'Anda tidak memiliki akses untuk aksi ini.');
        }

        return $user;
    }

    /**
     * Baca Excel + validasi lengkap. TIDAK menulis apa-apa ke database.
     * Dipakai bersama oleh preview() dan simpan().
     */
    private function analisis(Request $request): array
    {
        $request->validate([
            'file'             => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
            'tanggal_produksi' => ['nullable', 'date'],
        ]);

        $file = $request->file('file');
        $tanggal = Carbon::parse($request->input('tanggal_produksi') ?: self::TANGGAL_DEFAULT)->format('Y-m-d');
        $bulan = (int) Carbon::parse($tanggal)->format('n');

        $hasil = [
            'groups'    => [],
            'errors'    => [],
            'warnings'  => [],
            'tanggal'   => $tanggal,
            'namaFile'  => $file->getClientOriginalName(),
            'ringkasan' => [],
            'detail'    => [],
            'total'     => ['bag' => 0, 'kg' => 0.0, 'grup' => 0, 'batch' => 0],
        ];

        // Warna kuning = Okt-Des. Tanggal di luar itu akan membuat bag
        // berwarna lain, jadi ditolak.
        if ($bulan < 10) {
            $hasil['errors'][] = "Tanggal produksi {$tanggal} bukan Oktober-Desember, sehingga warnanya bukan kuning. Pilih tanggal di bulan Oktober sampai Desember.";
        }

        $sheet = IOFactory::load($file->getRealPath())->getActiveSheet();
        $rows = $sheet->toArray(null, true, false, true);

        // --- Cari baris header & posisi kolom berdasarkan nama ---
        $headerKey = null;
        $colCell = $colKode = $colItem = $colBag = $colKg = $colTotal = null;

        foreach ($rows as $key => $row) {
            if ($key > 10) {
                break;
            }

            $map = [];
            foreach ($row as $letter => $text) {
                $norm = strtoupper(trim((string) $text));
                if ($norm !== '') {
                    $map[$norm] = $letter;
                }
            }

            $c = $map['CELL'] ?? $map['KODE CELL'] ?? null;
            $k = $map['KODE'] ?? $map['KODE PRODUK'] ?? null;
            $b = $map['BAG'] ?? $map['JUMLAH (BAG)'] ?? null;
            $g = $map['KG'] ?? null;

            if ($c && $k && $b && $g) {
                $headerKey = $key;
                $colCell = $c;
                $colKode = $k;
                $colBag = $b;
                $colKg = $g;
                $colItem = $map['ITEM'] ?? $map['NAMA PRODUK'] ?? null;
                $colTotal = $map['TOTAL'] ?? null;
                break;
            }
        }

        if ($headerKey === null) {
            $hasil['errors'][] = 'Format Excel tidak sesuai. Pastikan ada header CELL, KODE, ITEM, BAG, KG (dan TOTAL).';

            return $hasil;
        }

        // --- Baca baris jadi grup (cell + produk + daftar kg per bag) ---
        $groups = [];
        $gi = null;
        $cellSekarang = null;

        foreach ($rows as $key => $row) {
            if ($key <= $headerKey) {
                continue;
            }

            $cellTxt = $this->teks($row[$colCell] ?? null);
            $kodeTxt = $this->teks($row[$colKode] ?? null);
            $itemTxt = $colItem ? $this->teks($row[$colItem] ?? null) : '';
            $bagRaw = $row[$colBag] ?? null;
            $kgRaw = $row[$colKg] ?? null;
            $totalRaw = $colTotal ? ($row[$colTotal] ?? null) : null;

            $kgAda = $kgRaw !== null && $kgRaw !== '';
            $bagAda = $bagRaw !== null && $bagRaw !== '';

            if ($cellTxt === '' && $kodeTxt === '' && $itemTxt === '' && ! $kgAda && ! $bagAda) {
                continue; // baris kosong
            }

            if ($cellTxt !== '') {
                $cellSekarang = strtoupper($cellTxt);
                $gi = null;
            }

            if ($kodeTxt !== '' || $itemTxt !== '') {
                $groups[] = [
                    'baris'   => $key,
                    'cell'    => $cellSekarang,
                    'kode'    => $this->normalKode($kodeTxt),
                    'item'    => $itemTxt,
                    'bag'     => is_numeric($bagRaw) ? (int) $bagRaw : null,
                    'total'   => is_numeric($totalRaw) ? (float) $totalRaw : null,
                    'kgAsli'  => [],
                    'kgs'     => [],
                    'produk_id' => null,
                ];
                $gi = array_key_last($groups);
            }

            if ($kgAda) {
                if ($gi === null) {
                    $hasil['errors'][] = "Baris {$key}: ada nilai KG tapi tidak ada produk di atasnya.";
                    continue;
                }
                if (! is_numeric($kgRaw)) {
                    $hasil['errors'][] = "Baris {$key}: nilai KG \"{$kgRaw}\" bukan angka.";
                    continue;
                }
                $groups[$gi]['kgAsli'][] = (float) $kgRaw;
            }
        }

        if (count($groups) === 0) {
            $hasil['errors'][] = 'Tidak ada data yang terbaca dari Excel.';

            return $hasil;
        }

        // --- Validasi per grup ---
        $cacheProduk = [];

        foreach ($groups as $idx => $g) {
            $label = "Baris {$g['baris']} (Cell ".($g['cell'] ?: '?').", kode {$g['kode']})";

            if (! $g['cell']) {
                $hasil['errors'][] = "{$label}: kode cell kosong.";
            }

            if ($g['bag'] === null || $g['bag'] <= 0) {
                $hasil['errors'][] = "{$label}: kolom BAG kosong atau tidak valid.";
            } elseif (count($g['kgAsli']) !== $g['bag']) {
                $hasil['errors'][] = "{$label}: kolom BAG {$g['bag']} tapi baris KG yang terisi ".count($g['kgAsli']).'.';
            }

            foreach ($g['kgAsli'] as $kg) {
                if ($kg <= 0) {
                    $hasil['errors'][] = "{$label}: ada nilai KG nol atau minus.";
                    break;
                }
            }

            // Pembulatan: kolom kg di batch hanya 1 desimal.
            $kgs = [];
            foreach ($g['kgAsli'] as $kg) {
                $bulat = round($kg, 1);
                if (abs($bulat - $kg) > 1e-9) {
                    $hasil['warnings'][] = "{$label}: KG {$kg} dibulatkan menjadi {$bulat} (kolom kg batch hanya 1 desimal).";
                }
                $kgs[] = $bulat;
            }
            $groups[$idx]['kgs'] = $kgs;

            if ($g['total'] !== null && abs(array_sum($g['kgAsli']) - $g['total']) > 0.1) {
                $hasil['warnings'][] = "{$label}: kolom TOTAL ".$g['total'].' tidak sama dengan jumlah KG '.round(array_sum($g['kgAsli']), 2).'.';
            }

            // Produk: utamakan kode, cadangan nama persis.
            if ($g['kode'] === '' && $g['item'] === '') {
                $hasil['errors'][] = "{$label}: kode produk dan nama item kosong.";
            } else {
                $ck = $g['kode'].'|'.strtoupper($g['item']);
                if (! array_key_exists($ck, $cacheProduk)) {
                    $p = $g['kode'] !== '' ? Product::where('code', $g['kode'])->first() : null;
                    if (! $p && $g['item'] !== '') {
                        $p = Product::whereRaw('UPPER(name) = ?', [strtoupper($g['item'])])->first();
                    }
                    $cacheProduk[$ck] = $p;
                }

                $p = $cacheProduk[$ck];
                if (! $p) {
                    $hasil['errors'][] = "{$label}: produk \"{$g['item']}\" tidak ditemukan di sistem.";
                } else {
                    $groups[$idx]['produk_id'] = $p->id;
                    $groups[$idx]['produk_nama'] = $p->name;
                }
            }
        }

        // --- Validasi cell tujuan ---
        $kodeCells = collect($groups)->pluck('cell')->filter()->unique()->values()->all();
        $cells = Cell::whereIn('kode_cell', $kodeCells)->get()->keyBy('kode_cell');

        foreach ($kodeCells as $kode) {
            $cell = $cells->get($kode);

            if (! $cell) {
                $hasil['errors'][] = "Cell {$kode} tidak ditemukan di sistem.";
                continue;
            }
            if (! $cell->isSimpanan()) {
                $hasil['errors'][] = "Cell {$kode} bukan cell simpanan. Upload ini hanya untuk cell simpanan.";
                continue;
            }
            if (! $cell->is_active) {
                $hasil['errors'][] = "Cell {$kode} sedang tidak aktif.";
                continue;
            }

            // Cell boleh sudah berisi: upload ini MENAMBAH, tidak menimpa.
            if ($this->nomorBatchTerakhir($cell) > 0) {
                $hasil['warnings'][] = "Cell {$kode} sudah pernah di-upload saldo awal sebelumnya. Pastikan file ini BUKAN file yang sama, karena hasilnya akan DITAMBAHKAN lagi (bag jadi dobel).";
            }
        }

        // --- Ringkasan ---
        $ringkasan = [];
        $totalBag = 0;
        $totalKg = 0.0;
        $totalBatch = 0;

        foreach ($groups as $g) {
            $kode = $g['cell'] ?: '?';
            $bag = count($g['kgs']);
            $kg = array_sum($g['kgs']);
            $batch = (int) ceil($bag / self::MAKS_BAG_PER_BATCH);

            $cellObj = $cells->get($kode);
            $ringkasan[$kode] ??= [
                'cell'     => $kode,
                'bag'      => 0,
                'kg'       => 0.0,
                'produk'   => 0,
                'batch'    => 0,
                'sudahBag' => $cellObj ? $cellObj->stockBag() : 0,
                'sudahKg'  => $cellObj ? round($cellObj->terpakaiKg(), 2) : 0,
            ];
            $ringkasan[$kode]['bag'] += $bag;
            $ringkasan[$kode]['kg'] += $kg;
            $ringkasan[$kode]['produk']++;
            $ringkasan[$kode]['batch'] += $batch;

            $hasil['detail'][] = [
                'cell'   => $kode,
                'kode'   => $g['kode'],
                'item'   => $g['produk_nama'] ?? $g['item'],
                'bag'    => $bag,
                'kg'     => round($kg, 2),
            ];

            $totalBag += $bag;
            $totalKg += $kg;
            $totalBatch += $batch;
        }

        ksort($ringkasan);
        foreach ($ringkasan as &$r) {
            $r['kg'] = round($r['kg'], 2);
        }
        unset($r);

        $hasil['groups'] = $groups;
        $hasil['ringkasan'] = array_values($ringkasan);
        $hasil['total'] = [
            'bag'   => $totalBag,
            'kg'    => round($totalKg, 2),
            'grup'  => count($groups),
            'batch' => $totalBatch,
        ];

        return $hasil;
    }

    /**
     * Nomor urut batch saldo awal TERAKHIR untuk cell ini (0 = belum
     * pernah di-upload). Dipakai supaya upload berikutnya melanjutkan
     * penomoran (SALDO-1C01-041, 042, ...) tanpa menyentuh data lama.
     */
    private function nomorBatchTerakhir(Cell $cell): int
    {
        $prefix = self::PREFIX_KODE_PRODUKSI.'-'.$cell->kode_cell.'-';
        $max = 0;

        SerahTerimaBatch::where('kode_produksi', 'like', $prefix.'%')
            ->pluck('kode_produksi')
            ->each(function ($kode) use ($prefix, &$max) {
                $n = (int) substr($kode, strlen($prefix));
                if ($n > $max) {
                    $max = $n;
                }
            });

        return $max;
    }

    private function teks($v): string
    {
        return trim((string) ($v ?? ''));
    }

    /** 18 / 18.0 / "18" -> "18"; selain angka bulat dibiarkan apa adanya. */
    private function normalKode(string $s): string
    {
        if ($s !== '' && is_numeric($s) && (float) $s == floor((float) $s)) {
            return (string) (int) (float) $s;
        }

        return $s;
    }
}
