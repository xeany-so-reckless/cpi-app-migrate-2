<?php

namespace App\Http\Controllers\Warehouse\Outbound;

use App\Http\Controllers\Controller;
use App\Models\Cell;
use App\Models\CellStockAdjustment;
use App\Models\OutboundShipment;
use App\Models\OutboundShipmentCell;
use App\Models\OutboundShipmentCellBag;
use App\Models\OutboundShipmentTir;
use App\Models\OutboundShipmentTirItem;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OutboundController extends Controller
{
    public function index(): View
    {
        return view('warehouse.outbound.workspace');
    }

    /**
     * BARU - Halaman Riwayat Outbound. Bisa diakses Checker maupun
     * Admin/Supervisor Gudang (lihat middleware role di routes). Daftar
     * checker dikirim ke view untuk isi dropdown filter.
     */
    public function history(): View
    {
        $checkers = User::whereHas('roles', fn ($q) => $q->where('name', 'checker'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('warehouse.outbound.history', compact('checkers'));
    }

    /**
     * BARU - List ringkasan DO untuk tabel Riwayat, dengan filter
     * opsional: tanggal, checker_user_id, dan pencarian No DO.
     */
    public function historyData(Request $request): JsonResponse
    {
        $query = OutboundShipment::with('checker')->withCount('cells');

        if ($tanggal = $request->query('tanggal')) {
            $query->whereDate('tanggal', $tanggal);
        }

        if ($checkerId = $request->query('checker_user_id')) {
            $query->where('checker_user_id', $checkerId);
        }

        if ($search = $request->query('search')) {
            $query->where('no_do', 'like', '%'.strtoupper(trim($search)).'%');
        }

        // BARU - filter Kode Produk (kode master di tabel products), cocok
        // persis. Dicari lewat 2 jalur: bag batch (batch.produk) dan bag
        // Stock Adjustment (kolom produk_id di bag).
        $kodeProduk = trim((string) $request->query('kode_produk'));
        if ($kodeProduk !== '') {
            $query->whereHas('cells.bags', function ($q) use ($kodeProduk) {
                $q->whereHas('batch.produk', fn ($p) => $p->where('code', $kodeProduk))
                  ->orWhereHas('produk', fn ($p) => $p->where('code', $kodeProduk));
            });
        }

        $shipments = $query->orderByDesc('tanggal')->orderByDesc('id')->get();

        $result = $shipments->map(fn (OutboundShipment $s) => [
            'id'            => $s->id,
            'tanggal'       => $s->tanggal->format('Y-m-d'),
            'noDo'          => $s->no_do,
            'namaCustomer'  => $s->nama_customer,
            'jamMuat'       => $s->jam_muat,
            'noPol'         => $s->no_pol,
            'namaDriver'    => $s->nama_driver,
            'checkerNama'   => $s->checker->name ?? '-',
            'jumlahCell'    => $s->cells_count,
            'totalBag'      => $s->totalBag(),
            'totalKg'       => round($s->totalKg(), 2),
        ]);

        return response()->json($result);
    }

    /**
     * BARU - Detail 1 DO (dipanggil saat baris di-expand, dan juga jadi
     * sumber data untuk generate PDF di sisi client). Isinya breakdown
     * per Cell + bag yang keluar + daftar Tir.
     *
     * REVISI (PDF Tally Loading):
     * - Eager-load diperluas ke cells.bags.batch.produk supaya tiap bag
     *   membawa 'namaProduk' (dipakai FE untuk memecah blok per produk
     *   di form Tally Loading).
     * - Tambah 'checkerKode' (employee_code checker) untuk teks QR
     *   tanda tangan Warehouse.
     * - Cell & bag diurutkan by id supaya urutan di PDF = urutan saat muat.
     *
     * REVISI (Nama produk bag generik): bag Stock Adjustment tidak punya
     * batch, jadi namaProduk dicari bertingkat:
     *   1. produk dari batch bag itu sendiri;
     *   2. produk yang tersimpan di bag (produk_id, diisi sejak revisi ini);
     *   3. (data lama) produk dari bag batch lain di Cell yang sama -
     *      satu Cell hanya berisi satu produk;
     *   4. null -> FE menaruhnya di blok "Stock Adjustment".
     */
    public function historyDetail(OutboundShipment $shipment): JsonResponse
    {
        $shipment->load([
            'checker',
            'cells'      => fn ($q) => $q->orderBy('id'),
            'cells.cell',
            'cells.bags' => fn ($q) => $q->orderBy('id'),
            'cells.bags.batch.produk',
            'cells.bags.produk',
            'tirs.items.produk',
        ]);

        return response()->json([
            'id'           => $shipment->id,
            'tanggal'      => $shipment->tanggal->format('Y-m-d'),
            'noDo'         => $shipment->no_do,
            'namaCustomer' => $shipment->nama_customer,
            'jamMuat'      => $shipment->jam_muat,
            'noPol'        => $shipment->no_pol,
            'namaDriver'   => $shipment->nama_driver,
            'checkerNama'  => $shipment->checker->name ?? '-',
            'checkerKode'  => $shipment->checker->employee_code ?? '-',
            'cells'        => $shipment->cells->map(function (OutboundShipmentCell $sc) {
                // Cadangan untuk data lama: produk dari bag batch mana pun
                // di Cell ini (satu Cell = satu produk).
                $namaCadangan = $sc->bags
                    ->map(fn (OutboundShipmentCellBag $b) => $b->batch->produk->name ?? null)
                    ->filter()
                    ->first();

                return [
                    'kodeCell' => $sc->cell->kode_cell ?? '-',
                    'totalBag' => $sc->total_bag,
                    'totalKg'  => (float) $sc->total_kg,
                    'bags'     => $sc->bags->map(fn (OutboundShipmentCellBag $bag) => [
                        'nomorBag'     => $bag->nomor_bag,
                        'kodeProduksi' => $bag->kode_produksi,
                        'kg'           => (float) $bag->kg,
                        'keterangan'   => $bag->keterangan,
                        'warna'        => $bag->warna, // hanya terisi untuk bag Stock Adjustment
                        'namaProduk'   => $bag->batch->produk->name
                            ?? $bag->produk->name
                            ?? $namaCadangan,
                        // BARU - kode master produk, dipakai FE untuk highlight
                        // bag yang cocok dengan filter Kode Produk.
                        'kodeProduk'   => $bag->batch->produk->code
                            ?? $bag->produk->code
                            ?? null,
                    ]),
                ];
            }),
            'tirs' => $shipment->tirs->map(fn (OutboundShipmentTir $tir) => [
                'tirKe'     => $tir->tir_ke,
                'jumlahBag' => $tir->jumlah_bag,
                'items'     => $tir->items->map(fn (OutboundShipmentTirItem $item) => [
                    'produkId'   => $item->produk_id,
                    'namaProduk' => $item->produk->name ?? 'Stock Adjustment',
                    'jumlahBag'  => $item->jumlah_bag,
                ]),
            ]),
        ]);
    }

    /**
     * Daftar Cell untuk dropdown "Kode Cell" di form Outbound. Cuma
     * menampilkan Cell yang benar-benar ada stock-nya (stockBag() > 0) -
     * Cell kosong tidak ada gunanya dipilih untuk dikeluarkan barangnya.
     *
     * REVISI STEP 8: tambah info nama produk yang sedang mengunci Cell
     * (currentProduct) ke response - murni tambahan informasi untuk UX
     * Checker, tidak mengubah logic filter stockBag() > 0 yang sudah ada.
     */
    public function listCellsWithStock(): JsonResponse
    {
        $cells = Cell::with('currentProduct:id,code,name')
            ->where('is_active', true)
            ->where('is_simpanan', false) // cell simpanan tidak untuk di-Outbound
            ->orderBy('kode_cell')
            ->get()
            ->filter(fn (Cell $cell) => $cell->stockBag() > 0)
            ->map(fn (Cell $cell) => [
                'id'          => $cell->id,
                'kodeCell'    => $cell->kode_cell,
                'coldStorage' => $cell->cold_storage,
                'lantai'      => $cell->lantai,
                'stockBag'    => $cell->stockBag(),
                'stockKg'     => round($cell->stockKg(), 2),
                'produkId'    => $cell->current_product_id,
                'produkNama'  => $cell->currentProduct->name ?? null,
            ])
            ->values();

        return response()->json($cells);
    }

    /**
     * Isi 1 Cell (dipanggil saat Checker klik salah satu Kode Cell di
     * dropdown) - daftar bag yang bisa dicentang, dari Cell::availableBags().
     */
    public function getCellContents(Cell $cell): JsonResponse
    {
        return response()->json([
            'cell' => [
                'id'       => $cell->id,
                'kodeCell' => $cell->kode_cell,
                'stockBag' => $cell->stockBag(),
                'stockKg'  => round($cell->stockKg(), 2),
            ],
            'bags' => $cell->availableBags(),
        ]);
    }

    /**
     * Simpan 1 DO. Payload:
     * {
     *   tanggal, no_do, nama_customer, jam_muat, no_pol, nama_driver,
     *   cells: [
     *     {
     *       cell_id: 1,
     *       bags: [
     *         { type: 'batch', batch_id: 5, nomor_bag: 3 },
     *         // Stock Adjustment: 1 elemen = 1 bag, kg diinput manual.
     *         // warna null = bag tanpa data warna.
     *         { type: 'generic', warna: 'merah', kg: 26.5 },
     *         { type: 'generic', warna: null, kg: 25 }
     *       ]
     *     },
     *     ...
     *   ],
     *   tirs: [12, 13, 15, ...]   // OPSIONAL - hanya diisi kalau truk besar
     *                             // (misal tronton, maks 20 tir). Tiap
     *                             // angka = jumlah bag untuk 1 tir. Urutan
     *                             // array menentukan tir_ke/label "Tir 1",
     *                             // "Tir 2", dst - BUKAN nomor segel manual.
     *                             // Baris kosong tidak perlu dikirim sama
     *                             // sekali dari frontend.
     * }
     *
     * PENTING: untuk bag BATCH, kg & kode_produksi TIDAK dipercaya dari
     * input client - di-lookup ulang dari data server supaya konsisten
     * dengan availableBags(). Hanya bag Stock Adjustment yang kg-nya
     * diambil dari input Checker (wajib > 0, maks 1 angka desimal).
     * Jumlah bag per warna tetap divalidasi terhadap sisa di server.
     *
     * Kalau ada bag yang sudah tidak tersedia, SELURUH DO ditolak.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal'                    => ['required', 'date'],
            'no_do'                      => ['required', 'string', 'max:100'],
            'nama_customer'              => ['required', 'string', 'max:150'],
            'jam_muat'                   => ['required'],
            'no_pol'                     => ['required', 'string', 'max:20'],
            'nama_driver'                => ['required', 'string', 'max:100'],
            'cells'                      => ['required', 'array', 'min:1'],
            'cells.*.cell_id'            => ['required', 'integer', 'distinct', 'exists:cells,id'],
            'cells.*.bags'               => ['required', 'array', 'min:1'],
            'cells.*.bags.*.type'        => ['required', 'in:batch,generic'],
            'cells.*.bags.*.batch_id'    => ['required_if:cells.*.bags.*.type,batch', 'nullable', 'integer'],
            'cells.*.bags.*.nomor_bag'   => ['required_if:cells.*.bags.*.type,batch', 'nullable', 'integer', 'between:1,10'],
            'cells.*.bags.*.warna'       => ['nullable', 'in:merah,biru,hijau,kuning'],
            // Tanpa batas wajar per bag; max hanya mengikuti kapasitas kolom decimal(10,2).
            'cells.*.bags.*.kg'          => ['required_if:cells.*.bags.*.type,generic', 'nullable', 'numeric', 'gt:0', 'max:99999999.99', 'regex:/^\d+(\.\d)?$/'],
            // BARU - Tir, opsional sepenuhnya (khusus truk besar). Cuma
            // jumlah_bag yang diisi user - tir_ke/label "Tir 1", "Tir 2"
            // otomatis dari urutan array, bukan nomor segel manual.
            'tirs'                       => ['nullable', 'array', 'max:22'],
            'tirs.*.items'               => ['required', 'array', 'min:1'],
            'tirs.*.items.*.produk_id'   => ['nullable', 'integer', 'exists:products,id'],
            'tirs.*.items.*.jumlah_bag'  => ['required', 'integer', 'min:1'],
        ], [
            'cells.*.cell_id.distinct'         => 'Cell yang sama tidak boleh dimasukkan dua kali dalam 1 DO.',
            'cells.*.bags.*.kg.required_if'    => 'Kg setiap bag Stock Adjustment wajib diisi.',
            'cells.*.bags.*.kg.numeric'        => 'Kg bag Stock Adjustment harus berupa angka.',
            'cells.*.bags.*.kg.gt'             => 'Kg bag Stock Adjustment harus lebih dari 0.',
            'cells.*.bags.*.kg.max'            => 'Kg bag Stock Adjustment terlalu besar.',
            'cells.*.bags.*.kg.regex'          => 'Kg bag Stock Adjustment maksimal 1 angka di belakang koma.',
        ]);

        // REVISI 2 - produk di Data Tir harus termasuk produk dari Cell yang
        // dimuat. Dicek SEBELUM transaksi karena processCellOutbound() bisa
        // melepas current_product_id kalau cell habis.
        $cellProdukIds = Cell::whereIn('id', collect($data['cells'])->pluck('cell_id'))
            ->pluck('current_product_id');
        $produkIdSah = $cellProdukIds->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $bolehTanpaProduk = $cellProdukIds->contains(fn ($id) => $id === null);

        foreach (($data['tirs'] ?? []) as $tirInput) {
            foreach ($tirInput['items'] as $item) {
                $pid = $item['produk_id'] ?? null;
                $sah = $pid === null ? $bolehTanpaProduk : in_array((int) $pid, $produkIdSah, true);

                if (! $sah) {
                    abort(422, 'Produk pada Data Tir tidak sesuai dengan Cell yang dimuat.');
                }
            }
        }

        $shipment = DB::transaction(function () use ($data, $request) {
            // Kunci semua Cell di DO ini supaya 2 Checker (atau pemindahan
            // stock) tidak memakai stock yang sama bersamaan. HARUS jadi
            // query pertama di transaksi supaya pembacaan sisa stock
            // sesudahnya memakai data terbaru. Urut by id (sama seperti
            // StockController::transfer()) supaya tidak deadlock.
            $cells = Cell::whereIn('id', collect($data['cells'])->pluck('cell_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $shipment = OutboundShipment::create([
                'tanggal'         => $data['tanggal'],
                'no_do'           => strtoupper(trim($data['no_do'])),
                'nama_customer'   => $data['nama_customer'],
                'jam_muat'        => $data['jam_muat'],
                'no_pol'          => strtoupper(trim($data['no_pol'])),
                'nama_driver'     => $data['nama_driver'],
                'checker_user_id' => $request->user('tally')->id,
                'status'          => 'SELESAI',
            ]);

            foreach ($data['cells'] as $cellInput) {
                $this->processCellOutbound($shipment, $cells->get((int) $cellInput['cell_id']), $cellInput);
            }

            // BARU - simpan Tir kalau ada. tir_ke mengikuti urutan array
            // (1-based) = label "Tir 1", "Tir 2", dst - tidak wajib ada
            // isinya sama sekali.
            foreach (($data['tirs'] ?? []) as $index => $tirInput) {
                // Gabungkan kalau ada produk yang sama muncul 2x di 1 tir
                $items = collect($tirInput['items'])
                    ->groupBy(fn ($i) => $i['produk_id'] ?? 'null')
                    ->map(fn ($g) => [
                        'produk_id'  => $g->first()['produk_id'] ?? null,
                        'jumlah_bag' => $g->sum('jumlah_bag'),
                    ]);

                $tir = OutboundShipmentTir::create([
                    'outbound_shipment_id' => $shipment->id,
                    'tir_ke'               => $index + 1,
                    'jumlah_bag'           => $items->sum('jumlah_bag'), // total semua item di tir ini
                ]);

                foreach ($items as $item) {
                    OutboundShipmentTirItem::create([
                        'outbound_shipment_tir_id' => $tir->id,
                        'produk_id'                => $item['produk_id'],
                        'jumlah_bag'               => $item['jumlah_bag'],
                    ]);
                }
            }

            return $shipment;
        });

        ActivityLogger::log(
            'warehouse_outbound',
            'create',
            "{$request->user('tally')->employee_code} ({$request->user('tally')->name}) input Outbound No DO {$shipment->no_do}",
            $request->user('tally')
        );

        return response()->json([
            'status'  => 'success',
            'message' => "Outbound No DO {$shipment->no_do} berhasil disimpan!",
        ]);
    }

    /**
     * Proses 1 Cell dalam 1 DO: validasi ulang bag yang dipilih masih
     * benar-benar tersedia (anti race-condition/manipulasi), lalu buat
     * 1 baris cell_stock_adjustment (sumber='outbound') + detail bag-nya.
     *
     * $cell harus sudah di-lockForUpdate() oleh pemanggil.
     *
     * REVISI (Ambil sebagian): bag Stock Adjustment disimpan 1 baris per
     * bag dengan warna & kg manual, dan warnanya ikut mengurangi saldo
     * warna. Kalau stock Stock Adjustment habis, selisih kg dinolkan lewat
     * catatan terpisah (sumber='koreksi_kg').
     *
     * REVISI STEP 8: di ujung method ini, setelah adjustment tercatat,
     * dipanggil $cell->releaseJikaKosong() - supaya begitu barang yang
     * keluar membuat stock fisik Cell ini jadi 0, kunci current_product_id
     * otomatis dilepas dan Cell ini kembali terbuka untuk produk apapun.
     *
     * REVISI (Nama produk bag generik): produk Cell (current_product_id)
     * dibaca DI AWAL, sebelum releaseJikaKosong() sempat melepas kunci,
     * lalu disimpan di baris bag generik (kolom produk_id).
     */
    private function processCellOutbound(OutboundShipment $shipment, Cell $cell, array $cellInput): void
    {
        // Produk yang mengunci Cell ini SAAT INI - harus dibaca sebelum
        // releaseJikaKosong() di akhir method (yang bisa mengosongkannya).
        $produkIdCell = $cell->current_product_id;

        // Cell simpanan tidak boleh di-Outbound (pengaman server, selain
        // sudah disembunyikan dari dropdown).
        if ($cell->isSimpanan()) {
            abort(422, "Cell {$cell->kode_cell} adalah cell simpanan dan tidak bisa di-Outbound.");
        }

        $inputs = collect($cellInput['bags']);
        $batchInputs = $inputs->where('type', 'batch');
        $genericInputs = $inputs->where('type', 'generic')->values();

        // Ambil ulang daftar bag yang MASIH tersedia sekarang (bukan
        // dari input client) - supaya kalau ada bag yang sudah kepakai
        // shipment lain sejak halaman dibuka, sistem tidak salah kurang.
        $availableBatchBags = collect($cell->availableBags())
            ->filter(fn ($b) => $b['type'] === 'batch')
            ->keyBy(fn ($b) => $b['batch_id'].'-'.$b['nomor_bag']);

        $totalBag = 0;
        $totalKg = 0.0;
        $warnaBag = ['merah' => 0, 'biru' => 0, 'hijau' => 0, 'kuning' => 0];
        $warnaKg = ['merah' => 0.0, 'biru' => 0.0, 'hijau' => 0.0, 'kuning' => 0.0];
        $bagRowsToInsert = [];
        $sudahDipilih = [];

        foreach ($batchInputs as $bagInput) {
            $key = ((int) $bagInput['batch_id']).'-'.((int) $bagInput['nomor_bag']);
            $bag = $availableBatchBags->get($key);

            // Bag sudah tidak tersedia (mungkin baru keluar lewat DO lain
            // atau dipindah), atau terkirim dua kali - tolak seluruh DO.
            if (! $bag || isset($sudahDipilih[$key])) {
                abort(422, "Ada bag di Cell {$cell->kode_cell} yang sudah tidak tersedia. DO belum disimpan. Hapus Cell ini dari DO, lalu tambahkan lagi.");
            }

            $sudahDipilih[$key] = true;
            $totalBag++;
            $totalKg += $bag['kg'];

            if ($bag['tanggal_produksi']) {
                $warna = $this->warnaDariTanggal($bag['tanggal_produksi']);
                $warnaBag[$warna]++;
                $warnaKg[$warna] += $bag['kg'];
            }

            $bagRowsToInsert[] = [
                'batch_id'      => $bag['batch_id'],
                'nomor_bag'     => $bag['nomor_bag'],
                'kg'            => $bag['kg'],
                'kode_produksi' => $bag['kode_produksi'],
                'produk_id'     => null, // bag batch: produk sudah ada di batch
                'keterangan'    => null,
                'warna'         => null,
            ];
        }

        // Jumlah bag Stock Adjustment yang diambil per warna.
        $diambilPerWarna = ['merah' => 0, 'biru' => 0, 'hijau' => 0, 'kuning' => 0];

        if ($genericInputs->isNotEmpty()) {
            $this->pastikanStockGenericCukup($cell, $cell->saldoGeneric(), $genericInputs->all());

            foreach ($genericInputs as $bagInput) {
                $warna = $bagInput['warna'] ?? null;
                $kg = round((float) $bagInput['kg'], 1);

                $totalBag++;
                $totalKg += $kg;

                if ($warna !== null) {
                    $diambilPerWarna[$warna]++;
                    $warnaBag[$warna]++;
                    $warnaKg[$warna] += $kg;
                }

                $bagRowsToInsert[] = [
                    'batch_id'      => null,
                    'nomor_bag'     => null,
                    'kg'            => $kg,
                    'kode_produksi' => null,
                    'produk_id'     => $produkIdCell, // supaya nama produk tetap ada di Riwayat/PDF
                    'keterangan'    => 'Stock Adjustment',
                    'warna'         => $warna,
                ];
            }
        }

        $totalKg = round($totalKg, 2);

        $jumlahSistemSebelumBag = $cell->stockBag();
        $jumlahSistemSebelumKg = $cell->stockKg();

        $adjustment = CellStockAdjustment::create([
            'cell_id'               => $cell->id,
            'jumlah_sistem_sebelum' => $jumlahSistemSebelumBag,
            'jumlah_aktual'         => $jumlahSistemSebelumBag - $totalBag,
            'selisih'               => -$totalBag,
            'kg_sistem_sebelum'     => $jumlahSistemSebelumKg,
            'kg_aktual'             => round($jumlahSistemSebelumKg - $totalKg, 2),
            'selisih_kg'            => -$totalKg,
            'bag_merah'             => -$warnaBag['merah'],
            'bag_biru'              => -$warnaBag['biru'],
            'bag_hijau'             => -$warnaBag['hijau'],
            'bag_kuning'            => -$warnaBag['kuning'],
            'kg_merah'              => -round($warnaKg['merah'], 2),
            'kg_biru'               => -round($warnaKg['biru'], 2),
            'kg_hijau'              => -round($warnaKg['hijau'], 2),
            'kg_kuning'             => -round($warnaKg['kuning'], 2),
            'sumber'                => 'outbound',
            'nama_file'             => null,
            'user_id'               => $shipment->checker_user_id,
        ]);

        $shipmentCell = OutboundShipmentCell::create([
            'outbound_shipment_id'     => $shipment->id,
            'cell_id'                  => $cell->id,
            'total_bag'                => $totalBag,
            'total_kg'                 => $totalKg,
            'cell_stock_adjustment_id' => $adjustment->id,
        ]);

        foreach ($bagRowsToInsert as $row) {
            OutboundShipmentCellBag::create(array_merge($row, [
                'outbound_shipment_cell_id' => $shipmentCell->id,
            ]));
        }

        // Dipanggil SETELAH baris bag tersimpan, supaya saldo sudah terbaru.
        if ($genericInputs->isNotEmpty()) {
            $this->catatKoreksiKg($shipment, $cell, $diambilPerWarna);
        }

        // STEP 8 - stock Cell ini baru saja berkurang (bisa jadi sampai
        // 0 kalau ini pengeluaran terakhir). Cek & lepas kunci produk
        // kalau memang sudah kosong sekarang.
        $cell->releaseJikaKosong();
    }

    /**
     * Tolak kalau bag Stock Adjustment yang diminta melebihi sisa total,
     * sisa per warna, atau sisa tanpa warna.
     *
     * $saldo = hasil Cell::saldoGeneric().
     */
    private function pastikanStockGenericCukup(Cell $cell, array $saldo, array $genericInputs): void
    {
        $diminta = count($genericInputs);

        if ($diminta > $saldo['bag']) {
            abort(422, "Stock Adjustment di Cell {$cell->kode_cell} tidak cukup. Sisa {$saldo['bag']} bag, diminta {$diminta} bag. Hapus Cell ini dari DO, lalu tambahkan lagi.");
        }

        $perWarna = collect($genericInputs)->countBy(fn ($b) => $b['warna'] ?? 'tanpa_warna');

        foreach ($perWarna as $warna => $jumlah) {
            $sisa = $warna === 'tanpa_warna'
                ? $saldo['tanpa_warna_bag']
                : $saldo['warna'][$warna]['bag'];

            if ($jumlah > $sisa) {
                $label = $warna === 'tanpa_warna' ? 'Tanpa Warna' : ucfirst($warna);
                abort(422, "Stock Adjustment {$label} di Cell {$cell->kode_cell} tidak cukup. Sisa {$sisa} bag, diminta {$jumlah} bag. Hapus Cell ini dari DO, lalu tambahkan lagi.");
            }
        }
    }

    /**
     * Nolkan selisih kg (sisa atau minus) antara catatan Excel dan
     * timbangan keluar, lewat 1 catatan terpisah supaya bisa diaudit:
     * - warna yang baru saja habis -> kg warna itu dinolkan;
     * - seluruh bag Stock Adjustment habis -> kg total & semua warna
     *   dinolkan.
     * Jumlah bag tidak diubah. Kg bag batch tidak tersentuh.
     */
    private function catatKoreksiKg(OutboundShipment $shipment, Cell $cell, array $diambilPerWarna): void
    {
        $saldo = $cell->saldoGeneric();
        $semuaHabis = $saldo['bag'] === 0;

        $koreksiWarna = [];

        foreach ($saldo['warna'] as $warna => $nilai) {
            $baruHabis = ($diambilPerWarna[$warna] ?? 0) > 0 && $nilai['bag'] === 0;

            $koreksiWarna[$warna] = ($semuaHabis || $baruHabis) && abs($nilai['kg']) >= 0.005
                ? -$nilai['kg']
                : 0;
        }

        $koreksiTotal = $semuaHabis && abs($saldo['kg']) >= 0.005 ? -$saldo['kg'] : 0;

        if ($koreksiTotal == 0 && count(array_filter($koreksiWarna)) === 0) {
            return;
        }

        $stockBag = $cell->stockBag();
        $stockKg = $cell->stockKg();

        CellStockAdjustment::create([
            'cell_id'               => $cell->id,
            'jumlah_sistem_sebelum' => $stockBag,
            'jumlah_aktual'         => $stockBag,
            'selisih'               => 0,
            'kg_sistem_sebelum'     => $stockKg,
            'kg_aktual'             => round($stockKg + $koreksiTotal, 2),
            'selisih_kg'            => $koreksiTotal,
            'bag_merah'             => 0,
            'bag_biru'              => 0,
            'bag_hijau'             => 0,
            'bag_kuning'            => 0,
            'kg_merah'              => $koreksiWarna['merah'],
            'kg_biru'               => $koreksiWarna['biru'],
            'kg_hijau'              => $koreksiWarna['hijau'],
            'kg_kuning'             => $koreksiWarna['kuning'],
            'sumber'                => 'koreksi_kg',
            'nama_file'             => null,
            'user_id'               => $shipment->checker_user_id,
        ]);
    }

    /**
     * Merah = Jan-Mar, Biru = Apr-Jun, Hijau = Jul-Sep, Kuning = Okt-Des.
     * Sama seperti definisi di migration cell_stock_adjustments.
     */
    private function warnaDariTanggal(string $tanggalProduksi): string
    {
        $bulan = (int) date('n', strtotime($tanggalProduksi));

        return match (true) {
            $bulan <= 3 => 'merah',
            $bulan <= 6 => 'biru',
            $bulan <= 9 => 'hijau',
            default     => 'kuning',
        };
    }
}