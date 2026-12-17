<?php

namespace App\Http\Controllers\SerahTerima;

use App\Http\Controllers\Controller;
use App\Models\Cell;
use App\Models\CellReservation;
use App\Models\OutboundShipmentCellBag;
use App\Models\Product;
use App\Models\SerahTerimaBatch;
use App\Models\StockTransferBag;
use App\Support\ActivityLogger;
use App\Support\BagLokasiEfektif;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SerahTerimaController extends Controller
{
    /**
     * Menampilkan halaman utama. Menggantikan #mainPage di Index.html lama.
     */
    public function index(): View
    {
        $products = Product::query()
            ->active()
            ->orderBy('code')
            ->get(['code', 'name'])
            ->map(fn (Product $p) => ['code' => $p->code, 'name' => $p->name])
            ->values();

        return view('serah-terima.index', [
            'products' => $products,
        ]);
    }

    private const RELASI_BATCH = ['produk', 'tallyProduksi', 'tallyGudang', 'adminGudang', 'supervisor', 'cellReservation'];

    /**
     * Menggantikan getDataByDate() di code.gs.
     *
     * REVISI pemindahan simpanan: filter tanggal sekarang memakai TANGGAL
     * EFEKTIF per bag (lihat App\Support\BagLokasiEfektif), bukan lagi
     * prefix kode_produksi. Bag yang belum pernah dipindah tetap muncul di
     * tanggal produksinya; bag yang kembali dari simpanan muncul di tanggal
     * kembalinya dengan cell baru; bag yang sedang di simpanan tidak muncul
     * di sini (lihat simpanan()). kode_produksi tidak pernah berubah.
     */
    public function data(Request $request): JsonResponse
    {
        $tanggal = $request->query('tanggal');
        $tgl = $tanggal ? Carbon::parse($tanggal)->format('Y-m-d') : null;

        $query = SerahTerimaBatch::with(self::RELASI_BATCH)
            ->where('kode_produksi', 'not like', 'SALDO-%') // batch saldo awal cell simpanan disembunyikan
            ->orderBy('id');

        if ($tgl) {
            $kembaliIds = BagLokasiEfektif::batchIdKembaliPada($tgl, $tgl);

            $query->where(function ($q) use ($tgl, $kembaliIds) {
                $q->whereDate('tanggal_produksi', $tgl);

                if ($kembaliIds) {
                    $q->orWhereIn('id', $kembaliIds);
                }
            });
        }

        $batches = $query->get();
        $kolom = BagLokasiEfektif::kolom($batches, BagLokasiEfektif::hitung($batches));

        $hasil = collect($kolom)
            ->filter(fn (array $k) => ! $k['di_simpanan'] && (! $tgl || $k['tanggal'] === $tgl))
            ->map(fn (array $k) => $this->formatBatch($k['batch'], $k))
            ->values();

        return response()->json($hasil);
    }

    /**
     * BARU - Data tab "Simpanan": bag yang SAAT INI berada di cell
     * simpanan (1C01-1C06), dikelompokkan per batch & cell simpanan.
     * Tanpa filter tanggal. Batch SALDO- tetap disembunyikan.
     */
    public function simpanan(Request $request): JsonResponse
    {
        $ids = BagLokasiEfektif::batchIdPernahMasukSimpanan();

        if (! $ids) {
            return response()->json([]);
        }

        $batches = SerahTerimaBatch::with(self::RELASI_BATCH)
            ->where('kode_produksi', 'not like', 'SALDO-%')
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();

        $kolom = BagLokasiEfektif::kolom($batches, BagLokasiEfektif::hitung($batches));

        $hasil = collect($kolom)
            ->filter(fn (array $k) => $k['di_simpanan'])
            ->map(fn (array $k) => $this->formatBatch($k['batch'], $k))
            ->values();

        return response()->json($hasil);
    }

    /**
     * BARU - Menampilkan halaman Dashboard Rekap.
     * Halaman ini murni shell HTML, semua data diambil lewat fetch()
     * ke endpoint dashboardData() di bawah (konsisten dengan pola
     * halaman index yang sudah ada: render dulu, data nyusul via JS).
     * Bisa diakses semua role (tidak ada authorizeRole di sini).
     */
    public function dashboard(): View
    {
        return view('serah-terima.dashboard');
    }

    /**
     * BARU - Endpoint API agregasi untuk Dashboard Rekap.
     * Menerima parameter query: dari=YYYY-MM-DD & sampai=YYYY-MM-DD
     * Default: 7 hari terakhir kalau parameter tidak dikirim.
     *
     * Return 4 blok data:
     * - summary   : total bag, total kg, total batch untuk rentang terpilih
     * - trend     : total bag & kg per tanggal (buat chart trend harian)
     * - per_produk: breakdown per produk, diurutkan dari yang paling banyak
     * - per_cell  : breakdown per cell, diurutkan dari yang paling banyak
     */
    public function dashboardData(Request $request): JsonResponse
    {
        $dari = $request->query('dari') ?: now()->subDays(6)->format('Y-m-d');
        $sampai = $request->query('sampai') ?: now()->format('Y-m-d');

        // REVISI pemindahan simpanan: dihitung PER BAG berdasarkan tanggal &
        // cell efektif (BagLokasiEfektif), bukan SUM di SQL. Bag yang sedang
        // di cell simpanan tidak dihitung; bag yang kembali dari simpanan
        // dihitung di tanggal kembalinya dengan cell barunya. Bag reject
        // tetap dihitung (semantik lama tidak berubah). Batch SALDO- dikecualikan.
        $kembaliIds = BagLokasiEfektif::batchIdKembaliPada($dari, $sampai);

        $batches = SerahTerimaBatch::with('produk:id,code,name')
            ->where('kode_produksi', 'not like', 'SALDO-%')
            ->where(function ($q) use ($dari, $sampai, $kembaliIds) {
                $q->whereBetween('tanggal_produksi', [$dari, $sampai]);

                if ($kembaliIds) {
                    $q->orWhereIn('id', $kembaliIds);
                }
            })
            ->get();

        $lokasi = BagLokasiEfektif::hitung($batches);

        $totalBag = 0;
        $totalKg = 0.0;
        $batchSet = [];
        $trend = [];
        $perProduk = [];
        $perCell = [];

        foreach ($batches as $batch) {
            foreach ($lokasi[$batch->id] ?? [] as $nomor => $l) {
                if ($l['di_simpanan'] || $l['tanggal'] < $dari || $l['tanggal'] > $sampai) {
                    continue;
                }

                $kg = (float) $batch->{"kg_bag_{$nomor}"};

                $totalBag++;
                $totalKg += $kg;
                $batchSet[$batch->id] = true;

                $tgl = $l['tanggal'];
                $trend[$tgl]['bag'] = ($trend[$tgl]['bag'] ?? 0) + 1;
                $trend[$tgl]['kg'] = ($trend[$tgl]['kg'] ?? 0) + $kg;

                $pid = $batch->produk_id;
                $perProduk[$pid]['kode'] = $batch->produk->code ?? '-';
                $perProduk[$pid]['nama'] = $batch->produk->name ?? '-';
                $perProduk[$pid]['bag'] = ($perProduk[$pid]['bag'] ?? 0) + 1;
                $perProduk[$pid]['kg'] = ($perProduk[$pid]['kg'] ?? 0) + $kg;

                if ($l['kode_cell'] !== null && $l['kode_cell'] !== '') {
                    $c = $l['kode_cell'];
                    $perCell[$c]['bag'] = ($perCell[$c]['bag'] ?? 0) + 1;
                    $perCell[$c]['kg'] = ($perCell[$c]['kg'] ?? 0) + $kg;
                    $perCell[$c]['batch'][$batch->id] = true;
                }
            }
        }

        ksort($trend);
        uasort($perProduk, fn ($a, $b) => $b['bag'] <=> $a['bag']);
        uasort($perCell, fn ($a, $b) => $b['bag'] <=> $a['bag']);

        return response()->json([
            'summary' => [
                'dari'        => $dari,
                'sampai'      => $sampai,
                'total_bag'   => $totalBag,
                'total_kg'    => round($totalKg, 1),
                'total_batch' => count($batchSet),
            ],
            'trend' => collect($trend)->map(fn ($t, $tgl) => [
                'tanggal'   => $tgl,
                'total_bag' => (int) $t['bag'],
                'total_kg'  => round((float) $t['kg'], 1),
            ])->values(),
            'per_produk' => collect($perProduk)->map(fn ($p) => [
                'kode_produk' => $p['kode'],
                'nama_produk' => $p['nama'],
                'total_bag'   => (int) $p['bag'],
                'total_kg'    => round((float) $p['kg'], 1),
            ])->values(),
            'per_cell' => collect($perCell)->map(fn ($c, $kode) => [
                'kode_cell'   => (string) $kode,
                'total_bag'   => (int) $c['bag'],
                'total_kg'    => round((float) $c['kg'], 1),
                'total_batch' => count($c['batch']),
            ])->values(),
        ]);
    }

    /**
     * BARU - Daftar Cell aktif beserta sisa kapasitas live saat ini.
     * Dipakai untuk dropdown TWH saat mau membuat reservasi baru.
     *
     * REVISI STEP 7: tambah info status lock produk (kode_cell mana yang
     * kosong vs sedang terkunci ke produk apa) - sesuai opsi A: TWH tetap
     * boleh reservasi Cell manapun (termasuk yang terkunci produk lain),
     * validasi keras baru terjadi nanti di store() saat TPR submit. Info
     * ini murni supaya TWH bisa milih dengan sadar dari sisi UI.
     */
    public function listCells(Request $request): JsonResponse
    {
        $cells = Cell::query()
            ->with('currentProduct:id,code,name')
            ->where('is_active', true)
            ->where('is_simpanan', false) // cell simpanan tidak menerima dari Inbound
            ->orderBy('kode_cell')
            ->get()
            ->map(fn (Cell $c) => [
                'id'                => $c->id,
                'kode_cell'         => $c->kode_cell,
                'kapasitas_max'     => $c->kapasitasBagUntukProduk($c->currentProduct),
                'sisa'              => $c->sisaKapasitas(),
                'is_kosong'         => $c->isKosong(),
                'produk_code'       => $c->currentProduct->code ?? null,
                'produk_name'       => $c->currentProduct->name ?? null,
            ]);

        return response()->json($cells);
    }

    /**
     * BARU - TWH pilih Cell duluan (sebelum TPR input batch), sistem
     * hitung sisa kapasitas cell tsb dan buat reservasi.
     * max_bag_allowed = MIN(10, sisa kapasitas saat itu).
     */
    public function storeCellReservation(Request $request): JsonResponse
    {
        $this->authorizeRole($request, ['tally_gudang'], 'create');

        $data = $request->validate([
            'cell_id' => ['required', 'exists:cells,id'],
        ]);

        $cell = Cell::findOrFail($data['cell_id']);
        $user = $request->user('tally');

        if (! $cell->is_active) {
            return response()->json(['message' => 'Cell ini sedang tidak aktif.'], 422);
        }

        if ($cell->isSimpanan()) {
            return response()->json([
                'message' => "Cell {$cell->kode_cell} adalah cell simpanan dan tidak bisa dipakai untuk reservasi Inbound.",
            ], 422);
        }

        $sisa = $cell->sisaKapasitas();

        if ($sisa <= 0) {
            return response()->json([
                'message' => "Cell {$cell->kode_cell} sudah penuh, sisa kapasitas 0 bag.",
            ], 422);
        }

        $maxBagAllowed = min(10, $sisa);

        $reservation = CellReservation::create([
            'cell_id'            => $cell->id,
            'max_bag_allowed'    => $maxBagAllowed,
            'status'             => 'PENDING',
            'created_by_user_id' => $user->id,
        ]);

        $this->catatLog(
            'create',
            "{$user->employee_code} ({$user->name}) membuat reservasi Cell {$cell->kode_cell} (maks {$maxBagAllowed} bag, sisa kapasitas saat itu: {$sisa} bag)",
            $user
        );

        return response()->json([
            'success' => true,
            'reservation' => [
                'id'              => $reservation->id,
                'kode_cell'       => $cell->kode_cell,
                'max_bag_allowed' => $reservation->max_bag_allowed,
            ],
        ]);
    }

    /**
     * BARU - Daftar reservasi Cell yang masih PENDING (belum dipakai TPR),
     * dipakai untuk dropdown di form input Tally Produksi.
     *
     * REVISI STEP 7: `produk_codes` (array, dari pivot product_cell)
     * diganti jadi `produk_code` tunggal (string kode produk yang sedang
     * mengunci Cell ini, atau null kalau Cell masih kosong/bebas produk
     * apapun) - mengikuti model lock per kode produk spesifik.
     */
    public function listCellReservations(Request $request): JsonResponse
    {
        $reservations = CellReservation::with(['cell.currentProduct:id,code'])
            ->where('status', 'PENDING')
            ->whereHas('cell', fn ($q) => $q->where('is_simpanan', false))
            ->orderBy('created_at')
            ->get()
            ->map(fn (CellReservation $r) => [
                'id'              => $r->id,
                'kode_cell'       => $r->cell->kode_cell,
                'max_bag_allowed' => $r->max_bag_allowed,
                'dibuat_oleh'     => $r->createdBy->name ?? '-',
                'dibuat_pada'     => $r->created_at->format('d/m/Y H:i'),
                // null = Cell ini masih kosong, boleh produk apapun.
                // Diisi = Cell ini SUDAH terkunci ke 1 kode produk itu saja.
                'produk_code'     => $r->cell->currentProduct->code ?? null,
            ]);

        return response()->json($reservations);
    }

    /**
 * BARU - Admin Gudang membatalkan reservasi Cell yang masih PENDING
 * (mis. TWH salah pilih Cell). Reservasi yang sudah USED tidak bisa
 * dibatalkan lewat sini. Kapasitas Cell kembali otomatis karena
 * sisaKapasitas() hanya menghitung reservasi PENDING.
 */
public function cancelCellReservation(Request $request, CellReservation $reservation): JsonResponse
{
    $this->authorizeRole($request, ['admin_gudang'], 'delete');

    $user = $request->user('tally');

    $hasil = DB::transaction(function () use ($reservation) {
        // Lock + baca ulang status di dalam transaksi, cegah balapan
        // dengan TPR yang sedang menyimpan batch dari reservasi yang sama.
        $r = CellReservation::with('cell')
            ->where('id', $reservation->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($r->status !== 'PENDING') {
            return ['ok' => false, 'status' => $r->status];
        }

        $r->update(['status' => 'CANCELLED']);

        return [
            'ok'        => true,
            'kode_cell' => $r->cell->kode_cell,
            'max_bag'   => $r->max_bag_allowed,
        ];
    });

    if (! $hasil['ok']) {
        $this->catatLog(
            'delete',
            "DITOLAK: {$user->employee_code} ({$user->name}) mencoba membatalkan reservasi #{$reservation->id} tapi statusnya sudah {$hasil['status']}",
            $user
        );

        return response()->json([
            'message' => 'Reservasi ini sudah tidak bisa dibatalkan karena sudah dipakai Tally Produksi atau sudah dibatalkan.',
        ], 422);
    }

    $this->catatLog(
        'delete',
        "{$user->employee_code} ({$user->name}) membatalkan reservasi Cell {$hasil['kode_cell']} (maks {$hasil['max_bag']} bag)",
        $user
    );

    return response()->json(['success' => true]);
}

    /**
     * Menggantikan saveDataTallyProduksi() di code.gs.
     * REVISI STEP 7: validasi produk-cell sekarang pakai
     * Cell::bisaMenerimaProduk() (lock dinamis per kode produk), bukan
     * lagi pivot product_cell statis. Cell dikunci ke produk ini
     * (Cell::lockKeProduk()) setelah batch berhasil disimpan. Dibungkus
     * lockForUpdate() untuk cegah race condition 2 produk berbeda
     * rebutan Cell kosong yang sama secara bersamaan.
     */
    public function store(Request $request): JsonResponse
    {
        $this->authorizeRole($request, ['tally_produksi'], 'create');

        $data = $this->validateBatchInput($request);

        $reservation = CellReservation::with('cell')->find($data['reservation_id']);

        if (! $reservation || $reservation->status !== 'PENDING') {
            return response()->json(['message' => 'Reservasi Cell tidak valid atau sudah dipakai. Minta Tally Gudang buat reservasi baru.'], 422);
        }

        $produk = Product::where('code', $data['kode_item'])->first();
        if (! $produk) {
            return response()->json(['message' => 'Kode item tidak ditemukan.'], 422);
        }

        if ($this->isDuplicateTrolly($data['tanggal_produksi'], $data['no_trolly'])) {
            return response()->json([
                'message' => 'Nomor Trolly sudah pernah dimasukkan pada kode produksi tanggal ini!',
            ], 422);
        }

        $kodeProduksi = SerahTerimaBatch::generateKodeProduksi($data['tanggal_produksi'], $data['kode_item']);
        $user = $request->user('tally');

        $qrText = "Kode Prod: {$kodeProduksi}\nOleh Tally Prod: {$user->name}\nStatus: Recorded";
        $qrProdUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data='.urlencode($qrText);

        $batch = DB::transaction(function () use ($data, $produk, $kodeProduksi, $qrProdUrl, $user, $reservation) {
            // Lock row Cell di dalam transaksi - cegah 2 produk berbeda
            // rebutan Cell kosong yang sama pada saat hampir bersamaan.
            $cell = Cell::where('id', $reservation->cell_id)->lockForUpdate()->firstOrFail();

            if ($cell->isSimpanan()) {
                abort(422, "Cell {$cell->kode_cell} adalah cell simpanan dan tidak bisa menerima batch dari Inbound. Minta Tally Gudang buat reservasi di Cell lain.");
            }

            if (! $cell->bisaMenerimaProduk($produk)) {
                $namaTerkunci = $cell->currentProduct->name ?? '-';
                abort(422, "Produk \"{$produk->name}\" tidak bisa masuk Cell {$cell->kode_cell} - Cell ini sedang terkunci untuk produk \"{$namaTerkunci}\". Pilih reservasi Cell lain, atau tunggu Cell ini kosong.");
            }

            $batch = new SerahTerimaBatch([
                'kode_produksi'    => $kodeProduksi,
                'tanggal_produksi' => $data['tanggal_produksi'],
                'no_trolly'        => $data['no_trolly'],
                'produk_id'        => $produk->id,
                'jumlah_bag'       => $data['jumlah_bag'],
                'status_approval'  => 'BELUM APPROVED',
                'qr_prod_url'      => $qrProdUrl,
                'kode_cell'        => $cell->kode_cell,
            ]);

            $this->applyBagSlots($batch, $data['jumlah_bag'], $data['kg_bags']);
            $batch->tally_produksi_user_id = $user->id;
            $batch->save();

            $reservation->update([
                'status'   => 'USED',
                'batch_id' => $batch->id,
            ]);

            $cell->lockKeProduk($produk);

            return $batch;
        });

        $batch->load('produk');

        $this->catatLog(
            'create',
            "{$user->employee_code} ({$user->name}) membuat data produksi baru Kode Produksi: {$kodeProduksi} (Trolly {$data['no_trolly']}, Cell {$reservation->cell->kode_cell}, ".$this->ringkasBatch($batch).')',
            $user
        );

        return response()->json([
            'success' => true,
            'message' => 'Laporan berhasil direkam dengan Kode Produksi: '.$kodeProduksi,
        ]);
    }

    /**
     * Menggantikan updateKoreksiProduksi() di code.gs.
     * Tally Produksi tidak boleh mengedit lagi kalau Tally Gudang sudah
     * mulai memproses batch ini (ada bag yang sudah diverifikasi, atau
     * kode cell sudah disahkan). Supervisor tetap boleh override kapan saja.
     *
     * CATATAN: koreksi TIDAK mengubah reservasi Cell (Cell & jumlah_bag
     * maksimalnya tetap terikat ke reservasi awal). Kalau jumlah_bag mau
     * dinaikkan melebihi max_bag_allowed reservasi awal, harus ditolak.
     *
     * REVISI STEP 7: validasi produk-cell pakai Cell::bisaMenerimaProduk().
     * Karena batch ini SUDAH tercatat sebagai isi Cell tsb, produk yang
     * sama dengan currentProduct Cell pasti lolos - baru jadi masalah
     * kalau TPR coba ganti ke produk lain sementara Cell itu (secara
     * data) masih terkunci ke produk lama/produk lain.
     */
    public function update(Request $request, SerahTerimaBatch $batch): JsonResponse
    {
        $this->authorizeRole($request, ['tally_produksi', 'supervisor'], 'update');

        $user = $request->user('tally');
        $kodeProduksiLama = $batch->kode_produksi;

        // Batch yang bag-nya pernah dipindah (Warehouse Stock) tidak boleh
        // dikoreksi, siapa pun rolenya (termasuk Supervisor), supaya data
        // pemindahan tidak jadi tidak sinkron.
        if (BagLokasiEfektif::pernahDipindah($batch->id)) {
            $this->catatLog(
                'update',
                "DITOLAK: {$user->employee_code} ({$user->name}) mencoba mengoreksi {$kodeProduksiLama} tapi bag-nya sudah pernah dipindah",
                $user
            );

            return response()->json([
                'message' => 'Data tidak bisa dikoreksi karena sebagian/seluruh bag batch ini sudah pernah dipindahkan di Warehouse Stock.',
            ], 422);
        }

        if ($user->hasRole('tally_produksi') && $this->isLockedByGudang($batch)) {
            $this->catatLog(
                'update',
                "DITOLAK: {$user->employee_code} ({$user->name}) mencoba mengoreksi {$kodeProduksiLama} tapi sudah diproses Tally Gudang",
                $user
            );

            return response()->json([
                'message' => 'Data tidak bisa diedit karena Tally Gudang sudah memproses batch ini. Hubungi Supervisor jika perlu koreksi.',
            ], 422);
        }

        $data = $this->validateBatchInput($request, forUpdate: true);

        $produk = Product::where('code', $data['kode_item'])->first();
        if (! $produk) {
            return response()->json(['message' => 'Kode item tidak ditemukan.'], 422);
        }

        $reservation = $batch->cellReservation;
        if ($reservation) {
            $cell = $reservation->cell;

            if (! $cell->bisaMenerimaProduk($produk)) {
                $namaTerkunci = $cell->currentProduct->name ?? '-';

                return response()->json([
                    'message' => "Produk \"{$produk->name}\" tidak bisa dipakai di Cell {$cell->kode_cell} - Cell ini sedang terkunci untuk produk \"{$namaTerkunci}\". Hapus & buat ulang dengan reservasi baru kalau perlu ganti produk.",
                ], 422);
            }

            if ($data['jumlah_bag'] > $reservation->max_bag_allowed) {
                return response()->json([
                    'message' => "Jumlah bag melebihi kapasitas reservasi Cell {$cell->kode_cell} (maks {$reservation->max_bag_allowed} bag).",
                ], 422);
            }
        }

        $kodeProduksi = SerahTerimaBatch::generateKodeProduksi($data['tanggal_produksi'], $data['kode_item']);

        // Simpan nilai lama SEBELUM batch ditimpa, untuk log sebelum -> sesudah.
        $lama = [
            'kode'  => $batch->produk->code ?? '-',
            'bag'   => (int) $batch->jumlah_bag,
            'kgs'   => array_slice($batch->kg_bags_array, 0, (int) $batch->jumlah_bag),
            'total' => $this->totalKgMentah($batch),
        ];

        $batch->kode_produksi = $kodeProduksi;
        $batch->tanggal_produksi = $data['tanggal_produksi'];
        $batch->no_trolly = $data['no_trolly'];
        $batch->produk_id = $produk->id;
        $batch->jumlah_bag = $data['jumlah_bag'];

        $this->applyBagSlots($batch, $data['jumlah_bag'], $data['kg_bags']);

        $batch->status_approval = 'BELUM APPROVED';
        $batch->save();

        // Kalau produk diganti lewat koreksi ini, kunci Cell ikut produk
        // baru (Cell ini memang isinya cuma batch ini saja secara data).
        if ($reservation) {
            $reservation->cell->lockKeProduk($produk);
        }

        // Susun daftar perubahan (hanya yang berubah).
        $ubah = [];
        if ($lama['kode'] !== $produk->code) {
            $ubah[] = "Produk {$lama['kode']} → {$produk->code}";
        }
        if ($lama['bag'] !== (int) $batch->jumlah_bag) {
            $ubah[] = "Jumlah bag {$lama['bag']} → {$batch->jumlah_bag}";
        }
        $kgBaru = array_slice($batch->kg_bags_array, 0, (int) $batch->jumlah_bag);
        $maxIdx = max(count($lama['kgs']), count($kgBaru));
        for ($i = 0; $i < $maxIdx; $i++) {
            $o = isset($lama['kgs'][$i]) ? $this->fmtKg($lama['kgs'][$i]) : '-';
            $n = isset($kgBaru[$i]) ? $this->fmtKg($kgBaru[$i]) : '-';
            if ($o !== $n) {
                $ubah[] = 'Bag #'.($i + 1)." {$o} → {$n} kg";
            }
        }
        $ubah[] = 'Total '.$this->fmtKg($lama['total']).' → '.$this->fmtKg($this->totalKgMentah($batch)).' kg';

        $this->catatLog(
            'update',
            "{$user->employee_code} ({$user->name}) mengoreksi {$kodeProduksiLama} menjadi {$kodeProduksi} | ".implode(' | ', $ubah),
            $user
        );

        return response()->json(['success' => true, 'message' => 'Koreksi Berhasil Diperbarui!']);
    }

    /**
     * Menggantikan updateBagStatusWH() di code.gs.
     * $bagIndex dari JS = 0-based, dikonversi ke kolom 1-based di sini.
     */
    public function updateBagStatus(Request $request, SerahTerimaBatch $batch, int $bagIndex): JsonResponse
    {
        $this->authorizeRole($request, ['tally_gudang'], 'verify');

        $data = $request->validate([
            'status' => ['required', 'in:OK VERIFIED,TOLAK (REJECT)'],
        ]);

        $col = $bagIndex + 1;
        if ($col < 1 || $col > 10) {
            abort(422, 'Index bag tidak valid.');
        }

        $batch->{"status_bag_{$col}"} = $data['status'];
        $user = $request->user('tally');
        $batch->tally_gudang_user_id = $user->id;
        $batch->save();

        $kgBag = $this->fmtKg($batch->{"kg_bag_{$col}"});
        $kodeItem = $batch->produk->code ?? '-';

        $this->catatLog(
            'verify',
            "{$user->employee_code} ({$user->name}) mengubah status bag #{$col} ({$kgBag} kg, produk {$kodeItem}) pada {$batch->kode_produksi} menjadi {$data['status']}",
            $user
        );

        return response()->json(['success' => true]);
    }

    /**
     * Menggantikan pemanggilan updateBagStatusWH() berulang di
     * verifikasiSemuaBag() (JS) - di sini digabung jadi 1 request.
     */
    public function verifyAllBags(Request $request, SerahTerimaBatch $batch): JsonResponse
    {
        $this->authorizeRole($request, ['tally_gudang'], 'verify');

        $data = $request->validate([
            'status' => ['required', 'in:OK VERIFIED,TOLAK (REJECT)'],
        ]);

        for ($i = 1; $i <= $batch->jumlah_bag; $i++) {
            $batch->{"status_bag_{$i}"} = $data['status'];
        }

        $user = $request->user('tally');
        $batch->tally_gudang_user_id = $user->id;
        $batch->save();

        $this->catatLog(
            'verify',
            "{$user->employee_code} ({$user->name}) memverifikasi semua bag pada {$batch->kode_produksi} menjadi {$data['status']} | ".$this->ringkasBatch($batch),
            $user
        );

        return response()->json(['success' => true]);
    }

    /**
     * BARU - Approval oleh Admin Gudang / Supervisor Gudang (QC kedua,
     * sejajar dengan SPV Produksi, bukan berurutan). Generate QR sendiri.
     * Barcode final baru terbit kalau SPV Produksi JUGA sudah approve.
     */
    public function approveAdminGudang(Request $request, SerahTerimaBatch $batch): JsonResponse
    {
        $this->authorizeRole($request, ['admin_gudang', 'supervisor_gudang'], 'approve');

        $user = $request->user('tally');

        $summary = "Kode Prod: {$batch->kode_produksi}\nWH Cell: {$batch->kode_cell}\nApproved By Gudang: {$user->name}";
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data='.urlencode($summary);

        $batch->status_approval_admin_gudang = 'VERIFIED & APPROVED';
        $batch->admin_gudang_user_id = $user->id;
        $batch->qr_admin_gudang_url = $qrUrl;
        $batch->save();

        $this->catatLog(
            'approve',
            "{$user->employee_code} ({$user->name}) approve sisi Gudang untuk {$batch->kode_produksi} (Cell: {$batch->kode_cell}) | ".$this->ringkasBatch($batch),
            $user
        );

        $this->maybeFinalizeBarcode($batch);

        return response()->json(['success' => true]);
    }

    /**
     * REVISI dari approveDokumen() di code.gs - sekarang jadi approval
     * SPV Produksi (independen, sejajar Admin/Supervisor Gudang, bukan
     * approval tunggal). Barcode final baru terbit kalau sisi Gudang
     * JUGA sudah approve.
     */
    public function approveSpv(Request $request, SerahTerimaBatch $batch): JsonResponse
    {
        $this->authorizeRole($request, ['supervisor'], 'approve');

        $user = $request->user('tally');

        $summary = "Kode Prod: {$batch->kode_produksi}\nApproved By SPV Produksi: {$user->name}";
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data='.urlencode($summary);

        $batch->status_approval_spv = 'VERIFIED & APPROVED';
        $batch->supervisor_user_id = $user->id;
        $batch->qr_spv_url = $qrUrl;
        $batch->save();

        $this->catatLog(
            'approve',
            "{$user->employee_code} ({$user->name}) approve sisi SPV Produksi untuk {$batch->kode_produksi} | ".$this->ringkasBatch($batch),
            $user
        );

        $this->maybeFinalizeBarcode($batch);

        return response()->json(['success' => true]);
    }

    /**
     * BARU - kalau KEDUA approval (Admin/Supervisor Gudang & SPV Produksi)
     * sudah VERIFIED & APPROVED, generate barcode final gabungan.
     */
    private function maybeFinalizeBarcode(SerahTerimaBatch $batch): void
    {
        $adminGudangOk = $batch->status_approval_admin_gudang === 'VERIFIED & APPROVED';
        $spvOk = $batch->status_approval_spv === 'VERIFIED & APPROVED';

        if (! ($adminGudangOk && $spvOk) || $batch->barcode_url) {
            return; // salah satu belum approve, atau barcode final sudah pernah dibuat
        }

        $namaGudang = $batch->adminGudang->name ?? '-';
        $namaSpv = $batch->supervisor->name ?? '-';

        $summary = "Kode Prod: {$batch->kode_produksi}\nWH Cell: {$batch->kode_cell}\nApproved Gudang: {$namaGudang}\nApproved SPV Produksi: {$namaSpv}";
        $barcodeUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data='.urlencode($summary);

        $batch->status_approval = 'VERIFIED & APPROVED';
        $batch->barcode_url = $barcodeUrl;
        $batch->save();

        $this->catatLog(
            'approve',
            "Barcode final terbit untuk {$batch->kode_produksi} (Gudang: {$namaGudang}, SPV Produksi: {$namaSpv}) | ".$this->ringkasBatch($batch),
            null
        );
    }

    /**
     * Menggantikan hapusDataTrolly() di code.gs.
     */
    public function destroy(Request $request, SerahTerimaBatch $batch): JsonResponse
    {
        $this->authorizeRole($request, ['supervisor'], 'delete');

        $user = $request->user('tally');
        $kodeProduksi = $batch->kode_produksi;
        $noTrolly = $batch->no_trolly;

        if (BagLokasiEfektif::pernahDipindah($batch->id)) {
            $this->catatLog(
                'delete',
                "DITOLAK: {$user->employee_code} ({$user->name}) mencoba menghapus {$kodeProduksi} tapi bag-nya sudah pernah dipindah",
                $user
            );

            return response()->json([
                'message' => 'Data tidak bisa dihapus karena sebagian/seluruh bag batch ini sudah pernah dipindahkan di Warehouse Stock.',
            ], 422);
        }

        // Ringkasan harus dibuat SEBELUM delete, karena setelahnya isinya hilang.
        $ringkas = $this->ringkasBatch($batch);

        $batch->delete();

        $this->catatLog(
            'delete',
            "{$user->employee_code} ({$user->name}) menghapus data Kode Produksi: {$kodeProduksi} (Trolly {$noTrolly}, {$ringkas})",
            $user
        );

        return response()->json(['success' => true]);
    }

    /**
     * $logAction wajib salah satu dari 8 action baku (login, logout,
     * create, update, delete, approve, verify, sign) supaya konsisten
     * dengan badge warna di Panel IT. Kalau ditolak, tetap dicatat
     * dengan action yang sama seperti yang seharusnya terjadi, tapi
     * deskripsi diberi prefix "DITOLAK:" supaya tetap jelas dibedakan.
     */
    private function authorizeRole(Request $request, array $roles, string $logAction): void
    {
        $user = $request->user('tally');

        if (! $user->hasAnyRole($roles)) {
            $this->catatLog(
                $logAction,
                "DITOLAK: {$user->employee_code} ({$user->name}) mencoba aksi ini tapi role tidak diizinkan (butuh: ".implode(', ', $roles).')',
                $user
            );

            abort(403, 'Anda tidak memiliki akses untuk aksi ini.');
        }
    }

    /**
     * Kode karyawan yang boleh memakai Koreksi Kg pada batch yang bag-nya
     * sudah pernah dipindah (batch ini bergembok untuk Edit/Hapus).
     * Tambah kode lain di sini kalau nanti ada orang kedua.
     */
    private const KODE_KOREKSI_KG = ['SPV01'];

    /**
     * BARU - Koreksi KG per bag pada batch yang sudah pernah dipindah.
     *
     * - Hanya kode karyawan di KODE_KOREKSI_KG.
     * - Hanya kg yang berubah. Kode produksi, tanggal, cell, produk, status
     *   bag, dan approval TIDAK disentuh (approval tidak direset).
     * - Bag yang sudah keluar lewat Outbound ditolak.
     * - Kg juga diperbarui di SEMUA baris riwayat pindah bag itu
     *   (stock_transfer_bags.kg), karena stok kg per cell dihitung dari
     *   kg batch dikurangi/ditambah kg di riwayat pindah. Tanpa ini, stok
     *   kg per cell jadi selisih.
     */
    public function koreksiKg(Request $request, SerahTerimaBatch $batch): JsonResponse
    {
        $user = $request->user('tally');

        if (! in_array($user->employee_code, self::KODE_KOREKSI_KG, true)) {
            $this->catatLog(
                'update',
                "DITOLAK: {$user->employee_code} ({$user->name}) mencoba koreksi kg {$batch->kode_produksi} tapi tidak diizinkan",
                $user
            );

            abort(403, 'Anda tidak memiliki akses untuk aksi ini.');
        }

        $data = $request->validate([
            'bags'             => ['required', 'array', 'min:1', 'max:10'],
            'bags.*.nomor_bag' => ['required', 'integer', 'between:1,10', 'distinct'],
            'bags.*.kg'        => ['required', 'numeric', 'min:0', 'max:99999'],
        ]);

        $hasil = DB::transaction(function () use ($batch, $data) {
            $b = SerahTerimaBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();

            $input = collect($data['bags'])->keyBy(fn ($x) => (int) $x['nomor_bag']);

            foreach ($input->keys() as $nomor) {
                if ($nomor > (int) $b->jumlah_bag) {
                    abort(422, "Bag #{$nomor} tidak ada pada batch ini (jumlah bag {$b->jumlah_bag}).");
                }
            }

            $sudahKeluar = OutboundShipmentCellBag::where('batch_id', $b->id)
                ->whereNotNull('nomor_bag')
                ->whereIn('nomor_bag', $input->keys()->all())
                ->pluck('nomor_bag')
                ->unique()
                ->sort()
                ->values()
                ->all();

            if ($sudahKeluar) {
                $daftar = '#'.implode(', #', $sudahKeluar);
                abort(422, "Bag {$daftar} sudah keluar lewat Outbound, kg-nya tidak bisa dikoreksi.");
            }

            $ubah = [];

            foreach ($input as $nomor => $row) {
                $lama = (float) $b->{"kg_bag_{$nomor}"};
                $baru = round((float) $row['kg'], 2);

                if (abs($lama - $baru) < 0.0001) {
                    continue;
                }

                $b->{"kg_bag_{$nomor}"} = $baru;

                StockTransferBag::where('batch_id', $b->id)
                    ->where('nomor_bag', $nomor)
                    ->update(['kg' => $baru]);

                $ubah[] = "Bag #{$nomor} {$this->fmtKg($lama)} → {$this->fmtKg($baru)} kg";
            }

            if (! $ubah) {
                abort(422, 'Tidak ada perubahan kg.');
            }

            // Approval, status bag, kode produksi, tanggal, dan cell sengaja tidak diubah.
            $b->save();

            return ['kode' => $b->kode_produksi, 'ubah' => $ubah];
        });

        $this->catatLog(
            'update',
            "{$user->employee_code} ({$user->name}) koreksi kg {$hasil['kode']} (approval tidak diubah): ".implode('; ', $hasil['ubah']),
            $user
        );

        return response()->json([
            'success' => true,
            'message' => count($hasil['ubah']).' bag berhasil dikoreksi kg-nya.',
        ]);
    }

    /** 25.0 -> "25", 26.50 -> "26.5" */
    private function fmtKg($v): string
    {
        return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') ?: '0';
    }

    /** "20, 25, 26.5" sebanyak jumlah bag saja */
    private function daftarKg(array $kgs, int $jumlahBag): string
    {
        $list = [];
        for ($i = 0; $i < $jumlahBag; $i++) {
            $list[] = $this->fmtKg($kgs[$i] ?? 0);
        }

        return implode(', ', $list);
    }

    /** "Produk A001 - Tepung X, 10 bag (20, 25, 26.5), total 245.5 kg" */
    private function ringkasBatch(SerahTerimaBatch $b): string
    {
        $kode = $b->produk->code ?? '-';
        $nama = $b->produk->name ?? '-';

        $reject = [];
        for ($i = 1; $i <= (int) $b->jumlah_bag; $i++) {
            if ($b->{"status_bag_{$i}"} === 'TOLAK (REJECT)') {
                $reject[] = "#{$i}";
            }
        }

        return "Produk {$kode} - {$nama}, {$b->jumlah_bag} bag ("
            .$this->daftarKg($b->kg_bags_array, (int) $b->jumlah_bag)
            .'), total '.$this->fmtKg($this->totalKgMentah($b)).' kg'
            .($reject ? ', reject: '.implode(' ', $reject) : '');
    }

    /** Total semua bag (termasuk yang reject), beda dengan accessor total_kg di model. */
    private function totalKgMentah(SerahTerimaBatch $b): float
    {
        return array_sum(array_slice($b->kg_bags_array, 0, (int) $b->jumlah_bag));
    }

    /** Pembungkus log: potong di 500 karakter supaya tidak error insert. */
    private function catatLog(string $action, string $deskripsi, $user): void
    {
        ActivityLogger::log('serah_terima', $action, Str::limit($deskripsi, 500, '...'), $user);
    }

    private function validateBatchInput(Request $request, bool $forUpdate = false): array
    {
        $rules = [
            'tanggal_produksi'  => ['required', 'date'],
            'kode_item'         => ['required', 'string'],
            'no_trolly'         => ['required', 'string'],
            'jumlah_bag'        => ['required', 'integer', 'min:1', 'max:10'],
            'kg_bags'           => ['required', 'array'],
            'kg_bags.*'         => ['nullable', 'numeric'],
        ];

        // reservation_id cuma wajib saat create, bukan saat update
        // (koreksi tetap terikat ke reservasi/Cell yang sudah ada).
        if (! $forUpdate) {
            $rules['reservation_id'] = ['required', 'integer', 'exists:cell_reservations,id'];
        }

        return $request->validate($rules);
    }

    private function isDuplicateTrolly(string $tanggalProduksi, string $noTrolly, ?int $exceptId = null): bool
    {
        $prefix = SerahTerimaBatch::getKodeDatePrefix($tanggalProduksi);

        return SerahTerimaBatch::where('kode_produksi', 'like', $prefix.'%')
            ->whereRaw('UPPER(no_trolly) = ?', [strtoupper(trim($noTrolly))])
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->exists();
    }

    private function applyBagSlots(SerahTerimaBatch $batch, int $jumlahBag, array $kgBags): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $kg = $kgBags[$i - 1] ?? 0;
            $batch->{"kg_bag_{$i}"} = $kg;
            $batch->{"status_bag_{$i}"} = $i <= $jumlahBag ? 'PENDING' : '-';
        }
    }

    /**
     * True kalau Tally Gudang sudah mulai memproses batch ini:
     * ada minimal 1 bag yang statusnya bukan PENDING/-.
     *
     * CATATAN: sejak revisi reservasi Cell, kode_cell SELALU terisi sejak
     * batch dibuat (dari reservasi TWH), jadi tidak bisa lagi dipakai
     * sebagai penanda "sudah diproses gudang" seperti sebelumnya - cukup
     * andalkan status verifikasi bag saja.
     */
    private function isLockedByGudang(SerahTerimaBatch $batch): bool
    {
        for ($i = 1; $i <= $batch->jumlah_bag; $i++) {
            $status = $batch->{"status_bag_{$i}"};
            if ($status && ! in_array($status, ['PENDING', '-'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Format satu KOLOM tabel Serah Terima (satu batch x status x tanggal
     * efektif x cell efektif). $kolom berasal dari BagLokasiEfektif::kolom().
     *
     * kgBags/statusBags tetap 10 slot milik batch (index = nomor bag - 1),
     * supaya verifikasi per bag (bagIndex 0-based) tetap mengenai bag yang
     * benar. Slot yang ada di kolom ini ditunjukkan oleh bagSlots (1-based).
     */
    private function formatBatch(SerahTerimaBatch $b, array $kolom): array
    {
        $slots = $kolom['bag_slots'];

        $totalKg = 0.0;
        foreach ($slots as $n) {
            if ($b->{"status_bag_{$n}"} !== 'TOLAK (REJECT)') {
                $totalKg += (float) $b->{"kg_bag_{$n}"};
            }
        }

        $waktu = $kolom['waktu'];

        return [
            'colIndex'          => $b->id,
            'kolomKey'          => $b->id.'|'.($kolom['di_simpanan'] ? 'S' : 'R').'|'.$kolom['tanggal'].'|'.$kolom['kode_cell'],
            'id'                => $b->kode_produksi,
            'timestamp'         => ($waktu ?: $b->created_at)->format('d/m/Y H:i:s'),
            'tanggalEfektif'    => $kolom['tanggal'],
            'noTrolly'          => $b->no_trolly,
            'namaItem'          => $b->produk->name ?? '-',
            'kodeItem'          => $b->produk->code ?? '',
            'jumlahBag'         => count($slots),
            'bagSlots'          => array_values($slots),
            'kgBags'            => $b->kg_bags_array,
            'statusBags'        => $b->status_bags_array,
            'totalKg'           => $totalKg,
            'kodeCell'          => $kolom['kode_cell'],
            'diSimpanan'        => $kolom['di_simpanan'],
            'kembaliDariSimpanan' => $kolom['kembali_dari_simpanan'],
            'asalSimpanan'      => $kolom['asal_simpanan'],
            'pernahDipindah'    => $kolom['pernah_dipindah'],
            'maxBagAllowed'     => $b->cellReservation->max_bag_allowed ?? null,
            'statusApprove'     => $b->status_approval,
            'statusApproveAdminGudang' => $b->status_approval_admin_gudang,
            'statusApproveSpv'  => $b->status_approval_spv,
            'qrProdUrl'         => $b->qr_prod_url,
            'qrAdminGudangUrl'  => $b->qr_admin_gudang_url,
            'qrSpvUrl'          => $b->qr_spv_url,
            'barcodeUrl'        => $b->barcode_url,
            'namaTallyProd'     => $b->tallyProduksi->name ?? '',
            'namaTallyWh'       => $b->tallyGudang->name ?? '',
            'namaAdminGudang'   => $b->adminGudang->name ?? '',
            'namaSpv'           => $b->supervisor->name ?? '',
            'isLockedByGudang'  => $this->isLockedByGudang($b),
        ];
    }
}