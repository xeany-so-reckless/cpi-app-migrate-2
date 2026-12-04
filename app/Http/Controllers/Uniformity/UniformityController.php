<?php

namespace App\Http\Controllers\Uniformity;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UniformityRit;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use App\Models\LbPenerimaan;
use App\Models\PurchaseOrder;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Chart\Axis;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UniformityController extends Controller
{
    /**
     * Halaman Dashboard + Input (tab). Menggantikan Index.html.
     */
    public function index(): View
    {
        return view('uniformity.index');
    }

    /**
     * Halaman Export & Rekap. Menggantikan Export.html.
     */
    public function exportPage(): View
    {
        return view('uniformity.export');
    }

    /**
     * Menggantikan getDashboardData() di code.gs.
     */
    public function data(): JsonResponse
    {
        $rits = UniformityRit::orderBy('tanggal')->orderBy('no_rit')->get();

        return response()->json($rits->map(fn (UniformityRit $r) => $this->formatRit($r)));
    }

    /**
     * Daftar No PO untuk dropdown pertama di form input Uniformity.
     * Sumbernya sama dengan dropdown "Nomor PO" di form Sebelum Bongkar
     * (LB Report): dari PurchaseOrder milik PPIC - BUKAN dari
     * LbPenerimaan, karena LbPenerimaan cuma berisi PO yang sudah ada
     * rit/bongkarnya. PO yang sudah TECO disembunyikan, konsisten
     * dengan perilaku dropdown LB Report.
     */
    public function poList(): JsonResponse
    {
        $data = PurchaseOrder::whereNull('teco_at')
            ->orderByDesc('tanggal')
            ->pluck('nomor_po');

        return response()->json($data);
    }

    /**
     * Menggantikan lookup DTA di code.gs.
     * Sekarang wajib menyertakan no_po (dipilih via dropdown di form)
     * supaya pencarian No Rit lebih presisi kalau ada No Rit yang
     * kebetulan sama di PO yang berbeda.
     */
    public function dtaByRit(Request $request): JsonResponse
    {
        $noPo  = $request->query('no_po');
        $noRit = $request->query('no_rit');

        if (!$noPo) {
            return response()->json(['message' => 'No PO wajib dipilih terlebih dahulu.'], 422);
        }
        if (!$noRit) {
            return response()->json(['message' => 'Nomor Rit wajib diisi.'], 422);
        }

        $data = LbPenerimaan::where('no_po', $noPo)
            ->where('no_rit', $noRit)
            ->latest('tanggal')
            ->first();

        if (!$data) {
            return response()->json([
                'message' => "Rit '{$noRit}' tidak ditemukan pada PO '{$noPo}'."
            ], 404);
        }

        return response()->json([
            'tanggal'  => \Carbon\Carbon::parse($data->tanggal)->format('Y-m-d'),
            'no_po'    => $data->no_po,
            'farm'     => $data->farm,
            'size'     => $data->size,
            'kg_dta'   => $data->kg_dta,
            'ekor_dta' => $data->ekor_dta,
        ]);
    }

    /**
     * Menggantikan getRekapData(jenis) di code.gs.
     * jenis: 'harian' atau 'bulanan'.
     */
    public function rekap(Request $request): JsonResponse
    {
        $jenis = $request->query('jenis', 'harian');
        $sqlFormat = $jenis === 'bulanan' ? '%Y-%m' : '%Y-%m-%d';

        $rows = DB::table('uniformity_rits')
            ->selectRaw("DATE_FORMAT(tanggal, '{$sqlFormat}') as periode, AVG(undersize_percent) as undersize, AVG(size_masuk_percent) as size_masuk, AVG(oversize_percent) as oversize")
            ->groupBy('periode')
            ->orderBy('periode')
            ->get();

        return response()->json($rows->map(fn ($row) => [
            'periode'   => $row->periode,
            'undersize' => round((float) $row->undersize, 1),
            'sizeMasuk' => round((float) $row->size_masuk, 1),
            'oversize'  => round((float) $row->oversize, 1),
        ]));
    }

    /**
     * BARU: Export raw data Uniformity ke file Excel (.xlsx) asli
     * menggunakan PhpSpreadsheet - bukan CSV yang di-rename, jadi
     * langsung terbuka tanpa warning dan sudah rapi per kolom.
     *
     * Filter (opsional, query string):
     * - tanggal=YYYY-MM-DD  -> export data pada tanggal itu saja
     * - bulan=YYYY-MM       -> export data sepanjang bulan itu (ikut
     *                          filter "Periode Bulan" yang ada di dashboard)
     * - tanpa filter        -> export semua data yang ada
     *
     * Kalau dua-duanya dikirim, "tanggal" yang menang (lebih spesifik).
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $tanggal = $request->query('tanggal');
        $bulan   = $request->query('bulan');

        $query = UniformityRit::orderBy('tanggal')->orderBy('no_rit');

        $namaFile = 'uniformity-raw.xlsx';

        if ($tanggal) {
            $query->whereDate('tanggal', $tanggal);
            $namaFile = "uniformity-raw-{$tanggal}.xlsx";
        } elseif ($bulan) {
            $query->whereYear('tanggal', substr($bulan, 0, 4))
                  ->whereMonth('tanggal', substr($bulan, 5, 2));
            $namaFile = "uniformity-raw-{$bulan}.xlsx";
        }

        $rits = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Uniformity Raw');

        $headers = [
            'Tanggal', 'No Rit', 'Asal Kandang', 'Ekspedisi', 'Size Min', 'Size Max',
            'Kg DTA', 'Ekor DTA', 'Rerata ABW', 'Rata-rata RPA', 'Jumlah Sample',
            'Undersize (%)', 'Size Masuk (%)', 'Oversize (%)',
        ];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:N1')->getFont()->setBold(true);

        $baris = 2;
        foreach ($rits as $r) {
            // Ambil data dari Sebelum/Setelah Bongkar (tabel lb_penerimaan)
            // untuk kolom Ekspedisi & Rata-rata RPA. Dicocokkan lewat
            // tanggal + no_rit, sama seperti join di LbReportController.
            $penerimaan = LbPenerimaan::where('tanggal', $r->tanggal->format('Y-m-d'))
                ->where('no_rit', $r->no_rit)
                ->first();

            $ekspedisi = $penerimaan->ekspedisi ?? '-';

            $rataRataRpa = ($penerimaan && $penerimaan->ekor_netto > 0)
                ? round($penerimaan->kg_netto / $penerimaan->ekor_netto, 3)
                : 0;

            $sheet->fromArray([
                $r->tanggal->format('Y-m-d'),
                $r->no_rit,
                $r->asal_kandang,
                $ekspedisi,
                (float) $r->size_min,
                (float) $r->size_max,
                (float) $r->kg_dta,
                (int) $r->ekor_dta,
                (float) $r->rerata_abw,
                $rataRataRpa,
                (int) $r->jumlah_sample,
                (float) $r->undersize_percent / 100,
                (float) $r->size_masuk_percent / 100,
                (float) $r->oversize_percent / 100,
            ], null, "A{$baris}");
            $baris++;
        }

        foreach (range('A', 'N') as $kolom) {
            $sheet->getColumnDimension($kolom)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Export sample per rit ke Excel (.xlsx) dengan 4 sheet:
     *  1. Ringkasan          - rata-rata, SD, CV, Uniformity +-10%, Min, Max, n (rumus Excel)
     *  2. Kurva Lonceng      - grafik per rit (batang = jumlah sampel per kelas 0,05;
     *                          garis = kurva normal), 3 grafik per baris
     *  3. Data Kurva         - tabel kelas 0,05 + jumlah sampel + kurva normal (rumus Excel)
     *  4. Uniformity Samples - data mentah: Tanggal, No Rit, Asal Kandang, Sample 1..N
     *
     * Semua angka di sheet 1 & 3 berupa RUMUS yang menunjuk ke sheet 4,
     * jadi kalau ada sample yang dikoreksi di Excel, kurvanya ikut berubah.
     */
    public function exportSamplesExcel(Request $request): StreamedResponse
    {
        $tanggal = $request->query('tanggal');
        $bulan   = $request->query('bulan');

        $query = UniformityRit::with(['samples' => function ($q) {
            $q->orderBy('sample_index');
        }])->orderBy('tanggal')->orderBy('no_rit');

        $namaFile = 'uniformity-samples.xlsx';
        $labelPeriode = 'Semua Data';

        if ($tanggal) {
            $query->whereDate('tanggal', $tanggal);
            $namaFile = "uniformity-samples-{$tanggal}.xlsx";
            $labelPeriode = $tanggal;
        } elseif ($bulan) {
            $query->whereYear('tanggal', substr($bulan, 0, 4))
                  ->whereMonth('tanggal', substr($bulan, 5, 2));
            $namaFile = "uniformity-samples-{$bulan}.xlsx";
            $labelPeriode = $bulan;
        }

        $data = $query->get()->map(fn ($r) => [
            'tanggal'      => $r->tanggal->format('Y-m-d'),
            'no_rit'       => $r->no_rit,
            'asal_kandang' => $r->asal_kandang,
            'samples'      => $r->samples->pluck('berat')->map(fn ($b) => (float) $b)->values()->all(),
        ])->all();

        $spreadsheet = $this->bangunWorkbookSamples($data, $labelPeriode);

        $writer = new Xlsx($spreadsheet);
        $writer->setIncludeCharts(true);

        // Hitung nilai rumus di server supaya angka & grafik langsung tampil
        // (termasuk di Protected View / preview). Prosesnya ~0,5 detik per rit,
        // jadi untuk export besar dilewati: Excel menghitung sendiri saat file
        // dibuka (fullCalcOnLoad), hasilnya sama.
        @set_time_limit(180);
        $writer->setPreCalculateFormulas(count($data) <= 30);

        // Simpan ke file sementara dulu supaya XML grafiknya bisa dirapikan
        // (lebar batang, jarak label) sebelum dikirim ke browser.
        $tmp = tempnam(sys_get_temp_dir(), 'unif');
        $writer->save($tmp);
        $this->rapikanChartXlsx($tmp);

        return response()->streamDownload(function () use ($tmp) {
            readfile($tmp);
            @unlink($tmp);
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Data sample semua rit pada periode terpilih dalam SATU request,
     * dipakai Lembar C (kurva lonceng) di PDF rekap.
     * Filter sama dengan export Excel: tanggal=YYYY-MM-DD / bulan=YYYY-MM /
     * tanpa filter = semua. "tanggal" menang kalau dua-duanya dikirim.
     */
    public function samplesBulk(Request $request): JsonResponse
    {
        $tanggal = $request->query('tanggal');
        $bulan   = $request->query('bulan');

        $query = UniformityRit::with(['samples' => function ($q) {
            $q->orderBy('sample_index');
        }])->orderBy('tanggal')->orderBy('no_rit');

        if ($tanggal) {
            $query->whereDate('tanggal', $tanggal);
        } elseif ($bulan) {
            $query->whereYear('tanggal', substr($bulan, 0, 4))
                  ->whereMonth('tanggal', substr($bulan, 5, 2));
        }

        $data = $query->get()->map(fn (UniformityRit $r) => [
            'tanggal'      => $r->tanggal->format('Y-m-d'),
            'noRit'        => $r->no_rit,
            'asalKandang'  => $r->asal_kandang,
            'sizeMin'      => (float) $r->size_min,
            'sizeMax'      => (float) $r->size_max,
            'jumlahSample' => (int) $r->jumlah_sample,
            'undersize'    => (float) $r->undersize_percent,
            'sizeMasuk'    => (float) $r->size_masuk_percent,
            'oversize'     => (float) $r->oversize_percent,
            'samples'      => $r->samples->pluck('berat')->map(fn ($b) => (float) $b)->values(),
        ]);

        return response()->json($data);
    }

    /**
     * Menggantikan pengecekan PIN_OTORISASI di JS lama.
     * Sekarang divalidasi server-side, PIN tidak lagi kelihatan di kode
     * yang dikirim ke browser.
     *
     * Catatan: modul ini pakai PIN bersama (bukan login per-orang), jadi
     * log-nya tidak bisa mencatat siapa persisnya - cuma catat kejadian
     * "PIN berhasil diverifikasi" + IP address, sesuai batasan desainnya.
     */
    public function verifyPin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pin' => ['required', 'string'],
        ]);

        $valid = hash_equals((string) config('uniformity.input_pin'), $data['pin']);

        if ($valid) {
            ActivityLogger::log('uniformity', 'verify', 'PIN akses form Input Uniformity berhasil diverifikasi');
        }

        return response()->json(['valid' => $valid]);
    }

    /**
     * Menggantikan simpanDataAplikasi() di code.gs.
     * Client mengirim 1 rit per request (mengikuti pola "antrean sementara"
     * yang dikirim satu-satu secara berurutan di kode lama).
     *
     * Catatan: sama seperti verifyPin(), modul ini tidak punya login
     * per-orang, jadi log tidak menyertakan identitas user - cuma catat
     * No Rit yang disimpan.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal'      => ['required', 'date'],
            'no_rit'       => ['required', 'string', 'max:50'],
            'asal_kandang' => ['required', 'string'],
            'size_min'     => ['required', 'numeric', 'min:0'],
            'size_max'     => ['required', 'numeric', 'min:0'],
            'kg_dta'       => ['required', 'numeric', 'min:0'],
            'ekor_dta'     => ['required', 'integer', 'min:0'],
            'samples'      => ['required', 'array', 'min:1', 'max:200'],
            'samples.*'    => ['numeric', 'min:0'],
        ]);

        $noRit = strtoupper(trim($data['no_rit']));

        $duplikat = UniformityRit::where('tanggal', $data['tanggal'])
            ->where('no_rit', $noRit)
            ->exists();

        if ($duplikat) {
            return response()->json([
                'status'  => 'error',
                'message' => "No Rit '{$noRit}' sudah pernah didaftarkan pada tanggal {$data['tanggal']}!",
            ], 422);
        }

        $rit = UniformityRit::create([
            'tanggal'      => $data['tanggal'],
            'no_rit'       => $noRit,
            'asal_kandang' => strtoupper(trim($data['asal_kandang'])),
            'size_min'     => $data['size_min'],
            'size_max'     => $data['size_max'],
            'kg_dta'       => $data['kg_dta'],
            'ekor_dta'     => $data['ekor_dta'],
        ]);

        foreach (array_values($data['samples']) as $index => $berat) {
            $rit->samples()->create([
                'sample_index' => $index + 1,
                'berat'        => $berat,
            ]);
        }

        $rit->recalculateFromSamples();
        $rit->save();

        ActivityLogger::log('uniformity', 'create', "Data Rit {$rit->no_rit} (tanggal {$data['tanggal']}) berhasil disimpan di Uniformity");

        return response()->json([
            'status'  => 'success',
            'message' => "Data Rit {$rit->no_rit} berhasil disimpan!",
        ]);
    }

    /**
     * Daftar berat sample satu rit (urut sample_index), dipakai modal
     * Detail kurva lonceng di dashboard. Rit dicari lewat tanggal + no_rit
     * (kombinasi ini sudah dijamin unik oleh pengecekan di store()).
     */
    public function samples(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'no_rit'  => ['required', 'string'],
        ]);

        $rit = UniformityRit::whereDate('tanggal', $data['tanggal'])
            ->where('no_rit', $data['no_rit'])
            ->first();

        if (! $rit) {
            return response()->json(['message' => 'Data rit tidak ditemukan.'], 404);
        }

        $samples = $rit->samples()
            ->orderBy('sample_index')
            ->pluck('berat')
            ->map(fn ($b) => (float) $b)
            ->values();

        return response()->json(['samples' => $samples]);
    }

    /**
     * Menggantikan pengecekan daftarOtorisasi (array APP01-05 hardcode)
     * di Export.html. Reuse user role 'foreman' yang sudah ada di Tally Pro.
     */
    public function verifySignature(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'employee_code' => ['required', 'string'],
            'password'      => ['required', 'string'],
        ]);

        $employeeCode = strtoupper(trim($credentials['employee_code']));
        $user = User::where('employee_code', $employeeCode)->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password) || ! $user->hasAnyRole(['foreman'])) {
            return response()->json([
                'valid'   => false,
                'message' => 'ID atau Password salah, atau tidak memiliki wewenang approve!',
            ], 422);
        }

        ActivityLogger::log(
            'uniformity',
            'sign',
            "{$user->employee_code} ({$user->name}) tanda tangan laporan Export Uniformity",
            $user
        );

        return response()->json([
            'valid' => true,
            'name'  => $user->name,
        ]);
    }

    private function formatRit(UniformityRit $r): array
    {
        return [
            'tanggal'      => $r->tanggal->format('Y-m-d'),
            'noRit'        => $r->no_rit,
            'asalKandang'  => $r->asal_kandang,
            'sizeMin'      => (float) $r->size_min,
            'sizeMax'      => (float) $r->size_max,
            'kgDta'        => (float) $r->kg_dta,
            'ekorDta'      => (int) $r->ekor_dta,
            'rerataAbw'    => (float) $r->rerata_abw,
            'jumlahSample' => $r->jumlah_sample,
            'undersize'    => (float) $r->undersize_percent,
            'sizeMasuk'    => (float) $r->size_masuk_percent,
            'oversize'     => (float) $r->oversize_percent,
        ];
    }

    // =====================================================================
    // EXPORT SAMPLES EXCEL (helper)
    // =====================================================================

    private const KURVA_STEP = 0.05;

    /**
     * Bangun workbook 4 sheet. $rits = array of
     * ['tanggal','no_rit','asal_kandang','samples' => float[]].
     */
    private function bangunWorkbookSamples(array $rits, string $labelPeriode): Spreadsheet
    {
        // Rit tanpa sample tidak bisa dihitung (rumus jadi #DIV/0!), lewati.
        $rits = array_values(array_filter($rits, fn ($r) => count($r['samples']) > 0));
        $jumlahRit = count($rits);

        $maxSample = 0;
        $semua = [];
        foreach ($rits as $r) {
            $maxSample = max($maxSample, count($r['samples']));
            foreach ($r['samples'] as $v) {
                $semua[] = $v;
            }
        }
        $maxSample = max($maxSample, 1);

        $kolomSampleAkhir = Coordinate::stringFromColumnIndex(3 + $maxSample); // D = kolom ke-4
        $rngSampel = fn (int $baris) => "'Uniformity Samples'!\$D{$baris}:\${$kolomSampleAkhir}{$baris}";
        $rngSampelAbs = fn (int $baris) => "'Uniformity Samples'!\$D\${$baris}:\${$kolomSampleAkhir}\${$baris}";

        // Grid kelas dipakai bersama semua rit (rentang = seluruh data yang di-export)
        $step = self::KURVA_STEP;
        if (count($semua) > 0) {
            $awal = round(floor(min($semua) / $step + 1e-9) * $step - $step, 2);
            $akhir = round(ceil(max($semua) / $step - 1e-9) * $step + $step, 2);
        } else {
            $awal = 0.6;
            $akhir = 0.65;
        }
        $jumlahKelas = max(1, (int) round(($akhir - $awal) / $step));

        $spreadsheet = new Spreadsheet();
        $wsRingkas = $spreadsheet->getActiveSheet();
        $wsRingkas->setTitle('Ringkasan');
        $wsKurva = $spreadsheet->createSheet();
        $wsKurva->setTitle('Kurva Lonceng');
        $wsData = $spreadsheet->createSheet();
        $wsData->setTitle('Data Kurva');
        $wsSample = $spreadsheet->createSheet();
        $wsSample->setTitle('Uniformity Samples');

        $headerStyle = [
            'font' => ['name' => 'Arial', 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
        ];

        // ---------- Sheet 4: Uniformity Samples (data mentah) ----------
        $headers = ['Tanggal', 'No Rit', 'Asal Kandang'];
        for ($i = 1; $i <= $maxSample; $i++) {
            $headers[] = "Sample {$i}";
        }
        $wsSample->fromArray($headers, null, 'A1');
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $wsSample->getStyle("A1:{$lastCol}1")->getFont()->setName('Arial')->setBold(true);

        foreach ($rits as $i => $r) {
            $baris = $i + 2;
            $row = [$r['tanggal'], $r['no_rit'], $r['asal_kandang']];
            for ($k = 0; $k < $maxSample; $k++) {
                $row[] = $r['samples'][$k] ?? null;
            }
            $wsSample->fromArray($row, null, "A{$baris}");
        }
        foreach (range(1, count($headers)) as $colIndex) {
            $wsSample->getColumnDimension(Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
        }

        // ---------- Sheet 1: Ringkasan ----------
        $wsRingkas->fromArray([
            'Tanggal', 'No Rit', 'Asal Kandang', 'Rata-rata', 'SD', 'CV (%)',
            'Uniformity ±10% (%)', 'Min', 'Max', 'n',
        ], null, 'A1');
        $wsRingkas->getStyle('A1:J1')->applyFromArray($headerStyle);
        $wsRingkas->getStyle('A1:J1')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
        $wsRingkas->getRowDimension(1)->setRowHeight(32);

        foreach ($rits as $i => $r) {
            $b = $i + 2;
            $rng = $rngSampel($b);
            $wsRingkas->setCellValue("A{$b}", "='Uniformity Samples'!A{$b}");
            $wsRingkas->setCellValue("B{$b}", "='Uniformity Samples'!B{$b}");
            $wsRingkas->setCellValue("C{$b}", "='Uniformity Samples'!C{$b}");
            $wsRingkas->setCellValue("D{$b}", "=AVERAGE({$rng})");
            $wsRingkas->setCellValue("E{$b}", "=STDEV({$rng})");
            $wsRingkas->setCellValue("F{$b}", "=E{$b}/D{$b}*100");
            $wsRingkas->setCellValue("G{$b}", "=COUNTIFS({$rng},\">=\"&D{$b}*0.9,{$rng},\"<=\"&D{$b}*1.1)/J{$b}*100");
            $wsRingkas->setCellValue("H{$b}", "=MIN({$rng})");
            $wsRingkas->setCellValue("I{$b}", "=MAX({$rng})");
            $wsRingkas->setCellValue("J{$b}", "=COUNT({$rng})");
        }
        $barisTerakhir = max(2, $jumlahRit + 1);
        $wsRingkas->getStyle("A2:J{$barisTerakhir}")->getFont()->setName('Arial');
        $wsRingkas->getStyle("D2:E{$barisTerakhir}")->getNumberFormat()->setFormatCode('0.000');
        $wsRingkas->getStyle("F2:G{$barisTerakhir}")->getNumberFormat()->setFormatCode('0.0');
        $wsRingkas->getStyle("H2:I{$barisTerakhir}")->getNumberFormat()->setFormatCode('0.00');
        foreach (['A' => 12, 'B' => 9, 'C' => 22, 'D' => 11, 'E' => 9, 'F' => 9, 'G' => 14, 'H' => 8, 'I' => 8, 'J' => 6] as $kol => $w) {
            $wsRingkas->getColumnDimension($kol)->setWidth($w);
        }

        $bNote = $barisTerakhir + 2;
        $wsRingkas->setCellValue("A{$bNote}", 'Keterangan:');
        $wsRingkas->getStyle("A{$bNote}")->getFont()->setName('Arial')->setBold(true)->setItalic(true);
        $notes = [
            'Rata-rata = rata-rata seluruh sampel tiap rit. SD = standar deviasi sampel. CV (%) = SD / rata-rata x 100 (makin kecil makin seragam).',
            'Uniformity ±10% = persentase sampel yang nilainya berada dalam rentang rata-rata ±10% (makin besar makin seragam).',
            "Sheet 'Data Kurva' memakai kelas 0,05 mulai " . number_format($awal, 2, ',', '') . ' (angka biru, bisa diubah). Kurva = distribusi normal dari rata-rata dan SD tiap rit.',
        ];
        foreach ($notes as $k => $teks) {
            $bb = $bNote + 1 + $k;
            $wsRingkas->setCellValue("A{$bb}", $teks);
            $wsRingkas->getStyle("A{$bb}")->getFont()->setName('Arial')->setItalic(true);
        }

        // ---------- Sheet 3: Data Kurva ----------
        $wsData->setCellValue('A1', 'Batas bawah');
        $wsData->setCellValue('B1', 'Batas atas');
        $wsData->setCellValue('C1', 'Titik tengah');
        foreach ($rits as $k => $r) {
            $kolJumlah = Coordinate::stringFromColumnIndex(4 + 2 * $k);
            $kolNormal = Coordinate::stringFromColumnIndex(5 + 2 * $k);
            $wsData->setCellValue("{$kolJumlah}1", "{$r['no_rit']} jumlah sampel");
            $wsData->setCellValue("{$kolNormal}1", "{$r['no_rit']} kurva normal");
        }
        $kolDataAkhir = Coordinate::stringFromColumnIndex(max(5, 3 + 2 * $jumlahRit));
        $wsData->getStyle("A1:{$kolDataAkhir}1")->applyFromArray($headerStyle);
        $wsData->getStyle("D1:{$kolDataAkhir}1")->getAlignment()->setWrapText(true);
        $wsData->getRowDimension(1)->setRowHeight(32);

        $barisKelasAkhir = $jumlahKelas + 1;
        for ($j = 0; $j < $jumlahKelas; $j++) {
            $b = $j + 2;
            if ($j === 0) {
                $wsData->setCellValue("A{$b}", $awal); // input (biru), bisa diubah
            } else {
                $wsData->setCellValue("A{$b}", '=B' . ($b - 1));
            }
            $wsData->setCellValue("B{$b}", "=A{$b}+{$step}");
            $wsData->setCellValue("C{$b}", "=(A{$b}+B{$b})/2");

            foreach ($rits as $k => $r) {
                $rr = $k + 2; // baris rit di Ringkasan & Uniformity Samples
                $kolJumlah = Coordinate::stringFromColumnIndex(4 + 2 * $k);
                $kolNormal = Coordinate::stringFromColumnIndex(5 + 2 * $k);
                $rngAbs = $rngSampelAbs($rr);
                $wsData->setCellValue(
                    "{$kolJumlah}{$b}",
                    "=COUNTIFS({$rngAbs},\">=\"&\$A{$b},{$rngAbs},\"<\"&\$B{$b})"
                );
                $wsData->setCellValue(
                    "{$kolNormal}{$b}",
                    "=NORMDIST(\$C{$b},Ringkasan!\$D\${$rr},Ringkasan!\$E\${$rr},FALSE)*Ringkasan!\$J\${$rr}*(\$B{$b}-\$A{$b})"
                );
            }
        }
        $wsData->getStyle("A2:{$kolDataAkhir}{$barisKelasAkhir}")->getFont()->setName('Arial');
        $wsData->getStyle('A2')->getFont()->getColor()->setRGB('0000FF');
        $wsData->getStyle("A2:B{$barisKelasAkhir}")->getNumberFormat()->setFormatCode('0.00');
        $wsData->getStyle("C2:C{$barisKelasAkhir}")->getNumberFormat()->setFormatCode('0.000');
        for ($k = 0; $k < $jumlahRit; $k++) {
            $kolNormal = Coordinate::stringFromColumnIndex(5 + 2 * $k);
            $wsData->getStyle("{$kolNormal}2:{$kolNormal}{$barisKelasAkhir}")->getNumberFormat()->setFormatCode('0.0');
        }
        foreach (range(1, max(5, 3 + 2 * $jumlahRit)) as $ci) {
            $wsData->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setWidth(12);
        }
        $wsData->freezePane('D2');

        // ---------- Sheet 2: Kurva Lonceng ----------
        $wsKurva->setCellValue('A1', "Kurva Lonceng Uniformity - {$labelPeriode}");
        $wsKurva->getStyle('A1')->getFont()->setName('Arial')->setBold(true)->setSize(14);
        $wsKurva->setCellValue('A2', 'Batang = jumlah sampel per kelas 0,05. Garis = kurva normal. Lonceng sempit dan tinggi = seragam.');
        $wsKurva->getStyle('A2')->getFont()->setName('Arial')->setItalic(true);

        foreach ($rits as $k => $r) {
            $kolJumlah = Coordinate::stringFromColumnIndex(4 + 2 * $k);
            $kolNormal = Coordinate::stringFromColumnIndex(5 + 2 * $k);
            $chart = $this->buatChartKurva(
                "kurva_" . ($k + 1),
                "{$r['no_rit']} - {$r['asal_kandang']}",
                $kolJumlah,
                $kolNormal,
                $barisKelasAkhir,
                $jumlahKelas
            );

            // 3 grafik per baris, tiap 17 baris (sama dengan contoh manager)
            $grid = intdiv($k, 3);
            $posisi = $k % 3;
            $kolMulai = $posisi * 10;
            $barisMulai = 4 + $grid * 17;
            $chart->setTopLeftPosition(Coordinate::stringFromColumnIndex($kolMulai + 1) . $barisMulai);
            $chart->setBottomRightPosition(
                Coordinate::stringFromColumnIndex($kolMulai + 10) . ($barisMulai + 15),
                10
            );
            $wsKurva->addChart($chart);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Satu grafik: batang biru muda (jumlah sampel per kelas) + garis merah
     * halus (kurva normal), legend di bawah, judul sumbu "Nilai sampel" /
     * "Jumlah sampel". Data diambil dari sheet 'Data Kurva'.
     */
    private function buatChartKurva(string $nama, string $judul, string $kolJumlah, string $kolNormal, int $barisAkhir, int $jumlahKelas): Chart
    {
        $ref = "'Data Kurva'!";

        $kategori = [new DataSeriesValues(
            DataSeriesValues::DATASERIES_TYPE_NUMBER, "{$ref}\$C\$2:\$C\${$barisAkhir}", '0.00', $jumlahKelas
        )];

        // Batang
        $namaBatang = [new DataSeriesValues(
            DataSeriesValues::DATASERIES_TYPE_STRING, "{$ref}\${$kolJumlah}\$1", null, 1
        )];
        $nilaiBatang = new DataSeriesValues(
            DataSeriesValues::DATASERIES_TYPE_NUMBER, "{$ref}\${$kolJumlah}\$2:\${$kolJumlah}\${$barisAkhir}", null, $jumlahKelas
        );
        if (method_exists($nilaiBatang, 'setFillColor')) {
            $nilaiBatang->setFillColor('9DC3E6');
        }
        $seriBatang = new DataSeries(
            DataSeries::TYPE_BARCHART,
            DataSeries::GROUPING_CLUSTERED,
            [0],
            $namaBatang,
            $kategori,
            [$nilaiBatang]
        );
        $seriBatang->setPlotDirection(DataSeries::DIRECTION_COL);

        // Garis kurva normal
        $namaGaris = [new DataSeriesValues(
            DataSeriesValues::DATASERIES_TYPE_STRING, "{$ref}\${$kolNormal}\$1", null, 1
        )];
        $nilaiGaris = new DataSeriesValues(
            DataSeriesValues::DATASERIES_TYPE_NUMBER, "{$ref}\${$kolNormal}\$2:\${$kolNormal}\${$barisAkhir}", null, $jumlahKelas
        );
        if (method_exists($nilaiGaris, 'setLineColorProperties')) {
            $nilaiGaris->setLineColorProperties('C00000', null, 'srgbClr');
        }
        if (method_exists($nilaiGaris, 'setLineStyleProperties')) {
            $nilaiGaris->setLineStyleProperties(1.75);
        }
        if (method_exists($nilaiGaris, 'setSmoothLine')) {
            $nilaiGaris->setSmoothLine(true);
        }
        if (method_exists($nilaiGaris, 'setPointMarker')) {
            $nilaiGaris->setPointMarker('none');
        }
        $seriGaris = new DataSeries(
            DataSeries::TYPE_LINECHART,
            DataSeries::GROUPING_STANDARD,
            [1],
            $namaGaris,
            [new DataSeriesValues(
                DataSeriesValues::DATASERIES_TYPE_NUMBER, "{$ref}\$C\$2:\$C\${$barisAkhir}", '0.00', $jumlahKelas
            )],
            [$nilaiGaris]
        );
        if (method_exists($seriGaris, 'setSmoothLine')) {
            $seriGaris->setSmoothLine(true);
        }

        $xAxis = new Axis();
        $xAxis->setAxisNumberProperties('0.00');

        return new Chart(
            $nama,
            new Title($judul),
            new Legend(Legend::POSITION_BOTTOM, null, false),
            new PlotArea(null, [$seriBatang, $seriGaris]),
            true,
            DataSeries::EMPTY_AS_GAP,
            new Title('Nilai sampel'),
            new Title('Jumlah sampel'),
            $xAxis
        );
    }

    /**
     * Rapikan XML grafik hasil PhpSpreadsheet supaya mirip contoh:
     * batang rapat (gapWidth 10) dan label sumbu-X ditampilkan selang-seling.
     * Kalau elemennya tidak ketemu (beda versi library), file dibiarkan apa adanya.
     */
    private function rapikanChartXlsx(string $path): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return;
        }

        // Paksa Excel menghitung ulang semua rumus saat file dibuka
        $wb = $zip->getFromName('xl/workbook.xml');
        if ($wb !== false && strpos($wb, 'fullCalcOnLoad="0"') !== false) {
            $zip->addFromString('xl/workbook.xml', str_replace('fullCalcOnLoad="0"', 'fullCalcOnLoad="1"', $wb));
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = $zip->getNameIndex($i);
            if (! preg_match('#^xl/charts/chart\d+\.xml$#', $nama)) {
                continue;
            }
            $xml = $zip->getFromIndex($i);
            if ($xml === false) {
                continue;
            }

            $baru = preg_replace('#<c:gapWidth val="\d+"\s*/>#', '<c:gapWidth val="10"/>', $xml);

            // label sumbu-X selang-seling (urutan skema: lblOffset -> tickLblSkip)
            if (strpos($baru, 'tickLblSkip') === false) {
                $baru = preg_replace(
                    '#(<c:catAx>.*?<c:lblOffset val="\d+"\s*/>)#s',
                    '$1<c:tickLblSkip val="2"/>',
                    $baru,
                    1
                );
            }

            if ($baru !== null && $baru !== $xml) {
                $zip->addFromString($nama, $baru);
            }
        }

        $zip->close();
    }

}