<?php

namespace App\Http\Controllers\Traceability;

use App\Http\Controllers\Controller;
use App\Models\Cell;
use App\Models\LbHanging;
use App\Models\LbPenerimaan;
use App\Models\OutboundFreshShipment;
use App\Models\OutboundShipment;
use App\Models\ProduksiFresh;
use App\Models\PurchaseOrder;
use App\Models\StockTransferBag;
use App\Models\UniformityRit;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Traceability - melacak produk yang sudah keluar (Outbound) sampai ke
 * bahan baku Live Birds. Terbuka tanpa login dan HANYA MEMBACA data.
 *
 * Alur Frozen:
 *   Outbound -> bag -> batch Serah Terima -> PO produksi
 *   (tanggal produksi + jenis PO produk) -> PO FEH0 -> rit LB.
 *
 * Alur Fresh:
 *   Outbound Fresh -> Produksi Fresh (sudah punya No PO) -> PO FEH0 -> rit LB.
 *
 * Asal ayam hanya bisa dilacak sampai level HARI (semua rit di PO FEH0),
 * bukan satu farm tertentu per bag.
 */
class TraceabilityController extends Controller
{
    /** PO jenis ini bisa 2 hari; ayamnya diambil dari tanggal PERTAMA. */
    private const JENIS_PO_DUA_HARI = ['FEH2', 'FEHM'];

    private const BATAS_HASIL_CARI = 50;

    /** Cache lookup PO selama 1 request. */
    private array $cachePo = [];

    public function index(): View
    {
        return view('traceability.index');
    }

    /**
     * Daftar pengiriman untuk dipilih.
     * Query: jenis=frozen|fresh, q (No DO / No PO / customer), tanggal.
     */
    public function search(Request $request): JsonResponse
    {
        $data = $request->validate([
            'jenis'   => ['required', 'in:frozen,fresh'],
            'q'       => ['nullable', 'string', 'max:150'],
            'tanggal' => ['nullable', 'date'],
        ]);

        $isFrozen = $data['jenis'] === 'frozen';
        $kolomNomor = $isFrozen ? 'no_do' : 'no_po';
        $query = $isFrozen ? OutboundShipment::query() : OutboundFreshShipment::query();

        $q = trim($data['q'] ?? '');
        if ($q !== '') {
            $query->where(function ($w) use ($q, $kolomNomor) {
                $w->where($kolomNomor, 'like', "%{$q}%")
                    ->orWhere('nama_customer', 'like', "%{$q}%");
            });
        }

        if (! empty($data['tanggal'])) {
            $query->whereDate('tanggal', $data['tanggal']);
        }

        $hasil = $query->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(self::BATAS_HASIL_CARI)
            ->get()
            ->map(fn ($s) => [
                'id'           => $s->id,
                'nomor'        => $s->{$kolomNomor},
                'tanggal'      => $this->formatTanggal($s->tanggal),
                'namaCustomer' => $s->nama_customer,
                'noPol'        => $s->no_pol,
            ]);

        return response()->json($hasil);
    }

    /**
     * Jejak lengkap 1 DO Frozen.
     */
    public function frozen(OutboundShipment $shipment): JsonResponse
    {
        $shipment->load([
            'checker',
            'cells.cell',
            'cells.bags.produk',
            'cells.bags.batch.produk',
            'cells.bags.batch.tallyProduksi',
            'cells.bags.batch.tallyGudang',
            'cells.bags.batch.adminGudang',
            'cells.bags.batch.supervisor',
        ]);

        $terlacak = collect();
        $tidakTerlacak = collect();

        foreach ($shipment->cells as $shipmentCell) {
            $kodeCell = $shipmentCell->cell->kode_cell ?? '-';

            // Cadangan nama produk untuk bag lama (1 cell = 1 produk).
            $namaCadangan = $shipmentCell->bags
                ->map(fn ($b) => $b->batch->produk->name ?? null)
                ->filter()
                ->first();

            foreach ($shipmentCell->bags as $bag) {
                $batch = $bag->batch;
                $alasan = null;

                if (! $batch) {
                    $alasan = $bag->batch_id || $bag->kode_produksi
                        ? 'Data batch Serah Terima sudah tidak ada'
                        : 'Stock Adjustment, tidak ada data produksi';
                } elseif (str_starts_with((string) $batch->kode_produksi, 'SALDO-')) {
                    $alasan = 'Saldo awal cell simpanan, tidak ada data produksi';
                }

                if ($alasan !== null) {
                    $tidakTerlacak->push([
                        'kodeCell'     => $kodeCell,
                        'kodeProduksi' => $bag->kode_produksi,
                        'namaProduk'   => $batch->produk->name ?? $bag->produk->name ?? $namaCadangan ?? '-',
                        'warna'        => $bag->warna,
                        'kg'           => (float) $bag->kg,
                        'alasan'       => $alasan,
                    ]);

                    continue;
                }

                $terlacak->push(['bag' => $bag, 'batch' => $batch, 'kodeCell' => $kodeCell]);
            }
        }

        $riwayatPindah = $this->riwayatPindah($terlacak);

        $produk = $terlacak
            ->groupBy(fn ($item) => $item['batch']->id)
            ->map(function (Collection $items) use ($riwayatPindah) {
                $batch = $items->first()['batch'];
                $tanggalProduksi = $this->isoTanggal($batch->tanggal_produksi);
                $jenisPo = $this->jenisPoDariKodeProduk($batch->produk->code ?? '');
                $po = $this->cariPoProduksi($tanggalProduksi, $jenisPo);

                return [
                    'kodeProduksi'     => $batch->kode_produksi,
                    'kodeProduk'       => $batch->produk->code ?? '-',
                    'namaProduk'       => $batch->produk->name ?? '-',
                    'tanggalProduksi'  => $this->formatTanggal($tanggalProduksi),
                    'noTrolly'         => $batch->no_trolly,
                    'poProduksi'       => $po?->nomor_po ?? '-',
                    'jenisPo'          => $po?->jenis_po ?? $jenisPo ?? '-',
                    'tallyProduksi'    => $batch->tallyProduksi->name ?? '-',
                    'tallyGudang'      => $batch->tallyGudang->name ?? '-',
                    'adminGudang'      => $batch->adminGudang->name ?? '-',
                    'supervisor'       => $batch->supervisor->name ?? '-',
                    'statusApproval'   => $batch->status_approval,
                    'jumlahBag'        => $items->count(),
                    'totalKg'          => round($items->sum(fn ($i) => (float) $i['bag']->kg), 2),
                    'bags'             => $items->map(fn ($i) => [
                        'nomorBag'      => $i['bag']->nomor_bag,
                        'kg'            => (float) $i['bag']->kg,
                        'cellKeluar'    => $i['kodeCell'],
                        'riwayatPindah' => $riwayatPindah[$batch->id.'-'.$i['bag']->nomor_bag] ?? [],
                    ])->sortBy('nomorBag')->values(),
                    'tanggalBahanBaku' => $this->tanggalBahanBaku($tanggalProduksi, $po),
                ];
            })
            ->values();

        return response()->json([
            'pengiriman'    => $this->formatPengiriman($shipment, $shipment->no_do),
            'produk'        => $produk,
            'tidakTerlacak' => $tidakTerlacak->values(),
            'bahanBaku'     => $this->bahanBaku($produk->pluck('tanggalBahanBaku')),
        ]);
    }

    /**
     * Jejak lengkap 1 dokumen Outbound Fresh.
     */
    public function fresh(OutboundFreshShipment $outboundFreshShipment): JsonResponse
    {
        $outboundFreshShipment->load(['checker', 'items']);

        $sumber = ProduksiFresh::with(['product:id,code,name', 'user:id,name'])
            ->whereIn('id', $outboundFreshShipment->items->pluck('produksi_fresh_id'))
            ->get()
            ->keyBy('id');

        $produk = $outboundFreshShipment->items->map(function ($item) use ($sumber, $outboundFreshShipment) {
            $produksi = $sumber->get($item->produksi_fresh_id);
            $noPo = $produksi->no_po ?? $outboundFreshShipment->no_po;

            // Baris pertama = tanggal paling awal (untuk PO 2 hari).
            $po = PurchaseOrder::where('nomor_po', $noPo)->orderBy('tanggal')->first();
            $tanggalPo = $po ? $this->isoTanggal($po->tanggal) : null;

            return [
                'kodeProduksi'     => $item->kode_produksi,
                'kodeProduk'       => $item->kode_produk ?? '-',
                'namaProduk'       => $item->nama_produk ?? '-',
                'qty'              => (float) $item->qty,
                'keterangan'       => $item->keterangan,
                'poProduksi'       => $noPo,
                'jenisPo'          => $po?->jenis_po ?? '-',
                'diinputOleh'      => $produksi?->user?->name ?? '-',
                'waktuInput'       => $produksi?->created_at?->format('d/m/Y H:i') ?? '-',
                'tanggalBahanBaku' => $this->tanggalBahanBaku($tanggalPo, $po),
            ];
        });

        return response()->json([
            'pengiriman'    => $this->formatPengiriman($outboundFreshShipment, $outboundFreshShipment->no_po),
            'produk'        => $produk->values(),
            'tidakTerlacak' => [],
            'bahanBaku'     => $this->bahanBaku($produk->pluck('tanggalBahanBaku')),
        ]);
    }

    private function formatPengiriman($shipment, ?string $nomor): array
    {
        return [
            'nomor'        => $nomor,
            'tanggal'      => $this->formatTanggal($shipment->tanggal),
            'namaCustomer' => $shipment->nama_customer,
            'jamMuat'      => $shipment->jam_muat,
            'noPol'        => $shipment->no_pol,
            'namaDriver'   => $shipment->nama_driver,
            'checker'      => $shipment->checker->name ?? '-',
        ];
    }

    /**
     * Riwayat pindah cell per bag, key "batchId-nomorBag".
     */
    private function riwayatPindah(Collection $terlacak): array
    {
        $riwayat = StockTransferBag::whereIn('batch_id', $terlacak->map(fn ($i) => $i['batch']->id)->unique())
            ->orderBy('id')
            ->get();

        if ($riwayat->isEmpty()) {
            return [];
        }

        $kodeCell = Cell::whereIn('id', $riwayat->pluck('from_cell_id')->merge($riwayat->pluck('to_cell_id'))->unique())
            ->pluck('kode_cell', 'id');

        return $riwayat
            ->groupBy(fn ($r) => $r->batch_id.'-'.$r->nomor_bag)
            ->map(fn (Collection $rows) => $rows->map(fn ($r) => [
                'dari'  => $kodeCell->get($r->from_cell_id, '-'),
                'ke'    => $kodeCell->get($r->to_cell_id, '-'),
                'waktu' => $r->transferred_at ? Carbon::parse($r->transferred_at)->format('d/m/Y H:i') : '-',
            ])->values()->all())
            ->all();
    }

    /**
     * PO produksi untuk 1 batch: tanggal + jenis PO. Kalau tidak ada,
     * coba PO FEHT di tanggal itu (sama seperti Rekap di Dashboard PPIC).
     */
    private function cariPoProduksi(?string $tanggal, ?string $jenisPo): ?PurchaseOrder
    {
        if (! $tanggal || ! $jenisPo) {
            return null;
        }

        return $this->poPadaTanggal($tanggal, $jenisPo)
            ?? $this->poPadaTanggal($tanggal, 'FEHT');
    }

    private function poPadaTanggal(string $tanggal, string $jenisPo): ?PurchaseOrder
    {
        $key = $tanggal.'|'.$jenisPo;

        if (! array_key_exists($key, $this->cachePo)) {
            $this->cachePo[$key] = PurchaseOrder::whereDate('tanggal', $tanggal)
                ->where('jenis_po', $jenisPo)
                ->first();
        }

        return $this->cachePo[$key];
    }

    /**
     * Tanggal PO FEH0 yang dipakai sebagai asal bahan baku (Y-m-d).
     * Untuk FEH2/FEHM 2 hari dipakai tanggal PERTAMA nomor PO tersebut.
     */
    private function tanggalBahanBaku(?string $tanggalProduksi, ?PurchaseOrder $po): ?string
    {
        if ($po && in_array($po->jenis_po, self::JENIS_PO_DUA_HARI, true)) {
            $pertama = PurchaseOrder::where('nomor_po', $po->nomor_po)->orderBy('tanggal')->first();

            return $this->isoTanggal($pertama->tanggal);
        }

        return $tanggalProduksi;
    }

    /**
     * Data bahan baku per tanggal: PO FEH0 -> rit penerimaan, hanging,
     * dan uniformity.
     */
    private function bahanBaku(Collection $daftarTanggal): array
    {
        return $daftarTanggal->filter()->unique()->sort()->values()->map(function (string $tanggal) {
            $po = $this->poPadaTanggal($tanggal, 'FEH0');

            $hasil = [
                'tanggal' => $this->formatTanggal($tanggal),
                'noPo'    => $po?->nomor_po ?? '-',
                'rits'    => [],
                'catatan' => null,
            ];

            if (! $po) {
                $hasil['catatan'] = 'PO FEH0 pada tanggal ini tidak ditemukan.';

                return $hasil;
            }

            $penerimaan = LbPenerimaan::where('no_po', $po->nomor_po)
                ->orderBy('tanggal')
                ->orderBy('no_rit')
                ->get();

            if ($penerimaan->isEmpty()) {
                $hasil['catatan'] = 'Belum ada data penerimaan Live Birds untuk PO ini.';

                return $hasil;
            }

            $hanging = LbHanging::where('no_po', $po->nomor_po)->get()->keyBy('no_rit');

            // Uniformity tidak punya No PO, dicocokkan lewat tanggal + No Rit.
            $uniformity = UniformityRit::whereIn('no_rit', $penerimaan->pluck('no_rit'))
                ->whereIn('tanggal', $penerimaan->map(fn ($p) => $this->isoTanggal($p->tanggal))->unique()->values())
                ->get()
                ->keyBy(fn ($u) => $this->isoTanggal($u->tanggal).'|'.$u->no_rit);

            $hasil['rits'] = $penerimaan->map(function ($p) use ($hanging, $uniformity) {
                $h = $hanging->get($p->no_rit);
                $u = $uniformity->get($this->isoTanggal($p->tanggal).'|'.$p->no_rit);

                return [
                    'noRit'      => $p->no_rit,
                    'tanggal'    => $this->formatTanggal($p->tanggal),
                    'jamDatang'  => $p->jam_kedatangan,
                    'farm'       => $p->farm ?: '-',
                    'area'       => $p->area,
                    'ekspedisi'  => $p->ekspedisi ?: '-',
                    'noPolisi'   => $p->no_polisi ?: '-',
                    'noDta'      => $p->no_dta ?: '-',
                    'noSppa'     => $p->no_sppa ?: '-',
                    'size'       => $p->size ?: '-',
                    'ekorDta'    => (int) $p->ekor_dta,
                    'kgDta'      => (float) $p->kg_dta,
                    'ekorNetto'  => (int) $p->ekor_netto,
                    'kgNetto'    => (float) $p->kg_netto,
                    'ayamMati'   => (int) $p->ayam_mati,
                    'hanging'    => $h ? [
                        'jamBongkar'    => $h->jam_bongkar,
                        'jamSelesai'    => $h->jam_selesai,
                        'totalDiterima' => (int) $h->total_diterima,
                        'tally'         => $h->nama_tally,
                        'foreman'       => $h->nama_foreman,
                    ] : null,
                    'uniformity' => $u ? [
                        'rerataAbw' => (float) $u->rerata_abw,
                        'undersize' => (float) $u->undersize_percent,
                        'sizeMasuk' => (float) $u->size_masuk_percent,
                        'oversize'  => (float) $u->oversize_percent,
                    ] : null,
                ];
            })->all();

            return $hasil;
        })->all();
    }

    /**
     * Salinan dari PpicDashboardController::mapKodeProdukKeJenisPo().
     * Kalau mapping di sana berubah, ubah juga di sini.
     */
    private function jenisPoDariKodeProduk(string $kodeProduk): ?string
    {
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

    private function isoTanggal($tanggal): ?string
    {
        return $tanggal ? Carbon::parse($tanggal)->format('Y-m-d') : null;
    }

    private function formatTanggal($tanggal): string
    {
        return $tanggal ? Carbon::parse($tanggal)->format('d/m/Y') : '-';
    }
}
