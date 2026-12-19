<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Warehouse\WarehouseDashboardController;
use App\Http\Controllers\Warehouse\StockController;
use App\Http\Controllers\Warehouse\SaldoAwalSimpananController;
use App\Http\Controllers\Warehouse\AuthController as WarehouseStockAuthController;
use App\Http\Controllers\TallyPro\AuthController;
use App\Http\Controllers\TallyPro\TallyInputController;
use App\Http\Controllers\TallyPro\RekapController;
use App\Http\Controllers\SerahTerima\AuthController as SerahTerimaAuthController;
use App\Http\Controllers\SerahTerima\SerahTerimaController;
use App\Http\Controllers\Uniformity\UniformityController;
use App\Http\Controllers\LbReport\AuthController as LbReportAuthController;
use App\Http\Controllers\LbReport\LbReportController;
use App\Http\Controllers\ProduksiDashboard\ProduksiDashboardController;
use App\Http\Controllers\ProductionInsight\ProductionInsightController;
use App\Http\Controllers\It\AuthController as ItAuthController;
use App\Http\Controllers\It\ItController;
use App\Http\Controllers\Ppic\AuthController as PpicAuthController;
use App\Http\Controllers\Ppic\PpicController;
use App\Http\Controllers\Ppic\PlanningController;
use App\Http\Controllers\Ppic\PurchaseOrderController;
use App\Http\Controllers\Ppic\PpicDashboardController;
use App\Http\Controllers\ProduksiFresh\AuthController as ProduksiFreshAuthController;
use App\Http\Controllers\ProduksiFresh\ProduksiFreshController;
use App\Http\Controllers\Warehouse\Outbound\AuthController as WarehouseOutboundAuthController;
use App\Http\Controllers\Warehouse\Outbound\OutboundController;
use App\Http\Controllers\Warehouse\Outbound\OutboundFreshController;
use App\Http\Controllers\Pga\AuthController as PgaAuthController;
use App\Http\Controllers\Pga\PgaController;
use App\Http\Controllers\Pga\PgaAparController;
use App\Http\Controllers\Pga\PgaQrController;
use App\Http\Controllers\Pga\PgaAparFotoController;
use App\Http\Controllers\Pga\PgaTrainingController;
use App\Http\Controllers\Apar\InspeksiController as AparInspeksiController;
use App\Http\Controllers\Training\EvaluasiController as TrainingEvaluasiController;
use App\Http\Controllers\Traceability\TraceabilityController;
use App\Http\Controllers\ProductionInsight\ProductionClearanceController;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// ==================== DASHBOARD WAREHOUSE ====================
// Terbuka tanpa login (sama seperti dashboard utama) - proteksi login
// ada di masing-masing menu tujuan (Inbound -> serahterima.login, dst).
Route::get('/warehouse', [WarehouseDashboardController::class, 'index'])->name('warehouse.dashboard');

// ==================== STOCK WAREHOUSE ====================
// Khusus admin_gudang & supervisor_gudang (ADMG01, SPVG) - login terpisah
// dari Serah Terima, walau akun & guard-nya sama (tabel users/tally).
Route::prefix('warehouse/stock')->name('warehouse.stock.')->group(function () {
    Route::get('/login', [WarehouseStockAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WarehouseStockAuthController::class, 'login'])->name('login.attempt');

    Route::middleware(['auth:tally', 'role:admin_gudang,supervisor_gudang', 'no-cache'])->group(function () {
        Route::post('/logout', [WarehouseStockAuthController::class, 'logout'])->name('logout');

        Route::get('/', [StockController::class, 'index'])->name('index');
        Route::get('/data', [StockController::class, 'data'])->name('data');
        Route::get('/filter-options', [StockController::class, 'filterOptions'])->name('filter-options');

        // Download Excel stock warehouse (manager ditolak 403 di controller)
        Route::get('/export', [StockController::class, 'export'])->name('export');

                // Baru: upload Excel penyesuaian stock cell
        Route::post('/upload', [StockController::class, 'uploadExcel'])->name('upload');

        // BARU - Upload saldo awal khusus cell simpanan (preview dulu, lalu simpan)
        Route::post('/saldo-awal-simpanan/preview', [SaldoAwalSimpananController::class, 'preview'])->name('saldo-awal-simpanan.preview');
        Route::post('/saldo-awal-simpanan/simpan', [SaldoAwalSimpananController::class, 'simpan'])->name('saldo-awal-simpanan.simpan');

        // // BARU - Pindahkan bag ke cell simpanan (1C01-1C06) + daftar tujuannya.
        // // Middleware grup ini sudah membatasi ke admin_gudang & supervisor_gudang,
        // // dan transfer() mengecek ulang role di server.
        Route::get('/tujuan-simpanan', [StockController::class, 'tujuanSimpanan'])->name('tujuan-simpanan');
        Route::get('/tujuan-produk', [StockController::class, 'tujuanProduk'])->name('tujuan-produk');
        Route::post('/transfer', [StockController::class, 'transfer'])->name('transfer');

        // Baru: detail batch inbound per cell (dipanggil saat baris di-expand)
        Route::get('/{cell}/batches', [StockController::class, 'batches'])->name('batches');
    });
});

Route::prefix('warehouse/outbound')->name('warehouse.outbound.')->group(function () {
    Route::get('/login', [WarehouseOutboundAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WarehouseOutboundAuthController::class, 'login'])->name('login.attempt');

    Route::middleware(['auth:tally', 'role:checker', 'no-cache'])->group(function () {
        Route::post('/logout', [WarehouseOutboundAuthController::class, 'logout'])->name('logout');

        Route::get('/', [OutboundController::class, 'index'])->name('index');
        Route::get('/cells', [OutboundController::class, 'listCellsWithStock'])->name('cells');
        Route::get('/cells/{cell}', [OutboundController::class, 'getCellContents'])->name('cells.show');
        Route::post('/', [OutboundController::class, 'store'])->name('store');

        // BARU - Outbound Fresh (1 halaman sama dengan Frozen di atas,
        // dibedakan lewat toggle tab di frontend - guard & middleware
        // sengaja disamakan persis dengan grup checker Frozen).
        Route::prefix('fresh')->name('fresh.')->group(function () {
            Route::get('/purchase-orders', [OutboundFreshController::class, 'listPurchaseOrdersWithFreshStock'])->name('purchase-orders');
            Route::get('/purchase-orders/{noPo}/items', [OutboundFreshController::class, 'getPoItems'])->name('purchase-orders.items');
            Route::post('/', [OutboundFreshController::class, 'store'])->name('store');
        });
    });

    // BARU - Riwayat Outbound (Frozen & Fresh gabung 1 halaman dengan
    // tab). Role lebih luas - Admin/Supervisor Gudang perlu bisa ikut
    // lihat tanpa perlu akun checker.
    Route::middleware(['auth:tally', 'role:checker,admin_gudang,supervisor_gudang', 'no-cache'])->group(function () {
        Route::get('/history', [OutboundController::class, 'history'])->name('history');
        Route::get('/history/data', [OutboundController::class, 'historyData'])->name('history.data');
        Route::get('/history/{shipment}', [OutboundController::class, 'historyDetail'])->name('history.detail');

        // BARU - Riwayat Outbound Fresh, endpoint data terpisah supaya
        // tidak collide dengan route-model-binding {shipment} Frozen
        // di atas (beda model: OutboundShipment vs OutboundFreshShipment).
        Route::prefix('fresh')->name('fresh.')->group(function () {
            Route::get('/history/data', [OutboundFreshController::class, 'historyData'])->name('history.data');
            Route::get('/history/{outboundFreshShipment}', [OutboundFreshController::class, 'historyDetail'])->name('history.detail');
        });
    });
});



// ==================== TALLY PRO ====================
Route::prefix('tally-pro')->name('tally.')->group(function () {

    Route::middleware('guest.tally')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    });

    Route::middleware(['auth:tally', 'role:tally,foreman', 'no-cache'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/input', [TallyInputController::class, 'index'])->name('input');
        Route::post('/input', [TallyInputController::class, 'store'])->name('input.store');

        Route::get('/rekap', [RekapController::class, 'index'])->name('rekap');
        Route::post('/rekap/verify-signature', [RekapController::class, 'verifySignature'])->name('rekap.verify-signature');
    });
});

// ==================== SERAH TERIMA PRODUKSI ====================
Route::prefix('serah-terima')->name('serahterima.')->group(function () {

    Route::middleware('guest.serahterima')->group(function () {
        Route::get('/login', [SerahTerimaAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [SerahTerimaAuthController::class, 'login'])->name('login.attempt');
    });

    // Role ditambah: admin_gudang & supervisor_gudang (approval kedua sisi
    // gudang, sejajar SPV Produksi) supaya bisa akses halaman & endpoint
    // approve-admin-gudang di bawah.
    Route::middleware(['auth:tally', 'role:tally_produksi,tally_gudang,supervisor,admin_gudang,supervisor_gudang', 'no-cache'])->group(function () {
        Route::post('/logout', [SerahTerimaAuthController::class, 'logout'])->name('logout');

        Route::get('/', [SerahTerimaController::class, 'index'])->name('index');
        Route::get('/data', [SerahTerimaController::class, 'data'])->name('data');
        Route::get('/simpanan', [SerahTerimaController::class, 'simpanan'])->name('simpanan');

        // --- BARU: Reservasi Cell oleh TWH (sebelum TPR input batch) ---
        Route::get('/cells', [SerahTerimaController::class, 'listCells'])->name('cells.index');
        Route::post('/cell-reservations', [SerahTerimaController::class, 'storeCellReservation'])->name('cell-reservations.store');
        Route::get('/cell-reservations', [SerahTerimaController::class, 'listCellReservations'])->name('cell-reservations.index');
        Route::delete('/cell-reservations/{reservation}', [SerahTerimaController::class, 'cancelCellReservation'])->name('cell-reservations.cancel');

        Route::post('/batches', [SerahTerimaController::class, 'store'])->name('batches.store');
        Route::put('/batches/{batch}', [SerahTerimaController::class, 'update'])->name('batches.update');
        Route::post('/batches/{batch}/bag/verify-all', [SerahTerimaController::class, 'verifyAllBags'])->name('batches.bag.verify-all');
        Route::post('/batches/{batch}/koreksi-kg', [SerahTerimaController::class, 'koreksiKg'])->name('batches.koreksi-kg');
        Route::post('/batches/{batch}/bag/{bagIndex}', [SerahTerimaController::class, 'updateBagStatus'])->name('batches.bag.update');

        // --- DIHAPUS: route finalize (kode_cell manual) sudah tidak dipakai,
        // digantikan alur reservasi Cell di atas ---
        // Route::post('/batches/{batch}/finalize', [SerahTerimaController::class, 'finalize'])->name('batches.finalize');

        // --- DIUBAH: approve() lama dipecah jadi 2 approval independen ---
        Route::post('/batches/{batch}/approve-admin-gudang', [SerahTerimaController::class, 'approveAdminGudang'])->name('batches.approve-admin-gudang');
        Route::post('/batches/{batch}/approve-spv', [SerahTerimaController::class, 'approveSpv'])->name('batches.approve-spv');

        Route::delete('/batches/{batch}', [SerahTerimaController::class, 'destroy'])->name('batches.destroy');
    });

    // --- BARU: Dashboard Rekap - KHUSUS Supervisor (SPV Produksi) &
    // Supervisor Gudang (SPVG). Dipisah dari grup role di atas supaya
    // role lain (tally_produksi, tally_gudang, admin_gudang) tidak bisa
    // akses walau tahu/ketik URL-nya langsung.
    Route::middleware(['auth:tally', 'role:supervisor,supervisor_gudang', 'no-cache'])->group(function () {
        Route::get('/dashboard', [SerahTerimaController::class, 'dashboard'])->name('dashboard');
        Route::get('/dashboard-data', [SerahTerimaController::class, 'dashboardData'])->name('dashboard-data');
    });
});

// ==================== UNIFORMITY LIVE BIRDS ====================
// Tidak ada login/guard di modul ini (sesuai aslinya) - akses terbuka.
// Form Input dikunci pakai PIN (verify-pin), dan tanda tangan Export
// dikunci pakai ID+password role foreman (verify-signature).
Route::prefix('uniformity')->name('uniformity.')->group(function () {
    Route::get('/', [UniformityController::class, 'index'])->name('index');
    Route::get('/export', [UniformityController::class, 'exportPage'])->name('export');
    Route::get('/data', [UniformityController::class, 'data'])->name('data');
    Route::get('/po-list', [UniformityController::class, 'poList'])->name('po-list');
    Route::get('/dta-by-rit', [UniformityController::class, 'dtaByRit'])->name('dta-by-rit');
    Route::get('/rekap', [UniformityController::class, 'rekap'])->name('rekap');
    Route::get('/export-excel', [UniformityController::class, 'exportExcel'])->name('export-excel'); // ← TAMBAHAN
    Route::get('/export-samples-excel', [UniformityController::class, 'exportSamplesExcel'])->name('export-samples-excel');
    Route::post('/verify-pin', [UniformityController::class, 'verifyPin'])->name('verify-pin');
    Route::get('/rits/samples', [UniformityController::class, 'samples'])->name('rits.samples');
    Route::get('/rits/samples-bulk', [UniformityController::class, 'samplesBulk'])->name('rits.samples-bulk');
    Route::post('/rits', [UniformityController::class, 'store'])->name('rits.store');
    Route::post('/verify-signature', [UniformityController::class, 'verifySignature'])->name('verify-signature');
});
// ==================== REPORT HARIAN BAHAN BAKU LIVE BIRDS ====================
Route::prefix('report-lb')->name('lbreport.')->group(function () {

    // Dashboard terbuka tanpa login, sama seperti aslinya.
    Route::get('/', [LbReportController::class, 'dashboard'])->name('dashboard');
    Route::get('/rekap-data', [LbReportController::class, 'rekap'])->name('rekap-data');
    Route::get('/detail', [LbReportController::class, 'detail'])->name('detail');
    Route::get('/raw-data', [LbReportController::class, 'rawData'])->name('raw-data');
    Route::get('/raw-hanging', [LbReportController::class, 'rawHanging'])->name('raw-hanging');
    Route::get('/purchase-orders', [LbReportController::class, 'listPurchaseOrders'])->name('purchase-orders');

    Route::middleware('guest.lbreport')->group(function () {
        Route::get('/login', [LbReportAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [LbReportAuthController::class, 'login'])->name('login.attempt');
    });

    // Workspace (Input Sebelum/Setelah Bongkar + Hanging) - butuh login.
    // Pembatasan role per-aksi (misal storeSebelum cuma untuk lb_penerimaan_awal)
    // dilakukan di dalam controller lewat authorizeRole().
    Route::middleware(['auth:tally', 'role:lb_penerimaan_awal,lb_penerimaan_akhir,lb_hanging,supervisor', 'no-cache'])->group(function () {
        Route::post('/logout', [LbReportAuthController::class, 'logout'])->name('logout');
        Route::get('/workspace', [LbReportController::class, 'workspace'])->name('workspace');

        Route::post('/sebelum', [LbReportController::class, 'storeSebelum'])->name('sebelum.store');
        Route::post('/setelah', [LbReportController::class, 'storeSetelah'])->name('setelah.store');
        Route::post('/hanging', [LbReportController::class, 'storeHanging'])->name('hanging.store');

        Route::get('/daftar-rit-po', [LbReportController::class, 'daftarRitByPo'])->name('daftar-rit-po');
        Route::get('/ekor-netto-hanging', [LbReportController::class, 'ekorNettoHanging'])->name('ekor-netto-hanging');
        Route::get('/detail-hanging', [LbReportController::class, 'detailHangingLengkap'])->name('detail-hanging');
        Route::get('/ritase', [LbReportController::class, 'ritase'])->name('ritase');
    });
});

// ==================== PRODUKSI FRESH ====================
Route::prefix('produksi-fresh')->name('produksifresh.')->group(function () {

    Route::middleware('guest.produksifresh')->group(function () {
        Route::get('/login', [ProduksiFreshAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [ProduksiFreshAuthController::class, 'login'])->name('login.attempt');
    });

    Route::middleware(['auth:tally', 'role:foreman,supervisor,tally_by_product', 'no-cache'])->group(function () {
        Route::post('/logout', [ProduksiFreshAuthController::class, 'logout'])->name('logout');
        Route::get('/workspace', [ProduksiFreshController::class, 'workspace'])->name('workspace');

        Route::get('/purchase-orders', [ProduksiFreshController::class, 'listPurchaseOrders'])->name('purchase-orders');
        Route::get('/products', [ProduksiFreshController::class, 'listProducts'])->name('products');
        Route::post('/store', [ProduksiFreshController::class, 'store'])->name('store');

        Route::post('/export-xlsx', [ProduksiFreshController::class, 'exportXlsx'])->name('export-xlsx');

        // BARU - Verifikasi ID + password penandatangan untuk Cetak Form
        // Resmi. Memakai method yang sama dengan Rekap Tally Pro, tapi
        // role-nya mengikuti group Produksi Fresh ini (bukan tally,foreman)
        // supaya akun tally_by_product (TBP) tidak kena 403.
        Route::post('/verify-signature', [RekapController::class, 'verifySignature'])->name('verify-signature');

        // BARU - Riwayat data yang sudah tersimpan
        Route::get('/riwayat-data', [ProduksiFreshController::class, 'history'])->name('history');
    });
});

// ==================== DASHBOARD PRODUKSI BULANAN ====================
// Dashboard terbuka tanpa login. Simpan/Edit divalidasi stateless
// (employee_code + password role supervisor dikirim tiap request).
Route::prefix('produksi-dashboard')->name('produksi-dashboard.')->group(function () {
    Route::get('/', [ProduksiDashboardController::class, 'index'])->name('index');
    Route::get('/data', [ProduksiDashboardController::class, 'data'])->name('data');
    Route::get('/latest-update', [ProduksiDashboardController::class, 'latestUpdateInfo'])->name('latest-update');
    Route::get('/purchase-orders', [ProduksiDashboardController::class, 'listPurchaseOrders'])->name('purchase-orders');
    Route::get('/po-summary', [ProduksiDashboardController::class, 'poSummary'])->name('po-summary'); // BARU
    Route::post('/verify-signature', [ProduksiDashboardController::class, 'verifySignature'])->name('verify-signature');
    Route::post('/store', [ProduksiDashboardController::class, 'store'])->name('store');
    Route::post('/update', [ProduksiDashboardController::class, 'update'])->name('update');
});

// ==================== PRODUCTION INSIGHT ====================
// Terbuka tanpa login, READ-ONLY. Alur end-to-end per PO: Live Birds ->
// Hasil Produksi -> Produksi Fresh -> Serah Terima. Tidak ada route
// tulis (POST/PUT/DELETE) di sini.
Route::prefix('insight')->name('insight.')->group(function () {
    Route::get('/', [ProductionInsightController::class, 'index'])->name('index');
    Route::get('/data', [ProductionInsightController::class, 'data'])->name('data');
    Route::get('/po-detail', [ProductionInsightController::class, 'poDetail'])->name('po-detail');
});

Route::prefix('insight/clearance')->name('insight.clearance.')->group(function () {
    Route::get('/', [ProductionClearanceController::class, 'index'])->name('index');
    Route::get('/data', [ProductionClearanceController::class, 'data'])->name('data');
    Route::get('/riwayat', [ProductionClearanceController::class, 'riwayat'])->name('riwayat');
    Route::post('/simpan', [ProductionClearanceController::class, 'simpan'])->name('simpan');
    Route::post('/closing', [ProductionClearanceController::class, 'closing'])->middleware('throttle:10,1')->name('closing');
    Route::post('/buka-kembali', [ProductionClearanceController::class, 'bukaKembali'])->middleware('throttle:10,1')->name('buka-kembali');
});

// ==================== IT - RIWAYAT LOG AKTIVITAS ====================
Route::prefix('it')->name('it.')->group(function () {

    Route::middleware('guest.it')->group(function () {
        Route::get('/login', [ItAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [ItAuthController::class, 'login'])->name('login.attempt');
    });

    Route::middleware(['auth:tally', 'role:it', 'no-cache'])->group(function () {
        Route::post('/logout', [ItAuthController::class, 'logout'])->name('logout');

        Route::get('/', [ItController::class, 'index'])->name('index');
        Route::get('/data', [ItController::class, 'data'])->name('data');
        Route::get('/filter-options', [ItController::class, 'filterOptions'])->name('filter-options');
    });
});

// ==================== PPIC ====================
// Login terpisah. Role 'ppic' (akun PPIC01) akses penuh (menu, Planning,
// Purchase Order, Dashboard). Role 'manager' (akun MGR01) HANYA akses
// Dashboard - dipisah jadi middleware group sendiri di bawah supaya
// tetap ditolak walau URL Planning/PO diketik langsung.
Route::prefix('ppic')->name('ppic.')->group(function () {

    Route::get('/login', [PpicAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [PpicAuthController::class, 'login'])->name('login.attempt');

    // --- Akses bersama ppic & manager: menu utama (manager di-redirect
    // ke dashboard dari dalam PpicController@index) + logout + Dashboard ---
    Route::middleware(['auth:tally', 'role:ppic,manager', 'no-cache'])->group(function () {
        Route::post('/logout', [PpicAuthController::class, 'logout'])->name('logout');

        Route::get('/', [PpicController::class, 'index'])->name('index');

        // --- Dashboard ---
        Route::prefix('dashboard')->name('dashboard.')->group(function () {
            Route::get('/', [PpicDashboardController::class, 'index'])->name('index');
            Route::get('/data', [PpicDashboardController::class, 'data'])->name('data');
            Route::get('/serah-terima-data', [PpicDashboardController::class, 'serahTerimaData'])->name('serah-terima-data');
            Route::get('/serah-terima-produk-list', [PpicDashboardController::class, 'serahTerimaProdukList'])->name('serah-terima-produk-list');
         // BARU - Rincian satu PO untuk tabel Rekap Produksi Fresh (expand baris)
            Route::get('/produksi-fresh-detail', [PpicDashboardController::class, 'produksiFreshDetail'])->name('produksi-fresh-detail');
        });
    });

    // --- Khusus role ppic: Planning vs Aktual & Input PO ---
    Route::middleware(['auth:tally', 'role:ppic', 'no-cache'])->group(function () {

        // --- Planning vs Aktual ---
        Route::prefix('planning')->name('planning.')->group(function () {
            Route::get('/', [PlanningController::class, 'index'])->name('index');
            Route::get('/data', [PlanningController::class, 'data'])->name('data');
            Route::post('/', [PlanningController::class, 'store'])->name('store');
            Route::delete('/{plan}', [PlanningController::class, 'destroy'])->name('destroy');
        });

        // --- Input PO ---
        Route::prefix('purchase-order')->name('purchase-order.')->group(function () {
            Route::get('/', [PurchaseOrderController::class, 'index'])->name('index');
            Route::get('/data', [PurchaseOrderController::class, 'data'])->name('data');
            Route::get('/trashed', [PurchaseOrderController::class, 'trashed'])->name('trashed');
            Route::post('/', [PurchaseOrderController::class, 'store'])->name('store');
            Route::patch('/{purchaseOrder}', [PurchaseOrderController::class, 'updateRit'])->name('update-rit'); // <- INI
            Route::post('/{purchaseOrder}/toggle-teco', [PurchaseOrderController::class, 'toggleTeco'])->name('toggle-teco');
            Route::post('/{id}/restore', [PurchaseOrderController::class, 'restore'])->name('restore');
            Route::delete('/{id}/force', [PurchaseOrderController::class, 'forceDeletePermanent'])->name('force-delete');
            Route::delete('/{purchaseOrder}', [PurchaseOrderController::class, 'destroy'])->name('destroy');
        });
    });
});

// ==================== PGA ====================
// Login terpisah, role 'pga' (PGA01, PGA02, PGA03).
Route::prefix('pga')->name('pga.')->group(function () {

    Route::get('/login', [PgaAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [PgaAuthController::class, 'login'])->name('login.attempt');

    Route::middleware(['auth:tally', 'role:pga', 'no-cache'])->group(function () {
        Route::post('/logout', [PgaAuthController::class, 'logout'])->name('logout');

        Route::get('/', [PgaController::class, 'dashboard'])->name('index');

        Route::prefix('apar')->name('apar.')->group(function () {
            Route::get('/', [PgaAparController::class, 'index'])->name('index');
            Route::get('/qr', [PgaQrController::class, 'index'])->name('qr');
            Route::get('/{inspeksi}/foto', PgaAparFotoController::class)->whereNumber('inspeksi')->name('foto');
            Route::get('/{inspeksi}', [PgaAparController::class, 'show'])->whereNumber('inspeksi')->name('show');
            Route::get('/{inspeksi}/edit', [PgaAparController::class, 'edit'])->whereNumber('inspeksi')->name('edit');
            Route::put('/{inspeksi}', [PgaAparController::class, 'update'])->whereNumber('inspeksi')->name('update');
            Route::delete('/{inspeksi}', [PgaAparController::class, 'destroy'])->whereNumber('inspeksi')->name('destroy');
        });

        Route::prefix('training')->name('training.')->group(function () {
            Route::get('/', [PgaTrainingController::class, 'index'])->name('index');
            Route::get('/qr', [PgaQrController::class, 'training'])->name('qr');
            Route::get('/{evaluasi}', [PgaTrainingController::class, 'show'])->whereNumber('evaluasi')->name('show');
            Route::get('/{evaluasi}/edit', [PgaTrainingController::class, 'edit'])->whereNumber('evaluasi')->name('edit');
            Route::put('/{evaluasi}', [PgaTrainingController::class, 'update'])->whereNumber('evaluasi')->name('update');
            Route::delete('/{evaluasi}', [PgaTrainingController::class, 'destroy'])->whereNumber('evaluasi')->name('destroy');
        });

        Route::prefix('buku-tamu')->name('bukutamu.')->group(function () {
            Route::get('/', [PgaController::class, 'bukuTamu'])->name('index');
        });
    });
});

// ==================== FORM INSPEKSI APAR (PUBLIK - tujuan QR) ====================
// Tanpa login. Jangan ubah URL '/apar' setelah QR dicetak.
Route::prefix('apar')->name('apar.')->group(function () {
    Route::get('/', [AparInspeksiController::class, 'form'])->name('form');
    Route::post('/', [AparInspeksiController::class, 'store'])->middleware('throttle:30,1')->name('store');
    Route::get('/sukses', [AparInspeksiController::class, 'sukses'])->name('sukses');
});

// ==================== FORM EVALUASI TRAINING (PUBLIK - tujuan QR) ====================
// Tanpa login. Jangan ubah URL '/training' setelah QR dicetak.
Route::prefix('training')->name('training.')->group(function () {
    Route::get('/', [TrainingEvaluasiController::class, 'form'])->name('form');
    Route::post('/', [TrainingEvaluasiController::class, 'store'])->middleware('throttle:120,1')->name('store');
    Route::get('/sukses', [TrainingEvaluasiController::class, 'sukses'])->name('sukses');
});

// ==================== TRACEABILITY ====================
// Terbuka tanpa login, hanya membaca data.
Route::prefix('traceability')->name('traceability.')->group(function () {
    Route::get('/', [TraceabilityController::class, 'index'])->name('index');
    Route::get('/search', [TraceabilityController::class, 'search'])->name('search');
    Route::get('/frozen/{shipment}', [TraceabilityController::class, 'frozen'])->whereNumber('shipment')->name('frozen');
    Route::get('/fresh/{outboundFreshShipment}', [TraceabilityController::class, 'fresh'])->whereNumber('outboundFreshShipment')->name('fresh');
});