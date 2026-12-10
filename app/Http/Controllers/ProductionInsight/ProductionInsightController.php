<?php

namespace App\Http\Controllers\ProductionInsight;

use App\Http\Controllers\Controller;
use App\Models\LbHanging;
use App\Models\LbPenerimaan;
use App\Models\ProduksiFresh;
use App\Models\ProduksiHarian;
use App\Models\PurchaseOrder;
use App\Models\TallyEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * PRODUCTION INSIGHT
 *
 * Dashboard terbuka (tanpa login), READ-ONLY, yang merangkum alur
 * end-to-end per Nomor PO:
 *
 *   Live Birds (lb_penerimaan) -> Hasil Produksi (produksi_harian)
 *   -> Produksi Fresh (produksi_fresh) -> Serah Terima (serah_terima_batches)
 *
 * Tidak ada tabel/kolom baru dan tidak ada data yang ditulis dari sini.
 * Demi keamanan (halaman terbuka), nama operator/tally/foreman TIDAK
 * pernah dikirim - hanya angka dan performa.
 *
 * Aturan angka (disamakan dengan modul yang sudah ada):
 * - Kg netto / ekor netto / mati hanya dari rit yang statusnya sudah
 *   lewat "Setelah Bongkar" (status <> 'Proses Bongkar'), sama seperti
 *   PpicPlan::recalculateAktual() & ProduksiHarian::recalculateDariLb().
 * - Yield dihitung terhadap KG NETTO (sama seperti
 *   ProduksiHarian::toDashboardArray()).
 * - % susut dihitung HANYA dari rit yang sudah selesai (DTA rit selesai
 *   vs netto), supaya tidak menyesatkan saat PO masih berjalan.
 * - Serah Terima: kg = kg bag yang TIDAK di-reject. Kg reject dikirim
 *   terpisah.
 *
 * KETERBATASAN DATA: serah_terima_batches tidak punya kolom no_po, jadi
 * disambungkan ke PO lewat tanggal_produksi + jenis PO (hasil mapping
 * kode produk), pola yang sama dengan Dashboard PPIC. Kalau pada satu
 * tanggal ada >1 nomor PO dengan jenis yang sama, batch-nya TIDAK
 * dipaksakan ke salah satu PO - ditandai ambigu (lihat 'serahTerimaAmbigu').
 *
 * Tally Pro juga tidak punya nomor PO: disambungkan lewat tanggal + jenis PO
 * dari kode produk (lihat buildTally()). Hasil Tally yang tidak bisa dipetakan
 * dihitung terpisah (tidakTerpetakanKg), tidak dibuang.
 */
class ProductionInsightController extends Controller
{
    private const STATUS_BELUM_SELESAI = 'Proses Bongkar';
    private const STATUS_REJECT = 'TOLAK (REJECT)';

    public function index(): View
    {
        return view('production-insight.production-insight');
    }

    /**
     * Data utama dashboard.
     *
     * GET /insight/data?bulan=YYYY-MM
     * GET /insight/data?dari=YYYY-MM-DD&sampai=YYYY-MM-DD   (opsional jenis_po=FEH0)
     *
     * Default: bulan berjalan. Filter berdasarkan TANGGAL PO.
     */
    public function data(Request $request): JsonResponse
    {
        [$dari, $sampai] = $this->resolveRange($request);
        $jenisPo = $request->query('jenis_po') ?: null;

        $poRows = PurchaseOrder::query()
            ->whereBetween('tanggal', [$dari, $sampai])
            ->when($jenisPo, fn ($q) => $q->where('jenis_po', $jenisPo))
            ->orderBy('tanggal')
            ->get(['nomor_po', 'jenis_po', 'tanggal', 'jumlah_rit', 'teco_at']);

        if ($poRows->isEmpty()) {
            return response()->json($this->emptyPayload($dari, $sampai, $jenisPo));
        }

        $nomorList = $poRows->pluck('nomor_po')->unique()->values();

        // Ambil SEMUA baris dari nomor PO tsb (PO ganda FEH2/FEHM punya 2
        // tanggal; salah satunya bisa jatuh di luar rentang filter).
        $poAll = PurchaseOrder::query()
            ->whereIn('nomor_po', $nomorList)
            ->orderBy('tanggal')
            ->get(['nomor_po', 'jenis_po', 'tanggal', 'jumlah_rit', 'teco_at']);
        $poGroups = $poAll->groupBy('nomor_po');

        // ---------- LB: agregat per PO ----------
        $lbPerPo = LbPenerimaan::query()
            ->whereIn('no_po', $nomorList)
            ->selectRaw("
                no_po,
                COUNT(*) as total_rit,
                SUM(kg_dta) as kg_dta,
                SUM(ekor_dta) as ekor_dta,
                SUM(CASE WHEN status <> '".self::STATUS_BELUM_SELESAI."' THEN 1 ELSE 0 END) as rit_selesai,
                SUM(CASE WHEN status <> '".self::STATUS_BELUM_SELESAI."' THEN kg_dta ELSE 0 END) as kg_dta_selesai,
                SUM(CASE WHEN status <> '".self::STATUS_BELUM_SELESAI."' THEN kg_netto ELSE 0 END) as kg_netto,
                SUM(CASE WHEN status <> '".self::STATUS_BELUM_SELESAI."' THEN ekor_netto ELSE 0 END) as ekor_netto,
                SUM(CASE WHEN status <> '".self::STATUS_BELUM_SELESAI."' THEN ayam_mati ELSE 0 END) as ayam_mati,
                SUM(CASE WHEN status <> '".self::STATUS_BELUM_SELESAI."' THEN kg_undersize ELSE 0 END) as kg_undersize
            ")
            ->groupBy('no_po')
            ->get()
            ->keyBy('no_po');

        // ---------- Hasil produksi (produksi_harian) ----------
        $produksiPerPo = ProduksiHarian::query()
            ->whereIn('no_po', $nomorList)
            ->get()
            ->keyBy('no_po');

        // ---------- Produksi Fresh ----------
        $freshPerPo = ProduksiFresh::query()
            ->whereIn('no_po', $nomorList)
            ->selectRaw('no_po, tipe_input, SUM(qty) as total_qty, COUNT(*) as jumlah_entri')
            ->groupBy('no_po', 'tipe_input')
            ->get()
            ->groupBy('no_po');

        // ---------- Serah Terima ----------
        $st = $this->buildSerahTerima($nomorList, $poAll);

        // ---------- Tally Produksi ----------
        $tally = $this->buildTally($nomorList, $poAll);

        // ---------- Susun baris per PO ----------
        $rows = $poGroups->map(function (Collection $group, string $nomor) use ($lbPerPo, $produksiPerPo, $freshPerPo, $st, $tally) {
            $pertama = $group->first();

            $lb = $this->formatLb($lbPerPo->get($nomor));

            $produksi = null;
            if ($ph = $produksiPerPo->get($nomor)) {
                $a = $ph->toDashboardArray();
                $produksi = [
                    'kgNetto'        => $this->r($a['kgNetto']),
                    'kgTitikNol'     => $this->r($a['kgTitikNol']),
                    'kgBuluDarah'    => $this->r($a['kgBuluDarah']),
                    'kgFgBp'         => $this->r($a['kgFgBp']),
                    'kgByProduct'    => $this->r($a['kgByProduct']),
                    'prodGriller'    => $this->r($a['prodGriller']),
                    'prodParting'    => $this->r($a['prodParting']),
                    'prodMarinasi'   => $this->r($a['prodMarinasi']),
                    'totalHasil'     => $this->r($a['totalHasil']),
                    'pctKw2'         => $this->r($a['pctKw2']),
                    'pctDefect'      => $this->r($a['pctDefect']),
                    'yieldTitikNol'  => $this->r($a['yieldTitikNol']),
                    'yieldFgBp'      => $this->r($a['yieldFgBp']),
                    'yieldByProduct' => $this->r($a['yieldByProduct']),
                ];
            }

            $fresh = null;
            $fr = $freshPerPo->get($nomor);
            if ($fr && $fr->sum('jumlah_entri') > 0) {
                $main = (float) ($fr->firstWhere('tipe_input', 'main')->total_qty ?? 0);
                $by = (float) ($fr->firstWhere('tipe_input', 'byproduct')->total_qty ?? 0);
                // Asumsi: qty Fresh bersatuan kg, sehingga yield bisa
                // dibandingkan dengan kg netto LB.
                $fresh = [
                    'qtyMain'      => $this->r($main),
                    'qtyByProduct' => $this->r($by),
                    'qtyTotal'     => $this->r($main + $by),
                    'jumlahEntri'  => (int) $fr->sum('jumlah_entri'),
                    'yieldMain'    => $lb['kgNetto'] > 0 ? $this->r($main / $lb['kgNetto'] * 100) : null,
                ];
            }

            $serahTerima = null;
            if ($s = $st['perPo'][$nomor] ?? null) {
                $serahTerima = $s + [
                    'yieldPct' => $lb['kgNetto'] > 0 ? $this->r($s['kg'] / $lb['kgNetto'] * 100) : null,
                ];
            }

            $tallyPo = null;
            if ($t = $tally['perPo'][$nomor] ?? null) {
                $tallyPo = $t + [
                    'yieldPct' => $lb['kgNetto'] > 0 ? $this->r($t['kgTotal'] / $lb['kgNetto'] * 100) : null,
                ];
            }

            $tahap = [
                'lb'         => $lb['totalRit'] > 0,
                'produksi'   => $produksi !== null,
                'fresh'      => $fresh !== null,
                'serahTerima'=> $serahTerima !== null,
            ];

            return [
                'nomorPo'            => $nomor,
                'jenisPo'            => $pertama->jenis_po,
                'tanggal'            => $group->map(fn (PurchaseOrder $po) => $po->tanggal->format('d/m/Y'))->implode(', '),
                'tanggalSort'        => $pertama->tanggal->format('Y-m-d'),
                'teco'               => $pertama->teco_at !== null,
                'jumlahRitPlan'      => $pertama->jumlah_rit,
                'lb'                 => $lb,
                'produksi'           => $produksi,
                'fresh'              => $fresh,
                'serahTerima'        => $serahTerima,
                'serahTerimaAmbigu'  => isset($st['ambiguPo'][$nomor]),
                'tally'              => $tallyPo,
                'tallyAmbigu'        => isset($tally['ambiguPo'][$nomor]),
                'tahap'              => $tahap,
                'tahapTerisi'        => count(array_filter($tahap)),
            ];
        })
            ->sortByDesc('tanggalSort')
            ->values();

        return response()->json([
            'dari'     => $dari,
            'sampai'   => $sampai,
            'jenisPo'  => $jenisPo,
            'summary'  => $this->buildSummary($rows, $st) + ['tally' => $this->ringkasTally($rows, $tally)],
            'perJenis' => $this->buildPerJenis($rows),
            'trend'    => $this->buildTrend($nomorList, $st['trend']),
            'perPo'    => $rows,
        ]);
    }

    /**
     * Rincian satu PO (dipanggil saat baris di-expand).
     *
     * GET /insight/po-detail?no_po=XXXX
     * Berisi: daftar rit LB (+ status hanging), pecahan Fresh per produk,
     * dan daftar batch Serah Terima yang terpetakan ke PO ini.
     * Tanpa nama operator.
     */
    public function poDetail(Request $request): JsonResponse
    {
        $request->validate(['no_po' => ['required', 'string', 'max:100']]);
        $noPo = strtoupper(trim($request->query('no_po')));

        $poRows = PurchaseOrder::query()
            ->where('nomor_po', $noPo)
            ->orderBy('tanggal')
            ->get(['nomor_po', 'jenis_po', 'tanggal', 'jumlah_rit', 'teco_at']);

        if ($poRows->isEmpty()) {
            return response()->json(['message' => 'PO tidak ditemukan.'], 404);
        }

        // --- Rit LB + hanging ---
        $hanging = LbHanging::query()
            ->where('no_po', $noPo)
            ->get(['tanggal_penerimaan', 'no_rit', 'total_diterima', 'total_sj', 'status'])
            ->keyBy(fn ($h) => $h->tanggal_penerimaan->format('Y-m-d').'|'.$h->no_rit);

        $rit = LbPenerimaan::query()
            ->where('no_po', $noPo)
            ->orderBy('tanggal')
            ->orderBy('jam_kedatangan')
            ->orderBy('no_rit')
            ->get()
            ->map(function (LbPenerimaan $r) use ($hanging) {
                $h = $hanging->get($r->tanggal->format('Y-m-d').'|'.$r->no_rit);
                $selesai = $r->status !== self::STATUS_BELUM_SELESAI;

                return [
                    'tanggal'      => $r->tanggal->format('d/m/Y'),
                    'jam'          => $r->jam_kedatangan,
                    'noRit'        => $r->no_rit,
                    'farm'         => $r->farm,
                    'area'         => $r->area,
                    'kgDta'        => $this->r($r->kg_dta),
                    'ekorDta'      => (int) $r->ekor_dta,
                    'kgNetto'      => $selesai ? $this->r($r->kg_netto) : null,
                    'ekorNetto'    => $selesai ? (int) $r->ekor_netto : null,
                    'mati'         => $selesai ? (int) $r->ayam_mati : null,
                    'susutPercent' => $selesai ? $this->r($r->susut_percent) : null,
                    'status'       => $r->status,
                    'hangingEkor'  => $h ? (int) $h->total_diterima : null,
                    'hangingStatus'=> $h->status ?? null,
                ];
            })
            ->values();

        // --- Fresh per produk (tanpa operator) ---
        $freshEntries = ProduksiFresh::with('product:id,code,name')
            ->where('no_po', $noPo)
            ->get();

        $totalFresh = (float) $freshEntries->sum('qty');
        $freshPerProduk = $freshEntries->groupBy('produk_id')->map(function (Collection $g) use ($totalFresh) {
            $first = $g->first();
            $qty = (float) $g->sum('qty');

            return [
                'kodeProduk'  => $first->product->code ?? '-',
                'namaProduk'  => $first->product->name ?? '-',
                'tipe'        => $first->tipe_input === 'main' ? 'main' : 'by_product',
                'qty'         => $this->r($qty),
                'persen'      => $totalFresh > 0 ? $this->r($qty / $totalFresh * 100, 1) : 0,
                'jumlahEntri' => $g->count(),
            ];
        })->sortByDesc('qty')->values();

        // --- Serah Terima ---
        $st = $this->buildSerahTerima(collect([$noPo]), $poRows);
        $tally = $this->buildTally(collect([$noPo]), $poRows);

        return response()->json([
            'noPo'        => $noPo,
            'rit'         => $rit,
            'fresh'       => $freshPerProduk,
            'serahTerima' => [
                'ambigu'  => isset($st['ambiguPo'][$noPo]),
                'batches' => $st['batches'][$noPo] ?? [],
            ],
            'tally'       => [
                'ambigu' => isset($tally['ambiguPo'][$noPo]),
                'hari'   => $tally['hari'][$noPo] ?? [],
            ],
        ]);
    }

    // =====================================================================
    // TALLY PRODUKSI (disambungkan ke PO lewat tanggal + jenis PO)
    // =====================================================================

    private const TALLY_KELOMPOK = ['kw1', 'kw2', 'griller_mix', 'bahan_boneless'];

    /**
     * Total Tally Pro per PO. Tally tidak punya nomor PO, jadi disambungkan
     * lewat TANGGAL + JENIS PO. Jenis PO ditentukan dari kode produk (sama
     * seperti Serah Terima): kode 1-36 -> FEH1, dan seterusnya.
     *
     * - Tepat satu nomor PO dengan jenis itu pada tanggalnya -> dipakai PO tsb.
     * - Lebih dari satu nomor PO sejenis pada tanggalnya -> ambigu.
     * - Kode yang belum punya jenis PO, atau jenisnya tidak punya PO pada
     *   tanggal itu -> "tidak terpetakan" (tidak hilang, dihitung terpisah).
     *
     * Kelompok kode dari config/production-clearance.php. Tanpa nama pegawai.
     */
    private function buildTally(Collection $targetNomor, Collection $poAll): array
    {
        $kosong = ['ekor' => 0, 'kg' => 0.0];
        $hasil = [
            'perPo'           => [],
            'hari'            => [],
            'ambiguPo'        => [],
            'ambiguTotal'     => ['hari' => 0, 'kg' => 0.0],
            'tidakTerpetakan' => ['ekor' => 0, 'kg' => 0.0],
        ];

        $dates = $poAll->map(fn (PurchaseOrder $po) => $po->tanggal->format('Y-m-d'))->unique()->values();
        if ($dates->isEmpty()) {
            return $hasil;
        }

        $kelompokDariKode = [];
        foreach (self::TALLY_KELOMPOK as $kelompok) {
            foreach ((array) config("production-clearance.clean.{$kelompok}", []) as $kode) {
                $kelompokDariKode[(int) $kode] = $kelompok;
            }
        }

        // tanggal -> jenis PO ('' = kode belum punya jenis) -> kelompok -> ekor & kg
        $perTanggal = [];
        $baris = TallyEntry::query()
            ->whereIn('tanggal', $dates)
            ->selectRaw('tanggal, kode, SUM(ekor) as ekor, SUM(berat) as berat')
            ->groupBy('tanggal', 'kode')
            ->get();

        foreach ($baris as $b) {
            $kelompok = $kelompokDariKode[(int) $b->kode] ?? null;
            if ($kelompok === null) {
                continue; // kode ini tidak masuk kelompok mana pun
            }
            $tgl = $b->tanggal->format('Y-m-d');
            $jenis = $this->mapKodeProdukKeJenisPo((string) $b->kode) ?? '';
            $perTanggal[$tgl][$jenis][$kelompok] ??= $kosong;
            $perTanggal[$tgl][$jenis][$kelompok]['ekor'] += (int) $b->ekor;
            $perTanggal[$tgl][$jenis][$kelompok]['kg'] += (float) $b->berat;
        }

        // Semua PO pada tanggal-tanggal tsb (siapa pun), per tanggal + jenis.
        $poPerJenis = PurchaseOrder::query()
            ->whereIn('tanggal', $dates)
            ->get(['tanggal', 'jenis_po', 'nomor_po'])
            ->groupBy(fn (PurchaseOrder $po) => $po->tanggal->format('Y-m-d').'|'.$po->jenis_po)
            ->map(fn ($g) => $g->pluck('nomor_po')->unique()->values());

        $target = $targetNomor->flip();
        $hariAmbigu = [];

        foreach ($perTanggal as $tgl => $perJenis) {
            foreach ($perJenis as $jenis => $kel) {
                $kgGrup = array_sum(array_column($kel, 'kg'));
                $ekorGrup = (int) array_sum(array_column($kel, 'ekor'));

                $nomors = $jenis === '' ? collect() : $poPerJenis->get($tgl.'|'.$jenis, collect());

                if ($nomors->isEmpty()) {
                    $hasil['tidakTerpetakan']['kg'] += $kgGrup;
                    $hasil['tidakTerpetakan']['ekor'] += $ekorGrup;
                    continue;
                }

                if ($nomors->count() > 1) {
                    if ($nomors->contains(fn ($n) => $target->has($n))) {
                        foreach ($nomors as $n) {
                            if ($target->has($n)) {
                                $hasil['ambiguPo'][$n] = true;
                            }
                        }
                        $hariAmbigu[$tgl] = true;
                        $hasil['ambiguTotal']['kg'] += $kgGrup;
                    }
                    continue;
                }

                $nomor = $nomors->first();
                if (! $target->has($nomor)) {
                    continue; // milik PO lain di luar filter yang sedang dilihat
                }

                $agg = $hasil['perPo'][$nomor] ?? array_merge(
                    array_fill_keys(self::TALLY_KELOMPOK, $kosong),
                    ['kgTotal' => 0.0, 'ekorTotal' => 0, 'hari' => 0]
                );

                $rincian = [];
                foreach (self::TALLY_KELOMPOK as $k) {
                    $x = $kel[$k] ?? $kosong;
                    $agg[$k]['ekor'] += $x['ekor'];
                    $agg[$k]['kg'] += $x['kg'];
                    $rincian[$k] = ['ekor' => $x['ekor'], 'kg' => $this->r($x['kg'])];
                }
                $agg['kgTotal'] += $kgGrup;
                $agg['ekorTotal'] += $ekorGrup;
                $agg['hari']++;
                $hasil['perPo'][$nomor] = $agg;

                $hasil['hari'][$nomor][] = [
                    'tanggal'  => $tgl,
                    'kelompok' => $rincian,
                    'kg'       => $this->r($kgGrup),
                    'ekor'     => $ekorGrup,
                ];
            }
        }

        foreach ($hasil['perPo'] as $n => $agg) {
            foreach (self::TALLY_KELOMPOK as $k) {
                $hasil['perPo'][$n][$k]['kg'] = $this->r($agg[$k]['kg']);
            }
            $hasil['perPo'][$n]['kgTotal'] = $this->r($agg['kgTotal']);
        }
        $hasil['ambiguTotal']['hari'] = count($hariAmbigu);
        $hasil['ambiguTotal']['kg'] = $this->r($hasil['ambiguTotal']['kg']);
        $hasil['tidakTerpetakan']['kg'] = $this->r($hasil['tidakTerpetakan']['kg']);

        return $hasil;
    }

    /** Ringkasan Tally untuk panel atas. Yield dibandingkan dengan netto PO yang punya data Tally saja. */
    private function ringkasTally(Collection $rows, array $tally): array
    {
        $dengan = $rows->filter(fn ($r) => $r['tally'] !== null);

        $kelompok = [];
        foreach (self::TALLY_KELOMPOK as $k) {
            $kelompok[$k] = [
                'ekor' => (int) $dengan->sum("tally.{$k}.ekor"),
                'kg'   => $this->r((float) $dengan->sum("tally.{$k}.kg")),
            ];
        }

        $kg = (float) $dengan->sum('tally.kgTotal');
        $netto = (float) $dengan->sum('lb.kgNetto');

        return [
            'jumlahPo'          => $dengan->count(),
            'kelompok'          => $kelompok,
            'ekor'              => (int) $dengan->sum('tally.ekorTotal'),
            'kg'                => $this->r($kg),
            'yieldPct'          => $netto > 0 ? $this->r($kg / $netto * 100) : null,
            'ambiguHari'        => $tally['ambiguTotal']['hari'],
            'ambiguKg'          => $this->r($tally['ambiguTotal']['kg']),
            'tidakTerpetakanKg' => $this->r($tally['tidakTerpetakan']['kg']),
        ];
    }

    // =====================================================================
    // SERAH TERIMA (disambungkan ke PO lewat tanggal + jenis PO)
    // =====================================================================

    /**
     * Petakan batch Serah Terima ke nomor PO.
     *
     * @param  Collection  $targetNomor  nomor PO yang ingin dihitung
     * @param  Collection  $poAll         semua baris PurchaseOrder dari nomor-nomor tsb
     * @return array{perPo: array, batches: array, ambiguPo: array, ambiguTotal: array, trend: array}
     */
    private function buildSerahTerima(Collection $targetNomor, Collection $poAll): array
    {
        $hasil = [
            'perPo'       => [],
            'batches'     => [],
            'ambiguPo'    => [],
            'ambiguTotal' => ['batch' => 0, 'bag' => 0, 'kg' => 0.0],
            'trend'       => [],
        ];

        $dates = $poAll->map(fn (PurchaseOrder $po) => $po->tanggal->format('Y-m-d'))->unique()->values();
        if ($dates->isEmpty()) {
            return $hasil;
        }

        // Semua PO (siapa pun) pada tanggal-tanggal tsb, dipakai untuk
        // mendeteksi ambiguitas (>1 nomor PO dengan jenis yang sama).
        $sameDay = PurchaseOrder::query()
            ->whereIn('tanggal', $dates)
            ->get(['tanggal', 'jenis_po', 'nomor_po']);

        $lookup = $sameDay
            ->groupBy(fn ($po) => $po->tanggal->format('Y-m-d').'|'.$po->jenis_po)
            ->map(fn ($g) => $g->pluck('nomor_po')->unique()->values());

        $fehtPerTanggal = $sameDay
            ->where('jenis_po', 'FEHT')
            ->groupBy(fn ($po) => $po->tanggal->format('Y-m-d'))
            ->map(fn ($g) => $g->pluck('nomor_po')->unique()->values());

        $bersih = $this->sqlPerBag("CASE WHEN serah_terima_batches.status_bag_%d = '".self::STATUS_REJECT."' THEN 0 ELSE COALESCE(serah_terima_batches.kg_bag_%d, 0) END");
        $reject = $this->sqlPerBag("CASE WHEN serah_terima_batches.status_bag_%d = '".self::STATUS_REJECT."' THEN COALESCE(serah_terima_batches.kg_bag_%d, 0) ELSE 0 END");
        $bagRej = $this->sqlPerBag("CASE WHEN serah_terima_batches.status_bag_%d = '".self::STATUS_REJECT."' THEN 1 ELSE 0 END");

        $batches = DB::table('serah_terima_batches')
            ->join('products', 'products.id', '=', 'serah_terima_batches.produk_id')
            ->whereIn('serah_terima_batches.tanggal_produksi', $dates)
            ->selectRaw("
                serah_terima_batches.kode_produksi as kode_batch,
                serah_terima_batches.tanggal_produksi as tanggal,
                serah_terima_batches.status_approval as status_approval,
                serah_terima_batches.jumlah_bag as jumlah_bag,
                products.code as kode_produk,
                products.name as nama_produk,
                ({$bersih}) as kg_bersih,
                ({$reject}) as kg_reject,
                ({$bagRej}) as bag_reject
            ")
            ->orderBy('serah_terima_batches.tanggal_produksi')
            ->orderBy('serah_terima_batches.id')
            ->get();

        $targetSet = $targetNomor->flip();

        foreach ($batches as $b) {
            $tgl = substr((string) $b->tanggal, 0, 10);
            $jenis = $this->mapKodeProdukKeJenisPo((string) $b->kode_produk);
            if ($jenis === null) {
                continue; // produk tidak terkait Serah Terima PO
            }

            $nomors = $lookup->get($tgl.'|'.$jenis, collect());

            // Fallback FEHT (transformasi stok): hanya kalau PO normal tidak
            // ada DAN di tanggal itu tepat 1 PO FEHT.
            if ($nomors->isEmpty()) {
                $feht = $fehtPerTanggal->get($tgl, collect());
                if ($feht->count() === 1) {
                    $nomors = $feht;
                }
            }

            $bag = (int) $b->jumlah_bag;
            $kg = (float) $b->kg_bersih;

            if ($nomors->count() > 1) {
                // Ambigu: jangan dipaksakan ke salah satu PO.
                foreach ($nomors as $n) {
                    if ($targetSet->has($n)) {
                        $hasil['ambiguPo'][$n] = true;
                    }
                }
                if ($nomors->contains(fn ($n) => $targetSet->has($n))) {
                    $hasil['ambiguTotal']['batch']++;
                    $hasil['ambiguTotal']['bag'] += $bag;
                    $hasil['ambiguTotal']['kg'] += $kg;
                }
                continue;
            }

            $nomor = $nomors->first();
            if ($nomor === null || ! $targetSet->has($nomor)) {
                continue;
            }

            $agg = $hasil['perPo'][$nomor] ?? [
                'batch' => 0, 'bag' => 0, 'bagReject' => 0,
                'kg' => 0.0, 'kgReject' => 0.0, 'batchApproved' => 0,
            ];
            $agg['batch']++;
            $agg['bag'] += $bag;
            $agg['bagReject'] += (int) $b->bag_reject;
            $agg['kg'] += $kg;
            $agg['kgReject'] += (float) $b->kg_reject;
            if ($b->status_approval === 'VERIFIED & APPROVED') {
                $agg['batchApproved']++;
            }
            $hasil['perPo'][$nomor] = $agg;

            $hasil['batches'][$nomor][] = [
                'kodeBatch'  => $b->kode_batch,
                'tanggal'    => $tgl,
                'kodeProduk' => $b->kode_produk,
                'namaProduk' => $b->nama_produk,
                'bag'        => $bag,
                'bagReject'  => (int) $b->bag_reject,
                'kg'         => $this->r($kg),
                'kgReject'   => $this->r((float) $b->kg_reject),
                'approved'   => $b->status_approval === 'VERIFIED & APPROVED',
            ];

            $hasil['trend'][$tgl] = ($hasil['trend'][$tgl] ?? 0) + $kg;
        }

        // Pembulatan akhir
        foreach ($hasil['perPo'] as $n => $agg) {
            $hasil['perPo'][$n]['kg'] = $this->r($agg['kg']);
            $hasil['perPo'][$n]['kgReject'] = $this->r($agg['kgReject']);
        }
        $hasil['ambiguTotal']['kg'] = $this->r($hasil['ambiguTotal']['kg']);

        return $hasil;
    }

    /**
     * Pemetaan KODE PRODUK -> JENIS PO. Salinan dari
     * PpicDashboardController::mapKodeProdukKeJenisPo() (method itu private)
     * - kalau aturan mapping berubah, ubah di dua tempat.
     */
    private function mapKodeProdukKeJenisPo(string $kodeProduk): ?string
    {
        $kode = (int) $kodeProduk;

        return match (true) {
            $kode >= 1 && $kode <= 36  => 'FEH1',
            $kode >= 47 && $kode <= 53 => 'FEH2',
            $kode >= 58 && $kode <= 60 => 'FEH2',
            $kode === 83               => 'FEH2',
            $kode === 84               => 'FEH2',
            $kode >= 54 && $kode <= 57 => 'FEHM',
            $kode >= 61 && $kode <= 68 => 'FEH0',
            $kode >= 79 && $kode <= 82 => 'FEH0',
            default                    => null,
        };
    }

    /** Jumlahkan ekspresi SQL untuk bag 1..10. Template memakai %d (dua kali per slot). */
    private function sqlPerBag(string $template): string
    {
        return collect(range(1, 10))
            ->map(fn ($i) => sprintf($template, $i, $i))
            ->implode(' + ');
    }

    // =====================================================================
    // RINGKASAN, PER JENIS, TREN
    // =====================================================================

    private function formatLb($row): array
    {
        $kgDta = (float) ($row->kg_dta ?? 0);
        $kgDtaSelesai = (float) ($row->kg_dta_selesai ?? 0);
        $kgNetto = (float) ($row->kg_netto ?? 0);
        $totalRit = (int) ($row->total_rit ?? 0);
        $ritSelesai = (int) ($row->rit_selesai ?? 0);

        return [
            'totalRit'     => $totalRit,
            'ritSelesai'   => $ritSelesai,
            'ritLengkap'   => $totalRit > 0 && $ritSelesai === $totalRit,
            'kgDta'        => $this->r($kgDta),
            'ekorDta'      => (int) ($row->ekor_dta ?? 0),
            'kgNetto'      => $this->r($kgNetto),
            'ekorNetto'    => (int) ($row->ekor_netto ?? 0),
            'mati'         => (int) ($row->ayam_mati ?? 0),
            'kgUndersize'  => $this->r((float) ($row->kg_undersize ?? 0)),
            'kgDtaSelesai' => $this->r($kgDtaSelesai),
            'susutPct'     => $kgDtaSelesai > 0 ? $this->r(($kgDtaSelesai - $kgNetto) / $kgDtaSelesai * 100) : null,
        ];
    }

    private function buildSummary(Collection $rows, array $st): array
    {
        $withProd = $rows->filter(fn ($r) => $r['produksi'] !== null);
        $withFresh = $rows->filter(fn ($r) => $r['fresh'] !== null);
        $withSt = $rows->filter(fn ($r) => $r['serahTerima'] !== null);

        $kgDtaSelesai = (float) $rows->sum('lb.kgDtaSelesai');
        $kgNetto = (float) $rows->sum('lb.kgNetto');

        // Yield dihitung terhadap netto milik PO yang punya data tahap
        // tsb saja, supaya PO yang belum sampai tahap itu tidak
        // menurunkan angka yield secara semu.
        $nettoProd = (float) $withProd->sum('produksi.kgNetto');
        $nettoFresh = (float) $withFresh->sum('lb.kgNetto');
        $nettoSt = (float) $withSt->sum('lb.kgNetto');
        $stKg = (float) $withSt->sum('serahTerima.kg');
        $freshMain = (float) $withFresh->sum('fresh.qtyMain');

        $pct = fn (float $a, float $b) => $b > 0 ? $this->r($a / $b * 100) : null;

        return [
            'jumlahPo'        => $rows->count(),
            'jumlahPoTeco'    => $rows->where('teco', true)->count(),
            'jumlahPoLbLengkap' => $rows->filter(fn ($r) => $r['lb']['ritLengkap'])->count(),
            'lb' => [
                'totalRit'   => (int) $rows->sum('lb.totalRit'),
                'ritSelesai' => (int) $rows->sum('lb.ritSelesai'),
                'kgDta'      => $this->r((float) $rows->sum('lb.kgDta')),
                'ekorDta'    => (int) $rows->sum('lb.ekorDta'),
                'kgNetto'    => $this->r($kgNetto),
                'ekorNetto'  => (int) $rows->sum('lb.ekorNetto'),
                'mati'       => (int) $rows->sum('lb.mati'),
                'susutPct'   => $kgDtaSelesai > 0 ? $this->r(($kgDtaSelesai - $kgNetto) / $kgDtaSelesai * 100) : null,
            ],
            'produksi' => [
                'jumlahPo'       => $withProd->count(),
                'kgTitikNol'     => $this->r((float) $withProd->sum('produksi.kgTitikNol')),
                'kgFgBp'         => $this->r((float) $withProd->sum('produksi.kgFgBp')),
                'kgByProduct'    => $this->r((float) $withProd->sum('produksi.kgByProduct')),
                'totalHasil'     => $this->r((float) $withProd->sum('produksi.totalHasil')),
                'yieldTitikNol'  => $pct((float) $withProd->sum('produksi.kgTitikNol'), $nettoProd),
                'yieldFgBp'      => $pct((float) $withProd->sum('produksi.kgFgBp'), $nettoProd),
                'yieldByProduct' => $pct((float) $withProd->sum('produksi.kgByProduct'), $nettoProd),
            ],
            'fresh' => [
                'jumlahPo'     => $withFresh->count(),
                'qtyMain'      => $this->r($freshMain),
                'qtyByProduct' => $this->r((float) $withFresh->sum('fresh.qtyByProduct')),
                'qtyTotal'     => $this->r((float) $withFresh->sum('fresh.qtyTotal')),
                'yieldMain'    => $pct($freshMain, $nettoFresh),
            ],
            'serahTerima' => [
                'jumlahPo'      => $withSt->count(),
                'batch'         => (int) $withSt->sum('serahTerima.batch'),
                'bag'           => (int) $withSt->sum('serahTerima.bag'),
                'bagReject'     => (int) $withSt->sum('serahTerima.bagReject'),
                'kg'            => $this->r($stKg),
                'kgReject'      => $this->r((float) $withSt->sum('serahTerima.kgReject')),
                'yieldPct'      => $pct($stKg, $nettoSt),
                'ambiguBatch'   => $st['ambiguTotal']['batch'],
                'ambiguBag'     => $st['ambiguTotal']['bag'],
                'ambiguKg'      => $st['ambiguTotal']['kg'],
            ],
        ];
    }

    private function buildPerJenis(Collection $rows): Collection
    {
        return $rows->groupBy('jenisPo')->map(function (Collection $g, string $jenis) {
            return [
                'jenisPo'  => $jenis,
                'jumlahPo' => $g->count(),
                'kgDta'    => $this->r((float) $g->sum('lb.kgDta')),
                'kgNetto'  => $this->r((float) $g->sum('lb.kgNetto')),
                'kgFgBp'   => $this->r((float) $g->sum('produksi.kgFgBp')),
                'qtyFresh' => $this->r((float) $g->sum('fresh.qtyTotal')),
                'kgSerahTerima' => $this->r((float) $g->sum('serahTerima.kg')),
            ];
        })->values();
    }

    /** Tren harian: LB masuk (DTA & netto) vs hasil Serah Terima. */
    private function buildTrend(Collection $nomorList, array $stTrend): Collection
    {
        $lb = LbPenerimaan::query()
            ->whereIn('no_po', $nomorList)
            ->selectRaw("
                tanggal,
                SUM(kg_dta) as kg_dta,
                SUM(CASE WHEN status <> '".self::STATUS_BELUM_SELESAI."' THEN kg_netto ELSE 0 END) as kg_netto
            ")
            ->groupBy('tanggal')
            ->get()
            ->mapWithKeys(fn ($r) => [
                $r->tanggal->format('Y-m-d') => [
                    'kgDta'   => (float) $r->kg_dta,
                    'kgNetto' => (float) $r->kg_netto,
                ],
            ]);

        return $lb->keys()
            ->merge(array_keys($stTrend))
            ->unique()
            ->sort()
            ->values()
            ->map(fn (string $tgl) => [
                'tanggal'       => $tgl,
                'label'         => substr($tgl, 8, 2).'/'.substr($tgl, 5, 2),
                'kgDta'         => $this->r($lb[$tgl]['kgDta'] ?? 0),
                'kgNetto'       => $this->r($lb[$tgl]['kgNetto'] ?? 0),
                'kgSerahTerima' => $this->r($stTrend[$tgl] ?? 0),
            ]);
    }

    // =====================================================================
    // HELPER
    // =====================================================================

    /**
     * Rentang tanggal filter. Prioritas: ?bulan=YYYY-MM, lalu
     * ?dari=&sampai=, default bulan berjalan.
     *
     * @return array{0: string, 1: string}
     */
    private function resolveRange(Request $request): array
    {
        $bulan = $request->query('bulan');
        if (is_string($bulan) && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $bulan, $m)) {
            $start = now()->setDate((int) $m[1], (int) $m[2], 1)->startOfMonth();

            return [$start->format('Y-m-d'), $start->copy()->endOfMonth()->format('Y-m-d')];
        }

        $dari = $this->validDate($request->query('dari')) ?: now()->startOfMonth()->format('Y-m-d');
        $sampai = $this->validDate($request->query('sampai')) ?: now()->endOfMonth()->format('Y-m-d');

        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [$dari, $sampai];
    }

    private function validDate($v): ?string
    {
        if (is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $v;
        }

        return null;
    }

    private function r($n, int $dec = 2): float
    {
        return round((float) $n, $dec);
    }

    private function emptyPayload(string $dari, string $sampai, ?string $jenisPo): array
    {
        return [
            'dari'     => $dari,
            'sampai'   => $sampai,
            'jenisPo'  => $jenisPo,
            'summary'  => $this->buildSummary(collect(), [
                'ambiguTotal' => ['batch' => 0, 'bag' => 0, 'kg' => 0],
            ]),
            'perJenis' => [],
            'trend'    => [],
            'perPo'    => [],
        ];
    }
}