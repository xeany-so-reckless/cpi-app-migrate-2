<?php

namespace App\Http\Controllers\ProductionInsight;

use App\Http\Controllers\Controller;
use App\Models\LbPenerimaan;
use App\Models\ProduksiHarian;
use App\Models\ProductionClearance;
use App\Models\ProductionClearanceClosing;
use App\Models\PurchaseOrder;
use App\Models\SerahTerimaBatch;
use App\Models\TallyEntry;
use App\Models\UniformityRit;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * PRODUCTION CLEARANCE RECORD (FM-PROD-017) di dalam Production Insight.
 *
 * Satu form per TANGGAL PRODUKSI. Data otomatis ditarik dari modul lain
 * (LB, Uniformity, Produksi Fresh, Tally Pro, Serah Terima, Dashboard
 * Produksi Bulanan); sisanya diketik manual oleh QC/foreman.
 *
 * - Melihat dan mengetik isian: terbuka tanpa login (sama seperti
 *   Production Insight), dijaga oleh nomor versi supaya dua orang tidak
 *   saling menimpa.
 * - Closing Dirty / Clean / SPV dan pembukaan kembali: wajib ID + password
 *   dengan role sesuai config/production-clearance.php. Setiap closing
 *   dibekukan (snapshot) dan dicatat di riwayat append-only.
 * - Pemetaan kode produk ke baris form ada di config, bukan di sini.
 */
class ProductionClearanceController extends Controller
{
    private const STATUS_BELUM_SELESAI = 'Proses Bongkar';
    private const STATUS_REJECT = 'TOLAK (REJECT)';

    public function index(): View
    {
        return view('production-insight.production-clearance');
    }

    // =====================================================================
    // DATA FORM
    // =====================================================================

    /**
     * GET /insight/clearance/data?tanggal=YYYY-MM-DD
     * Isian tersimpan + data otomatis + status closing + riwayat form ini.
     * Bagian yang sudah closing memakai snapshot (angka beku), bagian
     * yang belum memakai data langsung.
     */
    public function data(Request $request): JsonResponse
    {
        $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']]);
        $tanggal = $request->input('tanggal') ?: now()->format('Y-m-d');

        $c = ProductionClearance::with('closings')->where('tanggal_produksi', $tanggal)->first();
        $live = $this->kumpulkanData($tanggal);

        $auto = [
            'dirty' => $c?->snapshot_dirty ?? $live['dirty'],
            'clean' => $c?->snapshot_clean ?? $live['clean'],
        ];

        $dirtyTutup = $c?->sudahClosing(ProductionClearanceClosing::TAHAP_DIRTY) ?? false;
        $cleanTutup = $c?->sudahClosing(ProductionClearanceClosing::TAHAP_CLEAN) ?? false;
        $terkunci = $c?->isTerkunci() ?? false;
        $adaClosingAktif = $c ? $c->closings->contains(
            fn ($x) => $x->aksi === ProductionClearanceClosing::AKSI_CLOSING && $x->dibatalkan_pada === null
        ) : false;

        return response()->json([
            'tanggal' => $tanggal,
            'dokumen' => [
                'nomor'          => config('production-clearance.nomor_dokumen'),
                'tanggalEfektif' => config('production-clearance.tanggal_efektif'),
                'revisi'         => config('production-clearance.revisi'),
                'tanggalRevisi'  => config('production-clearance.tanggal_revisi'),
            ],
            'form' => [
                'ada'                 => $c !== null,
                'versi'               => $c?->versi,
                'status'              => $c->status ?? ProductionClearance::STATUS_DRAFT,
                'terkunci'            => $terkunci,
                'shiftDirty'          => $c->shift_dirty ?? '',
                'shiftClean'          => $c->shift_clean ?? '',
                'kodeProduksi'        => $c?->kode_produksi ?: ($auto['clean']['kodeProduksiOtomatis'] ?? ''),
                'isianDirty'          => $c ? $c->isianDirtyLengkap() : ProductionClearance::isianDirtyDefault(),
                'isianClean'          => $c ? $c->isianCleanLengkap() : ProductionClearance::isianCleanDefault(),
                'checklistDirty'      => $c ? $c->checklistDirtyLengkap() : ProductionClearance::checklistDirtyDefault(),
                'checklistClean'      => $c ? $c->checklistCleanLengkap() : ProductionClearance::checklistCleanDefault(),
                'memakaiPlastikKarung' => $c?->memakai_plastik_karung,
                'packaging'           => $c ? $c->packagingLengkap() : ProductionClearance::packagingDefault(),
                'outstandingDirty'    => $c->outstanding_dirty ?? '',
                'outstandingClean'    => $c->outstanding_clean ?? '',
            ],
            'auto'    => $auto,
            'sumber'  => [
                'dirty' => $dirtyTutup ? 'snapshot' : 'langsung',
                'clean' => $cleanTutup ? 'snapshot' : 'langsung',
            ],
            'catatan' => $live['catatan'],
            'closing' => [
                'dirty' => $this->formatClosing($c?->closingAktif(ProductionClearanceClosing::TAHAP_DIRTY)),
                'clean' => $this->formatClosing($c?->closingAktif(ProductionClearanceClosing::TAHAP_CLEAN)),
                'spv'   => $this->formatClosing($c?->closingAktif(ProductionClearanceClosing::TAHAP_SPV)),
            ],
            'bisa' => [
                'simpanDirty'  => ! $terkunci && ! $dirtyTutup,
                'simpanClean'  => ! $terkunci && ! $cleanTutup,
                'closingDirty' => ! $terkunci && ! $dirtyTutup,
                'closingClean' => ! $terkunci && ! $cleanTutup,
                'closingSpv'   => $c?->bisaClosingSpv() ?? false,
                'bukaKembali'  => $adaClosingAktif,
            ],
            'riwayat' => $c ? $c->closings->map(fn ($x) => [
                'tahap'      => $x->tahap,
                'label'      => $x->label_tahap,
                'aksi'       => $x->aksi,
                'nama'       => $x->nama,
                'role'       => $x->role,
                'alasan'     => $x->alasan,
                'waktu'      => $x->created_at->format('d/m/Y H:i'),
                'dibatalkan' => $x->dibatalkan_pada?->format('d/m/Y H:i'),
            ])->values() : [],
        ]);
    }

    /**
     * GET /insight/clearance/riwayat?bulan=YYYY-MM
     * Daftar form yang pernah dibuat (maks. 100, terbaru dulu).
     */
    public function riwayat(Request $request): JsonResponse
    {
        $bulan = $request->query('bulan');

        $query = ProductionClearance::with('closings')->orderByDesc('tanggal_produksi');
        if (is_string($bulan) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            $query->whereRaw("DATE_FORMAT(tanggal_produksi, '%Y-%m') = ?", [$bulan]);
        }

        return response()->json(
            $query->limit(100)->get()->map(fn (ProductionClearance $c) => [
                'tanggal'      => $c->tanggal_produksi->format('Y-m-d'),
                'status'       => $c->status,
                'shiftDirty'   => $c->shift_dirty,
                'shiftClean'   => $c->shift_clean,
                'kodeProduksi' => $c->kode_produksi,
                'dirty'        => $this->formatClosing($c->closingAktif(ProductionClearanceClosing::TAHAP_DIRTY)),
                'clean'        => $this->formatClosing($c->closingAktif(ProductionClearanceClosing::TAHAP_CLEAN)),
                'spv'          => $this->formatClosing($c->closingAktif(ProductionClearanceClosing::TAHAP_SPV)),
            ])->values()
        );
    }

    // =====================================================================
    // SIMPAN ISIAN MANUAL
    // =====================================================================

    /**
     * POST /insight/clearance/simpan
     * Menyimpan isian manual. Bagian yang sudah closing tidak ikut
     * diubah. `versi` harus sama dengan versi terakhir yang dilihat
     * pengirim (kosong hanya untuk form yang belum pernah dibuat).
     */
    public function simpan(Request $request): JsonResponse
    {
        $in = $request->validate([
            'tanggal'                => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'versi'                  => ['nullable', 'integer', 'min:1'],
            'shift_dirty'            => ['nullable', 'string', 'max:30'],
            'shift_clean'            => ['nullable', 'string', 'max:30'],
            'kode_produksi'          => ['nullable', 'string', 'max:150'],
            'isian_dirty'            => ['nullable', 'array'],
            'isian_clean'            => ['nullable', 'array'],
            'checklist_dirty'        => ['nullable', 'array', 'max:5'],
            'checklist_clean'        => ['nullable', 'array', 'max:5'],
            'memakai_plastik_karung' => ['nullable', 'boolean'],
            'packaging'              => ['nullable', 'array'],
            'outstanding_dirty'      => ['nullable', 'string', 'max:5000'],
            'outstanding_clean'      => ['nullable', 'string', 'max:5000'],
        ]);

        $diabaikan = [];

        $c = DB::transaction(function () use ($request, $in, &$diabaikan) {
            $c = $this->ambilTerkunci($in['tanggal']);
            $baru = $c->wasRecentlyCreated;

            if ($c->isTerkunci()) {
                $this->gagal('Form ini sudah terkunci. Minta supervisor membukanya kembali kalau perlu koreksi.', 423);
            }

            $versiKirim = $in['versi'] ?? null;
            if ((! $baru && $versiKirim === null) || ($versiKirim !== null && (int) $versiKirim !== (int) $c->versi)) {
                $this->gagal('Form ini sudah diubah orang lain. Muat ulang halaman supaya isian terbaru tampil, lalu ketik ulang perubahanmu.', 409);
            }

            $dirtyBuka = ! $c->sudahClosing(ProductionClearanceClosing::TAHAP_DIRTY);
            $cleanBuka = ! $c->sudahClosing(ProductionClearanceClosing::TAHAP_CLEAN);

            if ($dirtyBuka) {
                if ($request->has('shift_dirty')) {
                    $c->shift_dirty = $this->teks($in['shift_dirty'] ?? '', 30) ?: null;
                }
                if ($request->has('isian_dirty')) {
                    $c->isian_dirty = $this->bersihkanIsianDirty((array) ($in['isian_dirty'] ?? []));
                }
                if ($request->has('checklist_dirty')) {
                    $c->checklist_dirty = $this->bersihkanChecklist((array) ($in['checklist_dirty'] ?? []), 5);
                }
                if ($request->has('outstanding_dirty')) {
                    $c->outstanding_dirty = $this->teks($in['outstanding_dirty'] ?? '', 5000) ?: null;
                }
            } elseif ($request->hasAny(['shift_dirty', 'isian_dirty', 'checklist_dirty', 'outstanding_dirty'])) {
                $diabaikan[] = 'dirty';
            }

            if ($cleanBuka) {
                if ($request->has('shift_clean')) {
                    $c->shift_clean = $this->teks($in['shift_clean'] ?? '', 30) ?: null;
                }
                if ($request->has('kode_produksi')) {
                    $c->kode_produksi = $this->teks($in['kode_produksi'] ?? '', 150) ?: null;
                }
                if ($request->has('isian_clean')) {
                    $c->isian_clean = $this->bersihkanIsianClean((array) ($in['isian_clean'] ?? []));
                }
                if ($request->has('checklist_clean')) {
                    $c->checklist_clean = $this->bersihkanChecklist((array) ($in['checklist_clean'] ?? []), 5);
                }
                if ($request->has('memakai_plastik_karung')) {
                    $c->memakai_plastik_karung = isset($in['memakai_plastik_karung']) ? (bool) $in['memakai_plastik_karung'] : null;
                }
                if ($request->has('packaging')) {
                    $c->packaging = $this->bersihkanPackaging((array) ($in['packaging'] ?? []));
                }
                if ($request->has('outstanding_clean')) {
                    $c->outstanding_clean = $this->teks($in['outstanding_clean'] ?? '', 5000) ?: null;
                }
            } elseif ($request->hasAny(['shift_clean', 'kode_produksi', 'isian_clean', 'checklist_clean', 'memakai_plastik_karung', 'packaging', 'outstanding_clean'])) {
                $diabaikan[] = 'clean';
            }

            $c->versi = $c->versi + 1;
            $c->save();

            return $c;
        });

        ActivityLogger::log(
            'production_clearance',
            'update',
            "Isian Production Clearance tanggal {$in['tanggal']} disimpan (versi {$c->versi})",
            null
        );

        return response()->json([
            'success'   => true,
            'message'   => 'Isian berhasil disimpan.',
            'versi'     => $c->versi,
            'diabaikan' => $diabaikan,
        ]);
    }

    // =====================================================================
    // CLOSING
    // =====================================================================

    /**
     * POST /insight/clearance/closing
     * Menutup satu tahap (dirty | clean | spv). Wajib ID + password.
     * Dirty/Clean membekukan data otomatis (snapshot). SPV hanya boleh
     * setelah Dirty dan Clean closing, dan mengunci seluruh form.
     */
    public function closing(Request $request): JsonResponse
    {
        $in = $request->validate([
            'tanggal'       => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'tahap'         => ['required', Rule::in([
                ProductionClearanceClosing::TAHAP_DIRTY,
                ProductionClearanceClosing::TAHAP_CLEAN,
                ProductionClearanceClosing::TAHAP_SPV,
            ])],
            'versi'         => ['required', 'integer', 'min:1'],
            'employee_code' => ['required', 'string'],
            'password'      => ['required', 'string'],
        ]);

        $tahap = $in['tahap'];
        $cred = $this->cekKredensial($in, (array) config("production-clearance.role_closing.{$tahap}", []));
        if (! $cred) {
            return response()->json(['message' => 'ID atau password salah, atau akun ini tidak berwenang menutup tahap ini.'], 403);
        }
        [$user, $role] = $cred;

        $c = DB::transaction(function () use ($in, $tahap, $user, $role) {
            $c = $this->ambilTerkunci($in['tanggal']);
            $c->load('closings');

            if ($c->isTerkunci()) {
                $this->gagal('Form ini sudah terkunci.', 423);
            }
            if ((int) $in['versi'] !== (int) $c->versi) {
                $this->gagal('Isian form berubah sejak kamu membukanya. Muat ulang, periksa isiannya, lalu coba closing lagi.', 409);
            }
            if ($c->sudahClosing($tahap)) {
                $this->gagal('Tahap ini sudah ditutup.', 422);
            }

            if ($tahap === ProductionClearanceClosing::TAHAP_DIRTY) {
                if (blank($c->shift_dirty)) {
                    $this->gagal('Isi Shift Dirty dulu sebelum closing.', 422);
                }
                $c->snapshot_dirty = $this->kumpulkanData($in['tanggal'])['dirty'];
                $shiftLabel = $c->shift_dirty;
            } elseif ($tahap === ProductionClearanceClosing::TAHAP_CLEAN) {
                if (blank($c->shift_clean)) {
                    $this->gagal('Isi Shift Clean dulu sebelum closing.', 422);
                }

                $clean = $this->kumpulkanData($in['tanggal'])['clean'];
                $kode = $c->kode_produksi ?: ($clean['kodeProduksiOtomatis'] ?? null);
                if (blank($kode)) {
                    $this->gagal('Kode Produksi masih kosong. Isi manual dulu sebelum closing.', 422);
                }

                if ($c->memakai_plastik_karung === null) {
                    $this->gagal('Jawab dulu: apakah ada pengambilan stok dari warehouse?', 422);
                }

                $pack = $c->packagingLengkap();
                if ($c->memakai_plastik_karung) {
                    $jumlahBaris = array_sum(array_map('count', $pack));
                    if ($jumlahBaris < 1) {
                        $this->gagal('Ada pengambilan stok, jadi tabel Packaging & Labelling wajib diisi minimal satu baris.', 422);
                    }
                } else {
                    // Tidak ada: kosongkan semua tabel, form menampilkan "Tidak ada".
                    $c->packaging = ProductionClearance::packagingDefault();
                }

                $isian = $c->isianCleanLengkap();
                if ($isian['sisa_plastik'] === null) {
                    $this->gagal('Jawab dulu: apakah terdapat sisa plastik kemasan yang tertinggal di area proses?', 422);
                }
                if ($isian['sisa_plastik'] && blank($isian['sisa_plastik_keterangan'])) {
                    $this->gagal('Ada sisa plastik kemasan, jadi keterangannya wajib diisi.', 422);
                }

                $c->kode_produksi = $kode;
                $c->snapshot_clean = $clean;
                $shiftLabel = $c->shift_clean;
            } else {
                if (! $c->bisaClosingSpv()) {
                    $this->gagal('Closing SPV hanya bisa dilakukan setelah Dirty dan Clean sama-sama ditutup.', 422);
                }
                $shiftLabel = 'Dirty '.($c->shift_dirty ?: '-').' / Clean '.($c->shift_clean ?: '-');
                $c->status = ProductionClearance::STATUS_TERKUNCI;
            }

            $waktu = now();
            $c->closings()->create([
                'tahap'         => $tahap,
                'aksi'          => ProductionClearanceClosing::AKSI_CLOSING,
                'user_id'       => $user->id,
                'employee_code' => $user->employee_code,
                'nama'          => $user->name,
                'role'          => $role,
                'qr_payload'    => $this->susunQr($c, $tahap, $shiftLabel, $user->name, $waktu),
            ]);

            $c->versi = $c->versi + 1;
            $c->save();

            return $c;
        });

        $c->load('closings');

        ActivityLogger::log(
            'production_clearance',
            'sign',
            "{$user->employee_code} ({$user->name}) closing {$tahap} Production Clearance tanggal {$in['tanggal']}",
            $user
        );

        return response()->json([
            'success' => true,
            'message' => 'Closing berhasil.',
            'versi'   => $c->versi,
            'status'  => $c->status,
            'closing' => $this->formatClosing($c->closingAktif($tahap)),
        ]);
    }

    /**
     * POST /insight/clearance/buka-kembali
     * Supervisor membuka form untuk koreksi. SEMUA closing yang berlaku
     * dibatalkan (tetap tercatat), snapshot dibuang, status kembali draft.
     */
    public function bukaKembali(Request $request): JsonResponse
    {
        $in = $request->validate([
            'tanggal'       => ['required', 'date_format:Y-m-d'],
            'employee_code' => ['required', 'string'],
            'password'      => ['required', 'string'],
            'alasan'        => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $cred = $this->cekKredensial($in, (array) config('production-clearance.role_closing.buka_kembali', []));
        if (! $cred) {
            return response()->json(['message' => 'ID atau password salah, atau akun ini tidak berwenang membuka kembali form.'], 403);
        }
        [$user, $role] = $cred;

        $c = DB::transaction(function () use ($in, $user, $role) {
            $c = ProductionClearance::where('tanggal_produksi', $in['tanggal'])->lockForUpdate()->first();
            if (! $c) {
                $this->gagal('Form untuk tanggal ini belum ada.', 404);
            }

            $c->load('closings');
            $aktif = $c->closings->filter(
                fn ($x) => $x->aksi === ProductionClearanceClosing::AKSI_CLOSING && $x->dibatalkan_pada === null
            );
            if ($aktif->isEmpty()) {
                $this->gagal('Belum ada closing yang bisa dibuka kembali.', 422);
            }

            foreach ($aktif as $x) {
                $x->dibatalkan_pada = now();
                $x->save();
            }

            $c->closings()->create([
                'tahap'         => 'semua',
                'aksi'          => ProductionClearanceClosing::AKSI_BUKA_KEMBALI,
                'user_id'       => $user->id,
                'employee_code' => $user->employee_code,
                'nama'          => $user->name,
                'role'          => $role,
                'alasan'        => $this->teks($in['alasan'], 500),
            ]);

            $c->status = ProductionClearance::STATUS_DRAFT;
            $c->snapshot_dirty = null;
            $c->snapshot_clean = null;
            $c->versi = $c->versi + 1;
            $c->save();

            return $c;
        });

        ActivityLogger::log(
            'production_clearance',
            'update',
            Str::limit("{$user->employee_code} ({$user->name}) membuka kembali Production Clearance tanggal {$in['tanggal']}. Alasan: {$in['alasan']}", 500, '...'),
            $user
        );

        return response()->json([
            'success' => true,
            'message' => 'Form dibuka kembali. Semua closing sebelumnya dibatalkan dan tercatat di riwayat.',
            'versi'   => $c->versi,
        ]);
    }

    // =====================================================================
    // DATA OTOMATIS
    // =====================================================================

    /**
     * Kumpulkan semua angka otomatis untuk satu tanggal produksi.
     * Tidak menulis apa pun. Hasil `dirty` dan `clean` inilah yang
     * dibekukan sebagai snapshot saat closing.
     */
    private function kumpulkanData(string $tanggal): array
    {
        $cfg = config('production-clearance');
        $catatan = [];

        // ---------- Report LB (Rit, Berat Bersih, Ayam Mati) ----------
        $rits = LbPenerimaan::where('tanggal', $tanggal)
            ->get(['status', 'kg_dta', 'ekor_dta', 'kg_netto', 'ekor_netto', 'ayam_mati']);

        $selesai = $rits->filter(fn ($r) => $r->status !== null && $r->status !== self::STATUS_BELUM_SELESAI);
        $kgNetto = round((float) $selesai->sum('kg_netto'), 1);
        $ekorNetto = (int) $selesai->sum('ekor_netto');
        $matiEkor = (int) $selesai->sum('ayam_mati');
        $matiKg = round((float) $selesai->sum(function ($r) {
            $abw = $r->ekor_netto > 0
                ? $r->kg_netto / $r->ekor_netto
                : ($r->ekor_dta > 0 ? $r->kg_dta / $r->ekor_dta : 0);

            return (int) $r->ayam_mati * $abw;
        }), 1);

        if ($rits->isEmpty()) {
            $catatan[] = 'Belum ada data Report LB pada tanggal ini. Rit, Berat Bersih, Ayam Mati, dan Yield Dirty dikosongkan.';
        } elseif ($selesai->count() < $rits->count()) {
            $catatan[] = ($rits->count() - $selesai->count()).' dari '.$rits->count().' rit belum selesai Setelah Bongkar, jadi Berat Bersih dan Ayam Mati baru sebagian.';
        }

        // ---------- PO pada tanggal ini (penghubung ke Produksi Fresh) ----------
        $nomorList = PurchaseOrder::where('tanggal', $tanggal)->pluck('nomor_po')->unique()->values()->all();

        if ($nomorList) {
            $ganda = PurchaseOrder::whereIn('nomor_po', $nomorList)
                ->where('tanggal', '!=', $tanggal)
                ->pluck('nomor_po')->unique()->values();
            if ($ganda->isNotEmpty()) {
                $catatan[] = 'PO '.$ganda->implode(', ').' berlaku di dua tanggal. Qty Produksi Fresh adalah total gabungan kedua tanggal.';
            }
        }

        // ---------- Produksi Fresh per kode produk ----------
        $freshRows = collect();
        $freshOperator = [];
        if ($nomorList) {
            $freshRows = DB::table('produksi_fresh')
                ->join('products', 'products.id', '=', 'produksi_fresh.produk_id')
                ->whereIn('produksi_fresh.no_po', $nomorList)
                ->selectRaw('products.code as kode, SUM(produksi_fresh.qty) as kg, COUNT(*) as entri')
                ->groupBy('products.code')
                ->get();

            $freshOperator = DB::table('produksi_fresh')
                ->join('users', 'users.id', '=', 'produksi_fresh.user_id')
                ->whereIn('produksi_fresh.no_po', $nomorList)
                ->distinct()->pluck('users.name')->take(3)->all();
        }
        $fresh = $this->perKode($freshRows, 'kode', 'kg', null);
        $freshEntri = (int) $freshRows->sum('entri');

        // ---------- Tally Pro per kode produk ----------
        $tallyRows = TallyEntry::where('tanggal', $tanggal)
            ->selectRaw('kode, SUM(ekor) as ekor, SUM(berat) as berat, COUNT(*) as baris')
            ->groupBy('kode')
            ->get();
        $tally = $this->perKode($tallyRows, 'kode', 'berat', 'ekor');
        $tallyBaris = (int) $tallyRows->sum('baris');
        $tallyOperator = DB::table('tally_entries')
            ->join('users', 'users.id', '=', 'tally_entries.user_id')
            ->where('tally_entries.tanggal', $tanggal)
            ->distinct()->pluck('users.name')->take(3)->all();

        if ($tallyBaris === 0) {
            $catatan[] = 'Belum ada data Tally Pro pada tanggal ini. Form Hasil Produksi Karkas, baris KW 1, KW 2, Griller Mix, Bahan Parting, dan Bahan Boneless dikosongkan.';
        }

        // ---------- Serah Terima per kode produk (kg tidak termasuk reject) ----------
        $bersih = collect(range(1, 10))
            ->map(fn ($i) => "CASE WHEN serah_terima_batches.status_bag_{$i} = '".self::STATUS_REJECT."' THEN 0 ELSE COALESCE(serah_terima_batches.kg_bag_{$i}, 0) END")
            ->implode(' + ');

        $stRows = DB::table('serah_terima_batches')
            ->join('products', 'products.id', '=', 'serah_terima_batches.produk_id')
            ->where('serah_terima_batches.tanggal_produksi', $tanggal)
            ->selectRaw("products.code as kode, SUM({$bersih}) as kg")
            ->groupBy('products.code')
            ->get();
        $st = $this->perKode($stRows, 'kode', 'kg', null);

        // ---------- Dashboard Produksi Bulanan (FG + BP Others) ----------
        $ph = ProduksiHarian::where('tanggal', $tanggal)->get(['no_po', 'kg_fg_bp', 'kg_netto']);
        $phFg = round((float) $ph->sum('kg_fg_bp'), 1);
        $phNetto = (float) $ph->sum('kg_netto');

        // ---------- Uniformity ----------
        $uniformityJumlah = UniformityRit::where('tanggal', $tanggal)->count();

        // ---------- Kode Produksi otomatis (format Serah Terima) ----------
        $kodeList = SerahTerimaBatch::where('tanggal_produksi', $tanggal)
            ->pluck('kode_produksi')->filter()->unique()->sort()->values();
        if ($kodeList->isEmpty()) {
            $kodeList = collect(array_keys($tally))
                ->map(fn ($k) => SerahTerimaBatch::generateKodeProduksi($tanggal, (string) $k))
                ->unique()->sort()->values();
        }
        if ($kodeList->isEmpty()) {
            $kodeList = collect([SerahTerimaBatch::generateKodeProduksi($tanggal, '1')]);
        }

        // ================== HALAMAN DIRTY ==================
        $yield = [];
        foreach ($cfg['dirty_yield'] as $kunci => $sumber) {
            $kgFresh = $this->hitung($fresh, $sumber['fresh'], false);
            $kgSt = $this->hitung($st, $sumber['serah_terima'], false);
            $total = ($kgFresh['kg'] ?? 0) + ($kgSt['kg'] ?? 0);
            $ada = $kgFresh['ada'] || $kgSt['ada'];

            $yield[$kunci] = [
                'ada'          => $ada,
                'kg'           => $ada ? round($total, 1) : null,
                'fresh'        => $kgFresh['kg'],
                'serahTerima'  => $kgSt['kg'],
                'persen'       => ($ada && $kgNetto > 0) ? round($total / $kgNetto * 100, 2) : null,
            ];
        }

        $dirty = [
            'rit'         => $rits->count(),
            'ritSelesai'  => $selesai->count(),
            'beratBersih' => ['ekor' => $selesai->isEmpty() ? null : $ekorNetto, 'kg' => $selesai->isEmpty() ? null : $kgNetto],
            'ayamMati'    => ['ekor' => $selesai->isEmpty() ? null : $matiEkor, 'kg' => $selesai->isEmpty() ? null : $matiKg],
            'yield'       => $yield,
            'checklist'   => [
                $this->barisChecklist($uniformityJumlah, 'data', []),
                $this->barisChecklist($freshEntri, 'entri', $freshOperator),
            ],
        ];

        // ================== HALAMAN CLEAN ==================
        $clean = [
            'kw1'            => $this->hitung($tally, $cfg['clean']['kw1']),
            'kw2'            => $this->hitung($tally, $cfg['clean']['kw2']),
            'grillerMix'     => $this->hitung($tally, $cfg['clean']['griller_mix']),
            'grillerFresh'   => $this->hitung($fresh, $cfg['clean']['griller_fresh'], false),
            // Bahan Parting hanya dari Tally Pro.
            'bahanParting'   => $this->hitung($tally, $cfg['clean']['bahan_parting_thawing']),
            'bahanBoneless'  => $this->hitung($tally, $cfg['clean']['bahan_boneless']),
            'yieldFgBp'      => [
                'ada'      => $ph->isNotEmpty(),
                'kgFgBp'   => $ph->isNotEmpty() ? $phFg : null,
                'kgNetto'  => $ph->isNotEmpty() ? round($phNetto, 1) : null,
                'persen'   => ($ph->isNotEmpty() && $phNetto > 0) ? round($phFg / $phNetto * 100, 2) : null,
                'jumlahPo' => $ph->count(),
            ],
            // Baris 1: Form Hasil Produksi Karkas (dari Tally Pro).
            'checklist'      => [
                $this->barisChecklist($tallyBaris, 'baris', $tallyOperator),
            ],
            'kodeProduksiOtomatis' => $kodeList->implode(', '),
        ];

        if ($ph->isEmpty()) {
            $catatan[] = 'Hasil produksi tanggal ini belum diinput di Dashboard Produksi Bulanan, jadi Yield FG + BP Others dikosongkan.';
        }

        return ['dirty' => $dirty, 'clean' => $clean, 'catatan' => $catatan];
    }

    /**
     * Ubah baris hasil query menjadi [kodeInt => [kg, ekor]] (dijumlahkan
     * kalau satu kode muncul lebih dari sekali, mis. "7" dan "07").
     */
    private function perKode($rows, string $kodeKey, string $kgKey, ?string $ekorKey): array
    {
        $out = [];
        foreach ($rows as $r) {
            $k = (int) $r->{$kodeKey};
            $out[$k]['kg'] = ($out[$k]['kg'] ?? 0.0) + (float) $r->{$kgKey};
            $out[$k]['ekor'] = ($out[$k]['ekor'] ?? 0) + ($ekorKey ? (int) $r->{$ekorKey} : 0);
        }

        return $out;
    }

    /**
     * Jumlahkan kode-kode tertentu. Kalau tidak satu pun kode punya data,
     * hasilnya KOSONG (null), bukan nol - supaya baris dibiarkan kosong
     * dan diketik manual.
     */
    private function hitung(array $perKode, array $kodeList, bool $denganEkor = true): array
    {
        $kg = 0.0;
        $ekor = 0;
        $ada = false;

        foreach ($kodeList as $kode) {
            if (isset($perKode[$kode])) {
                $kg += $perKode[$kode]['kg'];
                $ekor += $perKode[$kode]['ekor'];
                $ada = true;
            }
        }

        return $ada
            ? ['ada' => true, 'ekor' => $denganEkor ? $ekor : null, 'kg' => round($kg, 1)]
            : ['ada' => false, 'ekor' => null, 'kg' => null];
    }

    /** Baris checklist otomatis: keterangan + nama penginput (kalau ada). */
    private function barisChecklist(int $jumlah, string $satuan, array $operator): array
    {
        return [
            'otomatis'       => $jumlah > 0,
            'keterangan'     => $jumlah > 0 ? "Sudah diisi, {$jumlah} {$satuan}" : 'Belum ada data',
            'diserahkanOleh' => implode(', ', $operator),
        ];
    }

    // =====================================================================
    // QR, KREDENSIAL, HELPER
    // =====================================================================

    private function susunQr(ProductionClearance $c, string $tahap, string $shift, string $nama, $waktu): string
    {
        $label = match ($tahap) {
            ProductionClearanceClosing::TAHAP_DIRTY => 'Foreman Dirty',
            ProductionClearanceClosing::TAHAP_CLEAN => 'Foreman Clean',
            default                                 => 'Production SPV',
        };

        return implode("\n", [
            config('production-clearance.nomor_dokumen').' Production Clearance Record',
            'Tanggal Produksi: '.$c->tanggal_produksi->format('d/m/Y'),
            'Shift: '.$shift,
            'Jabatan: '.$label,
            'Ditutup oleh: '.$nama,
            'Waktu: '.$waktu->format('d/m/Y H:i'),
        ]);
    }

    /**
     * Cek ID + password dan pastikan punya salah satu role yang diizinkan.
     *
     * @return array{0: User, 1: string}|null  [user, role yang cocok]
     */
    private function cekKredensial(array $data, array $roles): ?array
    {
        $user = User::where('employee_code', strtoupper(trim($data['employee_code'])))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return null;
        }

        $role = collect($roles)->first(fn ($r) => $user->hasRole($r));

        return $role ? [$user, $role] : null;
    }

    /**
     * Ambil (atau buat) form untuk satu tanggal dan kunci barisnya selama
     * transaksi berjalan. Harus dipanggil di dalam DB::transaction().
     */
    private function ambilTerkunci(string $tanggal): ProductionClearance
    {
        $c = ProductionClearance::firstOrCreate(
            ['tanggal_produksi' => $tanggal],
            [
                'status'          => ProductionClearance::STATUS_DRAFT,
                'versi'           => 1,
            ]
        );

        $baru = $c->wasRecentlyCreated;
        $c = ProductionClearance::where('id', $c->id)->lockForUpdate()->firstOrFail();
        $c->wasRecentlyCreated = $baru;

        return $c;
    }

    private function formatClosing(?ProductionClearanceClosing $c): ?array
    {
        if (! $c) {
            return null;
        }

        return [
            'tahap' => $c->tahap,
            'label' => $c->label_tahap,
            'nama'  => $c->nama,
            'role'  => $c->role,
            'waktu' => $c->created_at->format('d/m/Y H:i'),
            'qr'    => $c->qr_payload,
        ];
    }

    /** Hentikan request dengan pesan JSON (transaksi otomatis dibatalkan). */
    private function gagal(string $pesan, int $status): void
    {
        throw new HttpResponseException(response()->json(['message' => $pesan], $status));
    }

    // ---------- Pembersih isian (jangan percaya bentuk kiriman klien) ----------

    private function teks($v, int $maks): string
    {
        return mb_substr(trim((string) $v), 0, $maks);
    }

    private function angka($v, bool $bulat = false): int|float|null
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_string($v)) {
            $v = str_replace(',', '.', trim($v));
        }
        if (! is_numeric($v) || (float) $v < 0) {
            return null;
        }

        return $bulat ? (int) round((float) $v) : round((float) $v, 2);
    }

    private function ekorKgBersih($baris): array
    {
        $baris = (array) $baris;

        return [
            'ekor' => $this->angka($baris['ekor'] ?? null, true),
            'kg'   => $this->angka($baris['kg'] ?? null),
        ];
    }

    private function bersihkanIsianDirty(array $in): array
    {
        $out = [];

        foreach (ProductionClearance::isianDirtyDefault() as $kunci => $bawaan) {
            if ($kunci === 'yield') {
                $y = (array) ($in['yield'] ?? []);
                $out['yield'] = [];
                foreach (array_keys($bawaan) as $sub) {
                    $out['yield'][$sub] = $this->angka($y[$sub] ?? null);
                }
            } elseif (is_array($bawaan)) {
                $out[$kunci] = $this->ekorKgBersih($in[$kunci] ?? []);
            } elseif ($kunci === 'root_cause') {
                $out[$kunci] = $this->teks($in[$kunci] ?? '', 2000);
            } else {
                $out[$kunci] = $this->angka($in[$kunci] ?? null, true);
            }
        }

        return $out;
    }

    private function bersihkanIsianClean(array $in): array
    {
        $jenis = fn ($v) => in_array($v, ['fresh', 'thawing'], true) ? $v : null;

        $sisa = is_bool($in['sisa_plastik'] ?? null) ? $in['sisa_plastik'] : null;

        $out = [
            'packing_rit'          => $this->angka($in['packing_rit'] ?? null, true),
            'bahan_parting_jenis'  => $jenis($in['bahan_parting_jenis'] ?? null),
            'bahan_boneless_jenis' => $jenis($in['bahan_boneless_jenis'] ?? null),
            'yield_fg_bp'          => $this->angka($in['yield_fg_bp'] ?? null),
            'downtime_menit'       => $this->angka($in['downtime_menit'] ?? null, true),
            'root_cause'           => $this->teks($in['root_cause'] ?? '', 2000),
            'sisa_plastik'            => $sisa,
            'sisa_plastik_keterangan' => $sisa ? $this->teks($in['sisa_plastik_keterangan'] ?? '', 500) : '',
        ];

        foreach (['kw1', 'kw2', 'griller_mix', 'griller_fresh', 'bahan_parting', 'bahan_boneless', 'hasil_marinasi'] as $kunci) {
            $out[$kunci] = $this->ekorKgBersih($in[$kunci] ?? []);
        }

        return $out;
    }

    private function bersihkanChecklist(array $in, int $jumlahBaris): array
    {
        $in = array_values($in);
        $out = [];

        for ($i = 0; $i < $jumlahBaris; $i++) {
            $baris = (array) ($in[$i] ?? []);
            $out[] = [
                'diserahkan_oleh' => $this->teks($baris['diserahkan_oleh'] ?? '', 100),
                'keterangan'      => $this->teks($baris['keterangan'] ?? '', 255),
            ];
        }

        return $out;
    }

    private function bersihkanPackaging(array $in): array
    {
        $out = [];

        foreach (array_keys(ProductionClearance::packagingDefault()) as $kelompok) {
            $baris = [];
            foreach (array_slice(array_values((array) ($in[$kelompok] ?? [])), 0, 20) as $r) {
                $r = (array) $r;
                $item = [
                    'nama'        => $this->teks($r['nama'] ?? '', 150),
                    'qty'         => $this->teks($r['qty'] ?? '', 30),
                    'kode_karung' => $this->teks($r['kode_karung'] ?? '', 100),
                    'keterangan'  => $this->teks($r['keterangan'] ?? '', 255),
                ];
                if (implode('', $item) !== '') {
                    $baris[] = $item;
                }
            }
            $out[$kelompok] = $baris;
        }

        return $out;
    }
}