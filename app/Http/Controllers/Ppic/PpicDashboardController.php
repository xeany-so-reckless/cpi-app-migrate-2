<?php

namespace App\Http\Controllers\Ppic;

use App\Http\Controllers\Controller;
use App\Models\PpicPlan;
use App\Models\ProduksiFresh;
use App\Models\PurchaseOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PpicDashboardController extends Controller
{
    public function index(): View
    {
        return view('ppic.dashboard');
    }

    /**
     * Data ringkasan & tren buat grafik Dashboard PPIC.
     * Default bulan berjalan kalau tidak dikasih parameter ?bulan=yyyy-MM.
     *
     * DIUBAH: "Total PO" dan grafik "PO per Jenis" sekarang dihitung per
     * NOMOR PO UNIK, bukan per baris. PO ganda FEH2/FEHM (1 nomor, 2
     * tanggal) dihitung 1 PO, karena secara bisnis itu satu PO.
     * Chart Plan vs Aktual tetap per bulan seperti semula.
     */
    public function data(Request $request): JsonResponse
    {
        $bulan = $request->query('bulan', now()->format('Y-m'));

        $plans = PpicPlan::whereRaw("DATE_FORMAT(tanggal, '%Y-%m') = ?", [$bulan])
            ->orderBy('tanggal')
            ->get();

        $trend = $plans->map(fn (PpicPlan $p) => [
            'tanggal'          => $p->tanggal->format('d/m'),
            'planEkor'         => $p->plan_ekor,
            'aktualEkor'       => $p->aktual_ekor,
            'persenSelisihEkor'=> $p->persen_selisih_ekor,
            'planKg'           => (float) $p->plan_kg,
            'aktualKg'         => (float) $p->aktual_kg,
            'persenSelisihKg'  => $p->persen_selisih_kg,
        ]);

        $summary = [
            'totalPlanEkor'   => $plans->sum('plan_ekor'),
            'totalAktualEkor' => $plans->sum('aktual_ekor'),
            'totalPlanKg'     => round($plans->sum('plan_kg'), 2),
            'totalAktualKg'   => round($plans->sum('aktual_kg'), 2),
            'jumlahHariTercatat' => $plans->count(),
        ];

        $poBulanIni = PurchaseOrder::whereRaw("DATE_FORMAT(tanggal, '%Y-%m') = ?", [$bulan])->get();

        // Per nomor PO unik (PO ganda dihitung 1).
        $poUnik = $poBulanIni->unique('nomor_po');
        $poByJenis = $poUnik->groupBy('jenis_po')->map->count();

        return response()->json([
            'bulan'         => $bulan,
            'trend'         => $trend,
            'summary'       => $summary,
            'totalPo'       => $poUnik->count(),
            'poByJenis'     => $poByJenis,
            'produksiFresh' => $this->produksiFreshRekap($poBulanIni),
        ]);
    }

    /**
     * BARU - Pemetaan KODE PRODUK ke JENIS PO (FEH0/FEH1/FEH2/FEHM).
     * Murni mapping statis di kode (TIDAK ada tabel/kolom baru di DB),
     * sesuai daftar yang dikonfirmasi manual:
     *
     *   1  - 36 -> FEH1
     *   47 - 53 -> FEH2
     *   58 - 60 -> FEH2
     *   83      -> FEH2 (Yamiku Parting 10 @1.0 Kg Fresh)
     *   84      -> FEH2 (YM PART 10 @1.2 KG FROZEN MM NOOR)
     *   54 - 57 -> FEHM
     *   61 - 68 -> FEH0
     *   79 - 82 -> FEH0 (produk CP: Ampela/Hati/Jantung 1 KG, Hati 5 KG)
     *
     * Kode produk di luar range-range ini dianggap TIDAK terkait Serah
     * Terima -> return null (nanti no_po ditampilkan "-" di UI).
     *
     * CATATAN: FEHT (transformasi stok, berlaku untuk semua produk)
     * sengaja TIDAK dipetakan di sini - belum perlu muncul di Rekap
     * Serah Terima.
     */
    private function mapKodeProdukKeJenisPo(string $kodeProduk): ?string
    {
        // products.code bertipe varchar, jadi di-cast ke integer dulu
        // supaya perbandingan range angka (mis. "047" -> 47) akurat.
        $kode = (int) $kodeProduk;

        return match (true) {
            $kode >= 1 && $kode <= 36 => 'FEH1',
            $kode >= 85 && $kode <= 91 => 'FEH1',
            $kode >= 47 && $kode <= 53 => 'FEH2',
            $kode >= 58 && $kode <= 60 => 'FEH2',
            $kode === 83 => 'FEH2',
            $kode === 84 => 'FEH2',
            $kode >= 54 && $kode <= 57 => 'FEHM',
            $kode >= 61 && $kode <= 68 => 'FEH0',
            $kode >= 79 && $kode <= 82 => 'FEH0',
            default => null,
        };
    }

    /**
     * BARU - Rekap Serah Terima per Produk, filter pakai RENTANG TANGGAL
     * (dari - sampai), terpisah dari filter bulan di atas supaya tidak
     * mengganggu chart Plan/Aktual/PO yang sudah berjalan.
     *
     * Endpoint: GET /ppic/dashboard/serah-terima-data?dari=YYYY-MM-DD&sampai=YYYY-MM-DD&jenis_po=FEH0&kode_produk=67
     * Default rentang: 7 hari terakhir kalau parameter tidak dikirim
     * (konsisten dengan default Dashboard Rekap Serah Terima).
     * Parameter jenis_po & kode_produk OPSIONAL - kalau tidak dikirim/
     * kosong, semua jenis PO / produk ditampilkan.
     *
     * Setiap baris = 1 BATCH (1 kode_produksi), diurutkan tanggal
     * terbaru dulu. Tidak ada grouping per produk - kalau 1 kode produk
     * punya beberapa batch dalam rentang tanggal ini, semuanya tampil
     * sebagai baris terpisah. Ringkasan total (jumlah batch, total bag,
     * total kg) disertakan di key 'summary' untuk ditampilkan di UI.
     *
     * TIDAK DIUBAH untuk PO ganda: lookup PO memakai kunci
     * "tanggal|jenis_po", jadi batch tanggal 20 cocok ke baris PO tanggal
     * 20 dan batch tanggal 21 cocok ke baris PO tanggal 21 (nomor PO bisa
     * sama, tanggalnya beda).
     */
    public function serahTerimaData(Request $request): JsonResponse
    {
        $dari = $request->query('dari') ?: now()->subDays(6)->format('Y-m-d');
        $sampai = $request->query('sampai') ?: now()->format('Y-m-d');

        // BARU - Filter opsional Jenis PO (FEH0/FEH1/FEH2/FEHM). Karena
        // jenis_po BUKAN kolom asli di tabel serah_terima_batches (hasil
        // mapping kode produk, dihitung setelah data ditarik), filter ini
        // diterapkan di collection PHP - BUKAN di query SQL.
        $jenisPoFilter = $request->query('jenis_po');

        // BARU - Filter opsional Kode Produk. Berbeda dengan jenis_po,
        // kode_produk itu kolom ASLI (products.code) - jadi filter ini
        // diterapkan langsung di query SQL, lebih efisien.
        $kodeProdukFilter = $request->query('kode_produk');

        // Ekspresi SQL sama seperti di Dashboard Rekap Serah Terima -
        // jumlahkan kg_bag_1 s.d kg_bag_10 jadi total kg per baris.
        $kgSumExpr = collect(range(1, 10))
            ->map(fn ($i) => "COALESCE(kg_bag_{$i}, 0)")
            ->implode(' + ');

        // Per BATCH - setiap baris hasil query = 1 kode_produksi, TIDAK
        // digrouping per produk lagi. Diurutkan tanggal terbaru dulu,
        // supaya batch yang baru masuk gampang dicek paling atas.
        $rows = DB::table('serah_terima_batches')
            ->join('products', 'products.id', '=', 'serah_terima_batches.produk_id')
            ->where('serah_terima_batches.kode_produksi', 'not like', 'SALDO-%') // batch saldo awal cell simpanan bukan produksi baru
            ->whereBetween('tanggal_produksi', [$dari, $sampai])
            ->when($kodeProdukFilter, fn ($q) => $q->where('products.code', $kodeProdukFilter))
            ->selectRaw("
                serah_terima_batches.kode_produksi as kode_batch,
                serah_terima_batches.tanggal_produksi as tanggal_produksi,
                products.code as kode_produk,
                products.name as nama_produk,
                serah_terima_batches.jumlah_bag as jumlah_bag,
                ({$kgSumExpr}) as total_kg
            ")
            ->orderByDesc('serah_terima_batches.tanggal_produksi')
            ->orderByDesc('serah_terima_batches.id')
            ->get();

        // Lookup PO: [ "YYYY-MM-DD|JENIS_PO" => nomor_po ], diambil SEKALI
        // untuk seluruh rentang tanggal (bukan query berulang per baris)
        // supaya tetap ringan walau batch-nya banyak.
        $poLookup = PurchaseOrder::query()
            ->whereBetween('tanggal', [$dari, $sampai])
            ->get(['tanggal', 'jenis_po', 'nomor_po'])
            ->keyBy(fn ($po) => $po->tanggal->format('Y-m-d').'|'.$po->jenis_po);

        // FALLBACK FEHT: PO FEHT (transformasi stok) berlaku untuk semua produk,
        // jadi tidak bisa dipetakan dari kode produk. Dikelompokkan per tanggal
        // (bukan keyBy) supaya bisa dideteksi kalau ada lebih dari 1 PO FEHT
        // di tanggal yang sama (ambigu -> tidak dipakai).
        $fehtPerTanggal = PurchaseOrder::query()
            ->where('jenis_po', 'FEHT')
            ->whereBetween('tanggal', [$dari, $sampai])
            ->get(['tanggal', 'nomor_po'])
            ->groupBy(fn ($po) => $po->tanggal->format('Y-m-d'));

        $perBatch = $rows->map(function ($r) use ($poLookup, $fehtPerTanggal) {
                $jenisPo = $this->mapKodeProdukKeJenisPo($r->kode_produk);
                $noPo = null;

                if ($jenisPo) {
                    $key = $r->tanggal_produksi.'|'.$jenisPo;
                    $noPo = $poLookup->get($key)?->nomor_po;

                    // Fallback FEHT: hanya kalau PO normal tidak ketemu DAN di
                    // tanggal itu ada tepat 1 PO FEHT. Jenis ikut tampil FEHT.
                    if ($noPo === null) {
                        $feht = $fehtPerTanggal->get($r->tanggal_produksi);

                        if ($feht && $feht->count() === 1) {
                            $noPo = $feht->first()->nomor_po;
                            $jenisPo = 'FEHT';
                        }
                    }
                }

            return [
                'no_po'            => $noPo ?? '-',
                'jenis_po'         => $jenisPo ?? '-',
                'kode_batch'       => $r->kode_batch,
                'tanggal_produksi' => $r->tanggal_produksi,
                'kode_produk'      => $r->kode_produk,
                'nama_produk'      => $r->nama_produk,
                'jumlah_bag'       => (int) $r->jumlah_bag,
                'total_kg'         => round((float) $r->total_kg, 1),
            ];
        });

        // Filter Jenis PO diterapkan DI SINI (setelah mapping), cuma
        // kalau parameter dikirim & bukan "semua"/kosong.
        if ($jenisPoFilter) {
            $perBatch = $perBatch->where('jenis_po', $jenisPoFilter);
        }

        $perBatch = $perBatch->values();

        return response()->json([
            'dari'         => $dari,
            'sampai'       => $sampai,
            'jenis_po'     => $jenisPoFilter,
            'kode_produk'  => $kodeProdukFilter,
            'per_batch'    => $perBatch,
            'summary'      => [
                'total_batch' => $perBatch->count(),
                'total_bag'   => $perBatch->sum('jumlah_bag'),
                'total_kg'    => round($perBatch->sum('total_kg'), 1),
            ],
        ]);
    }

    /**
     * BARU - Daftar Produk untuk mengisi dropdown filter "Nama Produk"
     * di Rekap Serah Terima, DIPERSEMPIT sesuai Jenis PO yang dipilih
     * (Opsi B) - supaya user tidak bisa pilih kombinasi yang mustahil
     * (mis. pilih produk kode 5 padahal sedang filter FEH0).
     *
     * Endpoint: GET /ppic/dashboard/serah-terima-produk-list?jenis_po=FEH0
     * Kalau jenis_po tidak dikirim/kosong -> return SEMUA produk yang
     * termasuk salah satu dari 4 jenis PO (kode 1-36, 47-68, 79-84),
     * diurutkan per kode. Produk di luar range mapping (37-46, 69-78,
     * 85+) tidak pernah disertakan di sini karena memang tidak relevan
     * untuk Serah Terima.
     *
     * CATATAN: kode 83 (Yamiku Parting 10 @1.0 Kg Fresh) ikut muncul di
     * dropdown ini (jenis FEH2) walau sebenarnya dipakai di modul Fresh -
     * sudah dikonfirmasi tidak masalah.
     *
     * Mapping kode->jenis_po dihitung di PHP (bukan query DB) karena
     * murni aturan statis - lalu dipakai untuk memfilter produk yang
     * sudah ditarik dari tabel products.
     */
    public function serahTerimaProdukList(Request $request): JsonResponse
    {
        $jenisPoFilter = $request->query('jenis_po');

        $produk = DB::table('products')
            ->select('code', 'name')
            ->orderBy('code')
            ->get()
            ->map(fn ($p) => [
                'code'     => $p->code,
                'name'     => $p->name,
                'jenis_po' => $this->mapKodeProdukKeJenisPo($p->code),
            ])
            ->filter(fn ($p) => $p['jenis_po'] !== null)
            ->when($jenisPoFilter, fn ($c) => $c->where('jenis_po', $jenisPoFilter))
            ->map(fn ($p) => [
                'code' => $p['code'],
                'name' => $p['name'],
            ])
            ->values();

        return response()->json($produk);
    }

    /**
     * BARU - Rincian satu PO untuk baris yang di-expand di tabel
     * "Rekap Produksi Fresh per PO": pecahan per produk + daftar entri.
     *
     * Endpoint: GET /ppic/dashboard/produksi-fresh-detail?no_po=XXXX
     * READ-ONLY. Angka dihitung dari sumber yang sama dengan
     * produksiFreshRekap() (semua entri ProduksiFresh per no_po, tanpa
     * filter tanggal), jadi subtotal selalu cocok dengan baris PO di
     * tabel utama. Tidak ada jam input yang dikirim.
     */
    public function produksiFreshDetail(Request $request): JsonResponse
    {
        $request->validate(['no_po' => ['required', 'string', 'max:100']]);
        $noPo = strtoupper(trim($request->query('no_po')));

        $entries = ProduksiFresh::with(['product:id,code,name', 'user:id,name'])
            ->where('no_po', $noPo)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        // Nilai tipe_input di DB: 'main' atau 'byproduct'. Di respons
        // dinormalisasi jadi 'main' / 'by_product' (dipakai badge di UI).
        $tipeKey = fn (ProduksiFresh $e) => $e->tipe_input === 'main' ? 'main' : 'by_product';

        $totalQty = (float) $entries->sum('qty');
        $pct = fn (float $qty) => $totalQty > 0 ? round($qty / $totalQty * 100, 1) : 0;

        // Daftar entri, satu per satu, tanpa jam input
        $daftarEntri = $entries->values()->map(fn (ProduksiFresh $e, $i) => [
            'no'         => $i + 1,
            'kodeProduk' => $e->product->code ?? '-',
            'namaProduk' => $e->product->name ?? '-',
            'tipe'       => $tipeKey($e),
            'qty'        => (float) $e->qty,
            'operator'   => $e->user->name ?? '-',
        ]);

        // Pecahan per produk, diurutkan dari qty terbesar
        $perProduk = $entries->groupBy('produk_id')->map(function ($g) use ($pct, $tipeKey) {
            $first = $g->first();
            $qty = (float) $g->sum('qty');

            return [
                'kodeProduk'  => $first->product->code ?? '-',
                'namaProduk'  => $first->product->name ?? '-',
                'tipe'        => $tipeKey($first),
                'qty'         => $qty,
                'persen'      => $pct($qty),
                'jumlahEntri' => $g->count(),
            ];
        })->sortByDesc('qty')->values();

        $qtyMain = (float) $entries->where('tipe_input', 'main')->sum('qty');
        $qtyByProduct = (float) $entries->where('tipe_input', 'byproduct')->sum('qty');

        return response()->json([
            'perProduk'   => $perProduk,
            'daftarEntri' => $daftarEntri,
            'subtotal'    => [
                'main'      => $qtyMain,
                'byProduct' => $qtyByProduct,
                'total'     => $qtyMain + $qtyByProduct,
            ],
        ]);
    }

    /**
     * BARU - Rekap total Qty Produksi Fresh per PO, untuk PO-PO di bulan
     * yang sedang difilter. Cuma PO yang SUDAH ADA input Fresh-nya yang
     * ditampilkan (PO tanpa input Fresh sama sekali di-skip, supaya
     * tabel tidak penuh baris kosong).
     *
     * DIUBAH: satu baris per NOMOR PO. PO ganda FEH2/FEHM (1 nomor, 2
     * tanggal) digabung jadi satu baris dengan tanggal digabung
     * (mis. "20/10/2026, 21/10/2026"), karena data ProduksiFresh hanya
     * punya no_po (tanpa tanggal) sehingga totalnya memang gabungan
     * seluruh hari. Tanggal yang ditampilkan hanya yang jatuh di bulan
     * yang sedang difilter.
     *
     * Ini murni tampilan READ-ONLY - tidak ada data yang ditulis balik
     * dari sini, PPIC cuma melihat rekap hasil input tim Produksi Fresh.
     */
    private function produksiFreshRekap($poBulanIni)
    {
        $nomorPoList = $poBulanIni->pluck('nomor_po')->unique()->values();

        $freshRows = ProduksiFresh::whereIn('no_po', $nomorPoList)
            ->selectRaw('no_po, tipe_input, SUM(qty) as total_qty, COUNT(*) as jumlah_entri')
            ->groupBy('no_po', 'tipe_input')
            ->get()
            ->groupBy('no_po');

        return $poBulanIni
            ->sortBy(fn (PurchaseOrder $po) => $po->tanggal->format('Y-m-d'))
            ->groupBy('nomor_po')
            ->map(function ($group) use ($freshRows) {
                $pertama = $group->first();
                $rows = $freshRows->get($pertama->nomor_po, collect());

                $qtyMain = (float) ($rows->firstWhere('tipe_input', 'main')->total_qty ?? 0);
                $qtyByProduct = (float) ($rows->firstWhere('tipe_input', 'byproduct')->total_qty ?? 0);
                $jumlahEntri = (int) $rows->sum('jumlah_entri');

                return [
                    'nomorPo'      => $pertama->nomor_po,
                    'jenisPo'      => $pertama->jenis_po,
                    'tanggalLabel' => $group->map(fn (PurchaseOrder $po) => $po->tanggal->format('d/m/Y'))->implode(', '),
                    'qtyMain'      => $qtyMain,
                    'qtyByProduct' => $qtyByProduct,
                    'qtyTotal'     => $qtyMain + $qtyByProduct,
                    'jumlahEntri'  => $jumlahEntri,
                ];
            })
            ->filter(fn ($row) => $row['jumlahEntri'] > 0)
            ->values();
    }
}