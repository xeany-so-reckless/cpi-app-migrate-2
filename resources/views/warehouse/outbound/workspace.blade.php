<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Outbound - CPI App Migrate</title>
    @include('partials.favicon')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f8f4ee;
            --surface: #ffffff;
            --surface-hover: #fbf6ee;
            --line: #ede2d3;
            --amber: #c2701a;
            --amber-dim: #9a5813;
            --amber-soft: #fbead6;
            --hazard: #d97706;
            --danger: #dc2626;
            --success: #16a34a;
            --text: #16232e;
            --muted: #7a6f60;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background: var(--bg); color: var(--text); }
        .mono { font-family: 'JetBrains Mono', monospace; }

        nav {
            display: flex; justify-content: space-between; align-items: center;
            padding: 14px 5%;
            background: var(--surface);
            border-bottom: 1px solid var(--line);
            position: sticky; top: 0; z-index: 1000;
        }
        .logo { display: flex; align-items: center; gap: 12px; font-weight: 700; font-size: 1.05rem; color: var(--text); }
        .logo img { height: 38px; border-radius: 6px; padding: 3px 6px; }

        .page-header { padding: 30px 5% 18px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 14px; }
        .page-eyebrow {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.7rem;
            color: var(--amber-dim);
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .page-title {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 800;
            font-size: 2.4rem;
            text-transform: uppercase;
            letter-spacing: -0.3px;
            color: var(--text);
        }

        /* Toggle Tab Frozen / Fresh */
        .tab-toggle {
            display: inline-flex; background: var(--surface); border: 1px solid var(--line);
            border-radius: 11px; padding: 4px; gap: 4px;
        }
        .tab-toggle button {
            border: none; background: transparent; cursor: pointer;
            padding: 9px 20px; border-radius: 8px; font-weight: 700; font-size: 0.85rem;
            color: var(--muted); transition: all .15s ease;
            font-family: 'Inter', sans-serif;
        }
        .tab-toggle button.active { background: var(--amber); color: #fff; }
        .tab-toggle button:not(.active):hover { background: var(--surface-hover); color: var(--amber-dim); }

        .btn {
            border: none; border-radius: 9px; padding: 10px 18px;
            font-size: 0.85rem; font-weight: 700; cursor: pointer;
            transition: all .15s ease; display: inline-flex; align-items: center; gap: 6px;
        }
        .btn-amber { background: var(--amber); color: #fff; }
        .btn-amber:hover { background: var(--amber-dim); }
        .btn-outline { background: #fff; color: var(--muted); border: 1px solid var(--line); }
        .btn-outline:hover { border-color: var(--amber); color: var(--amber-dim); }
        .btn-danger-outline { background: #fff; color: var(--danger); border: 1px solid #f3caca; }
        .btn-danger-outline:hover { background: #fef2f2; }
        .btn:disabled { opacity: .5; cursor: not-allowed; }

        .container { padding: 0 5% 60px; max-width: 1100px; margin: 0 auto; }
        .card {
            background: var(--surface); border: 1px solid var(--line); border-radius: 14px;
            padding: 24px; margin-bottom: 22px;
        }
        .card-title {
            font-family: 'Barlow Condensed', sans-serif; font-weight: 800; font-size: 1.15rem;
            text-transform: uppercase; letter-spacing: .3px; margin-bottom: 16px;
            display: flex; align-items: center; gap: 8px; color: var(--text);
        }
        .card-title .material-symbols-outlined { color: var(--amber); font-size: 22px; }

        label {
            font-weight: 700; font-size: 0.75rem; color: var(--muted);
            text-transform: uppercase; letter-spacing: .4px; margin-bottom: 6px; display: block;
        }
        .form-control, select.form-control {
            width: 100%; height: 46px; border-radius: 9px; border: 1px solid var(--line);
            padding: 0 13px; font-size: 0.9rem; color: var(--text); background: #fff;
        }
        .form-control:focus { outline: none; border-color: var(--amber); box-shadow: 0 0 0 3px var(--amber-soft); }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 6px; }

        .cell-picker-row { display: flex; gap: 10px; align-items: flex-end; margin-bottom: 16px; }
        .cell-picker-row > div:first-child { flex: 1; }

        .bag-list { border: 1px solid var(--line); border-radius: 10px; overflow: hidden; margin-bottom: 14px; }
        .bag-item {
            display: flex; align-items: center; gap: 12px; padding: 12px 14px;
            border-bottom: 1px solid var(--line); font-size: 0.85rem; flex-wrap: wrap;
        }
        .bag-item:last-child { border-bottom: none; }
        .bag-item:hover { background: var(--surface-hover); }
        .bag-item input[type="checkbox"] { width: 18px; height: 18px; accent-color: var(--amber); cursor: pointer; }
        .bag-chip {
            font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: 0.75rem;
            color: var(--amber-dim); background: var(--amber-soft); padding: 2px 8px; border-radius: 5px;
        }
        .bag-meta { color: var(--muted); font-size: 0.78rem; }
        .bag-kg { margin-left: auto; font-family: 'JetBrains Mono', monospace; font-weight: 700; }
        .bag-generic-badge {
            font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: .5px;
            color: var(--hazard); background: #fef3e2; padding: 2px 7px; border-radius: 5px;
        }
        .bag-empty { padding: 20px; text-align: center; color: var(--muted); font-size: 0.85rem; }

        /* Stock Adjustment: ambil sebagian per warna, kg manual per bag */
        .sa-block { padding: 14px; border-bottom: 1px solid var(--line); font-size: 0.85rem; }
        .sa-block:last-child { border-bottom: none; }
        .sa-head { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 4px; }
        .sa-hint { font-size: 0.75rem; color: var(--muted); margin-bottom: 8px; }
        .sa-warna { border-top: 1px dashed var(--line); padding: 10px 0; }
        .sa-warna-head { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .sa-warna-head .sa-sisa { min-width: 90px; }
        .sa-ambil { display: inline-flex; align-items: center; gap: 8px; margin-left: auto; font-size: 0.78rem; font-weight: 700; color: var(--muted); }
        .sa-ambil .form-control { width: 90px; height: 40px; text-align: center; }
        .sa-kg-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; }
        .sa-kg-grid:not(:empty) { margin-top: 10px; }
        .sa-kg-grid label { text-transform: none; letter-spacing: 0; margin-bottom: 4px; }
        .sa-kg-grid .form-control { height: 42px; text-align: right; font-family: 'JetBrains Mono', monospace; font-weight: 700; }
        .form-control.sa-invalid { border-color: var(--danger); background: #fef2f2; }
        .sa-total { border-top: 1px solid var(--line); padding-top: 10px; color: var(--muted); }
        .sa-total b { color: var(--text); font-family: 'JetBrains Mono', monospace; }
        .do-sa-detail { font-size: 0.75rem; color: var(--muted); margin-top: 6px; line-height: 1.5; }

        /* BARU - Warna karung (kuartal produksi). Selalu ada teks, bukan cuma warna. */
        .warna-badge {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: 0.7rem; font-weight: 700; padding: 2px 8px; border-radius: 999px;
            border: 1px solid var(--line); background: #fff; color: var(--text); white-space: nowrap;
        }
        .warna-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }
        .warna-merah  .warna-dot { background: #dc2626; }
        .warna-biru   .warna-dot { background: #2563eb; }
        .warna-hijau  .warna-dot { background: #16a34a; }
        .warna-kuning .warna-dot { background: #eab308; }
        .warna-group { display: inline-flex; flex-wrap: wrap; gap: 6px; }

        /* Kartu Tir: 1 kartu per Tir, 1 input per produk */
        .tir-card { padding: 14px; border-bottom: 1px solid var(--line); }
        .tir-card:last-child { border-bottom: none; }
        .tir-card-head { display: flex; align-items: center; gap: 12px; margin-bottom: 10px; }
        .tir-card-head .tir-sub { margin-left: auto; font-size: 0.78rem; color: var(--muted); }
        .tir-card-head .tir-sub b { color: var(--text); font-family: 'JetBrains Mono', monospace; }
        .tir-card-body { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; }
        .tir-card-body label {
            text-transform: none; letter-spacing: 0; font-size: 0.78rem; font-weight: 600;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .tir-sisa { font-size: 0.7rem; color: var(--muted); margin-top: 4px; font-family: 'JetBrains Mono', monospace; }
        .tir-empty { display: none; font-size: 0.8rem; color: var(--muted); padding: 4px 0; }
        .tir-compare { margin-top: 14px; font-size: 0.8rem; }
        .tir-compare-title {
            font-family: 'JetBrains Mono', monospace; font-size: 0.65rem; letter-spacing: 1px;
            text-transform: uppercase; color: var(--muted); margin-bottom: 4px;
        }
        .tir-compare-row {
            display: flex; justify-content: space-between; gap: 12px; padding: 5px 0;
            border-top: 1px dashed var(--line); color: var(--muted);
        }
        .tir-compare-row.diff { color: var(--hazard); font-weight: 700; }

        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        thead th {
            text-align: left; font-size: 0.68rem; color: var(--muted); text-transform: uppercase;
            letter-spacing: .5px; padding: 10px 12px; border-bottom: 1px solid var(--line);
        }
        tbody td { padding: 12px; border-bottom: 1px solid var(--line); vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        .num { font-family: 'JetBrains Mono', monospace; text-align: right; }
        .empty-state { text-align: center; padding: 30px; color: var(--muted); font-size: 0.85rem; }

        .summary-total { display: flex; gap: 24px; padding: 14px 4px 4px; font-size: 0.85rem; color: var(--muted); }
        .summary-total b { color: var(--text); font-family: 'JetBrains Mono', monospace; }

        .save-bar {
            position: sticky; bottom: 0; background: var(--surface); border-top: 1px solid var(--line);
            padding: 16px 5%; display: flex; justify-content: flex-end; gap: 10px; margin: 0 -5%;
        }

        /* Pencarian Kode Cell (Tom Select) */
        .ts-wrapper.form-control { height: auto; padding: 0; border: none; box-shadow: none; background: transparent; }
        .ts-wrapper .ts-control {
            min-height: 46px; border-radius: 9px; border: 1px solid var(--line);
            padding: 12px 34px 12px 13px; font-size: 0.9rem; color: var(--text); box-shadow: none;
        }
        .ts-wrapper.focus .ts-control { border-color: var(--amber); box-shadow: 0 0 0 3px var(--amber-soft); }
        .ts-wrapper .ts-control input { font-size: 0.9rem; }
        .ts-dropdown { font-size: 0.88rem; border-color: var(--line); z-index: 900; }
        .ts-dropdown .option { padding: 10px 13px; }
        .ts-dropdown .active { background: var(--amber-soft); color: var(--text); }
        .cell-picker-row > div:first-child { min-width: 0; }
        @media (max-width: 560px) {
            .cell-picker-row { flex-direction: column; align-items: stretch; }
        }

        /* Cell di draft yang stocknya sudah berubah */
        .do-masalah { font-size: 0.75rem; color: var(--danger); font-weight: 700; margin-top: 6px; line-height: 1.5; }
        .do-cek { font-size: 0.75rem; color: var(--hazard); font-weight: 700; margin-top: 6px; }
    </style>
</head>
<body>

@php
    $currentUser = auth()->guard('tally')->user();
@endphp

<nav>
    <div class="logo">
        <img src="{{ asset('images/logo.png') }}" alt="Logo" style="height:38px; background:#fff;">
        <span>OUTBOUND</span>
    </div>
    <div style="display:flex; align-items:center; gap:16px;">
    <a href="{{ route('warehouse.outbound.history') }}" style="color: var(--muted); text-decoration:none; font-size:0.82rem; font-weight:600;">Riwayat</a>
    <span class="mono" style="font-size:0.78rem; color: var(--muted);">{{ $currentUser->name }}</span>
    <form id="logoutForm" method="POST" action="{{ route('warehouse.outbound.logout') }}">
            @csrf
            <button type="button" class="btn btn-danger-outline" onclick="confirmLogout()">Keluar</button>
        </form>
    </div>
</nav>

<div class="page-header">
    <div>
        <div class="page-eyebrow">Checker &middot; Barang Keluar</div>
        <div class="page-title">Input Outbound</div>
    </div>

    {{-- Toggle Tab Frozen / Fresh --}}
    <div class="tab-toggle" id="tabToggle">
        <button type="button" class="active" data-tab="frozen" onclick="setActiveTab('frozen')">Frozen</button>
        <button type="button" data-tab="fresh" onclick="setActiveTab('fresh')">Fresh</button>
    </div>
</div>

<div class="container">

    {{-- ============================================================ --}}
    {{-- ====================  PANEL FROZEN  ========================= --}}
    {{-- ============================================================ --}}
    <div id="panelFrozen">

        {{-- ==================== FORM HEADER DO ==================== --}}
        <div class="card">
            <div class="card-title"><span class="material-symbols-outlined">assignment</span> Data Pengiriman (DO)</div>
            <div class="form-grid">
                <div><label>Tanggal</label><input type="date" id="f_tanggal" class="form-control"></div>
                <div><label>No DO</label><input type="text" id="f_no_do" class="form-control" style="text-transform:uppercase;" oninput="this.value=this.value.toUpperCase()"></div>
                <div><label>Nama Customer</label><input type="text" id="f_nama_customer" class="form-control"></div>
                <div><label>Jam Muat</label><input type="time" id="f_jam_muat" class="form-control"></div>
                <div><label>No Polisi</label><input type="text" id="f_no_pol" class="form-control" style="text-transform:uppercase;" oninput="this.value=this.value.toUpperCase()"></div>
                <div><label>Nama Driver</label><input type="text" id="f_nama_driver" class="form-control"></div>
            </div>
        </div>

        {{-- ==================== PILIH CELL + CHECKLIST BAG ==================== --}}
        <div class="card">
            <div class="card-title"><span class="material-symbols-outlined">grid_view</span> Tambah Cell yang Dimuat</div>

            <div class="cell-picker-row">
                <div>
                    <label>Kode Cell</label>
                    <select id="cellPicker" class="form-control">
                        <option value="">-- Pilih Kode Cell --</option>
                    </select>
                </div>
                <button class="btn btn-outline" onclick="loadCellOptions()">
                    <span class="material-symbols-outlined" style="font-size:16px;">refresh</span> Muat Ulang
                </button>
            </div>

            <div id="cellDetailPanel" style="display:none;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                    <div class="mono" style="font-size:0.85rem;">
                        Isi Cell <span id="detailKodeCell" class="bag-chip"></span>
                        <span id="detailProdukNama" class="bag-meta" style="margin-left:6px;"></span>
                    </div>
                    <button class="btn btn-outline" onclick="okAllBags()">
                        <span class="material-symbols-outlined" style="font-size:16px;">done_all</span> OK ALL
                    </button>
                </div>

                <div class="bag-list" id="bagListContainer">
                    <div class="bag-empty">Memuat isi cell...</div>
                </div>

                <div style="text-align:right;">
                    <button class="btn btn-amber" id="btnAddCellToDo" onclick="addCellToDo()">
                        <span class="material-symbols-outlined" style="font-size:16px;">add</span> Tambahkan Cell Ini ke DO
                    </button>
                </div>
            </div>
        </div>

        {{-- ==================== DATA TIR (OPSIONAL - KHUSUS TRUK BESAR) ==================== --}}
        <div class="card">
            <div class="card-title"><span class="material-symbols-outlined">local_shipping</span> Data Tir (Opsional)</div>
            <p style="font-size:0.82rem; color:var(--muted); margin-bottom:14px;">
                Isi kalau truk besar (misal tronton) - kosongkan kalau customer pakai mobil kecil.
                Daftar produk diambil dari Cell yang sudah ditambahkan ke DO. Satu Tir boleh berisi lebih dari satu produk -
                isi jumlah bag tiap produk, kosongkan kalau produk itu tidak ada di Tir tersebut.
                Produk yang sudah teralokasi penuh di Tir lain otomatis disembunyikan.
            </p>

            <div class="bag-list" id="tirListContainer">
                <div class="bag-empty">Belum ada Tir ditambahkan.</div>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:6px;">
                <button class="btn btn-outline" id="btnAddTir" onclick="addTirRow()">
                    <span class="material-symbols-outlined" style="font-size:16px;">add</span> Tambah Tir
                </button>
                <div class="mono" style="font-size:0.85rem; color:var(--muted);">
                    Total Bag (Tir): <b id="tirTotalBag" style="color:var(--text);">0</b>
                </div>
            </div>

            <div class="tir-compare" id="tirCompare"></div>
        </div>

        {{-- ==================== DAFTAR CELL DALAM DO INI ==================== --}}
        <div class="card">
            <div class="card-title"><span class="material-symbols-outlined">checklist</span> Cell dalam DO Ini</div>
            <table>
                <thead>
                    <tr>
                        <th>Kode Cell</th>
                        <th>Nama Item</th>
                        <th class="num">Jumlah Bag</th>
                        <th class="num">Total Kg</th>
                        <th style="width:60px;"></th>
                    </tr>
                </thead>
                <tbody id="doCellTableBody">
                    <tr><td colspan="5" class="empty-state">Belum ada Cell yang ditambahkan.</td></tr>
                </tbody>
            </table>
            <div class="summary-total">
                <div>Total Bag: <b id="grandTotalBag">0</b></div>
                <div>Total Kg: <b id="grandTotalKg">0</b></div>
            </div>
        </div>

    </div>

    {{-- ============================================================ --}}
    {{-- ====================   PANEL FRESH   ========================= --}}
    {{-- ============================================================ --}}
    <div id="panelFresh" style="display:none;">

        {{-- ==================== FORM HEADER PO ==================== --}}
        <div class="card">
            <div class="card-title"><span class="material-symbols-outlined">assignment</span> Data Pengiriman (PO)</div>
            <div class="form-grid">
                <div><label>Tanggal</label><input type="date" id="fr_tanggal" class="form-control"></div>
                <div>
                    <label>No PO</label>
                    <select id="fr_no_po" class="form-control" onchange="onFreshPoPicked(this.value)">
                        <option value="">-- Pilih No PO --</option>
                    </select>
                </div>
                <div><label>Nama Customer</label><input type="text" id="fr_nama_customer" class="form-control"></div>
                <div><label>Jam Muat</label><input type="time" id="fr_jam_muat" class="form-control"></div>
                <div><label>No Polisi</label><input type="text" id="fr_no_pol" class="form-control" style="text-transform:uppercase;" oninput="this.value=this.value.toUpperCase()"></div>
                <div><label>Nama Driver</label><input type="text" id="fr_nama_driver" class="form-control"></div>
            </div>
        </div>

        {{-- ==================== CHECKLIST ITEM PRODUKSI FRESH UNTUK PO INI ==================== --}}
        <div class="card">
            <div class="card-title"><span class="material-symbols-outlined">checklist</span> Item Produksi Fresh untuk PO Ini</div>
            <p style="font-size:0.82rem; color:var(--muted); margin-bottom:14px;">
                Pilih No PO dulu di atas - daftar item hasil Produksi Fresh (yang belum pernah di-outbound) akan muncul di sini. Centang item yang benar-benar dimuat.
            </p>

            <div id="freshItemPanel" style="display:none;">
                <div style="display:flex; justify-content:flex-end; margin-bottom:10px;">
                    <button class="btn btn-outline" onclick="okAllFreshItems()">
                        <span class="material-symbols-outlined" style="font-size:16px;">done_all</span> OK ALL
                    </button>
                </div>

                <div class="bag-list" id="freshItemListContainer">
                    <div class="bag-empty">Memuat item...</div>
                </div>

                <div class="summary-total">
                    <div>Jumlah Item Dicentang: <b id="freshTotalItem">0</b></div>
                    <div>Total Qty: <b id="freshTotalQty">0</b></div>
                </div>
            </div>

            <div id="freshItemEmptyState" class="empty-state">Belum ada No PO dipilih.</div>
        </div>

    </div>

</div>

<div class="save-bar">
    <button class="btn btn-outline" onclick="resetForm()">Reset</button>
    <button class="btn btn-amber" id="btnSave" onclick="submitOutbound()">
        <span class="material-symbols-outlined" style="font-size:18px;">save</span> Simpan (Selesai Muat)
    </button>
</div>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    // Tab aktif saat ini: 'frozen' atau 'fresh'. Menentukan panel
    // mana yang ditampilkan dan fungsi submit/reset mana yang dipanggil
    // dari 1 save-bar yang dipakai bersama.
    let activeTab = 'frozen';

    function setActiveTab(tab) {
        activeTab = tab;
        tulisStorage('tab', tab);

        document.getElementById('panelFrozen').style.display = tab === 'frozen' ? 'block' : 'none';
        document.getElementById('panelFresh').style.display = tab === 'fresh' ? 'block' : 'none';

        document.querySelectorAll('#tabToggle button').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.tab === tab);
        });
    }

    // State DO (Frozen) yang sedang dibangun di sisi client
    // REVISI 2: tiap cell sekarang membawa produkId & produkNama, dipakai
    // untuk membentuk daftar produk di Data Tir.
    let doCells = []; // [{ cellId, kodeCell, produkId, produkNama, bags: [...], totalBag, totalKg }]
    // REVISI 2: tiap Tir berisi jumlah bag PER PRODUK.
    // items = { [produkKey]: jumlahBag } - produkKey = id produk (string) atau 'adj'.
    let tirRows = []; // [{ items: { '5': 8, '7': 4 } }] - urutan array = label Tir 1, Tir 2, dst
    let currentCell = null; // cell yang sedang dibuka detailnya
    let currentBags = []; // hasil availableBags() untuk currentCell
    let cellOptionsCache = [];

    // State PO (Fresh) yang sedang dibangun di sisi client
    let freshItems = []; // hasil getPoItems() untuk No PO yang sedang dipilih
    let freshPoOptionsCache = [];

    // Tanggal hari ini menurut waktu perangkat. Tidak memakai toISOString()
    // karena itu UTC: sebelum jam 07.00 WIB hasilnya tanggal kemarin.
    function hariIni() {
        const d = new Date();
        const dua = n => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${dua(d.getMonth() + 1)}-${dua(d.getDate())}`;
    }

    async function apiFetch(url, options = {}) {
        const response = await fetch(url, {
            ...options,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                ...(options.headers || {}),
            },
        });
        const data = await response.json().catch(() => null);
        if (!response.ok) {
            const error = new Error(data?.message || 'Terjadi kesalahan pada server.');
            error.status = response.status;
            throw error;
        }
        // Status OK tapi bukan JSON = hasilnya tidak bisa dipastikan
        if (data === null) {
            throw new Error('Balasan server tidak bisa dibaca.');
        }
        return data;
    }

    function escHtml(s) {
        return String(s ?? '')
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function confirmLogout() {
        Swal.fire({
            title: 'Keluar dari Sistem?',
            html: '<div style="font-size:14px;color:#7a6f60;">Anda akan keluar dari <b>Outbound</b>.</div>',
            icon: 'question',
            showCancelButton: true,
            reverseButtons: true,
            confirmButtonText: 'Ya, Keluar',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#7a6f60',
        }).then((result) => {
            if (result.isConfirmed) document.getElementById('logoutForm').submit();
        });
    }

    // ==================== LOAD DROPDOWN CELL (FROZEN) ====================
    // Dropdown Kode Cell bisa diketik (cari kode cell atau nama produk).
    // Kalau CDN Tom Select gagal dimuat, otomatis jadi dropdown biasa.
    let cellSelect = null;      // instance Tom Select
    let cellLoadSeq = 0;        // supaya balasan request lama diabaikan
    let cellDetailSeq = 0;

    function initCellPicker() {
        const el = document.getElementById('cellPicker');

        if (!window.TomSelect) {
            el.addEventListener('change', () => onCellPicked(el.value));
            return;
        }

        cellSelect = new TomSelect(el, {
            maxOptions: null, // tampilkan semua cell, bukan hanya 50 pertama
            allowEmptyOption: false,
            placeholder: 'Ketik kode cell / nama produk...',
            searchField: ['text'],
            sortField: [{ field: '$score' }, { field: '$order' }],
            selectOnTab: true,
            render: {
                no_results: () => '<div class="no-results" style="padding:10px 13px;">Cell tidak ditemukan.</div>',
            },
            onChange: value => onCellPicked(value),
        });
    }

    function setCellPickerOptions(items, placeholder) {
        if (cellSelect) {
            cellSelect.clear(true);
            cellSelect.clearOptions();
            cellSelect.addOptions(items);
            cellSelect.settings.placeholder = placeholder;
            cellSelect.inputState();
            cellSelect.control_input.setAttribute('placeholder', placeholder);
            cellSelect.refreshOptions(false);
            return;
        }

        const select = document.getElementById('cellPicker');
        select.innerHTML = `<option value="">${escHtml(placeholder)}</option>` + items.map(i =>
            `<option value="${i.value}">${escHtml(i.text)}</option>`
        ).join('');
    }

    function setCellPickerValue(value) {
        if (cellSelect) cellSelect.setValue(value, true); // true = tidak memicu onChange
        else document.getElementById('cellPicker').value = value;
    }

    async function loadCellOptions() {
        const seq = ++cellLoadSeq;
        setCellPickerOptions([], 'Memuat daftar cell...');
        try {
            const list = await apiFetch('{{ route("warehouse.outbound.cells") }}');
            if (seq !== cellLoadSeq) return true;
            cellOptionsCache = list;

            const dipakai = new Set(doCells.map(c => c.cellId));
            const tersedia = list.filter(c => !dipakai.has(c.id));

            setCellPickerOptions(
                tersedia.map(c => ({
                    value: String(c.id),
                    text: `${c.kodeCell} · ${c.produkNama ?? 'Stock Adjustment'} (${c.stockBag} Bag / ${c.stockKg} Kg)`,
                })),
                tersedia.length === 0 ? 'Tidak ada cell tersedia' : 'Ketik kode cell / nama produk...'
            );

            // Cell yang sedang dibuka tetap terpilih setelah daftar dimuat ulang
            if (currentCell) setCellPickerValue(String(currentCell.id));
            return true;
        } catch (err) {
            if (seq === cellLoadSeq) setCellPickerOptions([], `Gagal memuat: ${err.message}`);
            return false;
        }
    }

    // ==================== KLIK / PILIH 1 CELL -> TAMPILKAN ISI (FROZEN) ====================
    // Mengembalikan true kalau isi cell berhasil ditampilkan.
    async function onCellPicked(cellId) {
        const seq = ++cellDetailSeq;
        const panel = document.getElementById('cellDetailPanel');
        const container = document.getElementById('bagListContainer');

        currentCell = null;
        currentBags = [];

        // Pilihan draft yang belum terpasang hanya berlaku untuk cell yang sama
        if (!cellId || (tertundaCell && tertundaCell.cellId !== Number(cellId))) tertundaCell = null;

        if (!cellId) {
            panel.style.display = 'none';
            saveDraft('frozen');
            return false;
        }

        panel.style.display = 'block';
        document.getElementById('detailKodeCell').innerText = '';
        document.getElementById('detailProdukNama').innerText = '';
        container.innerHTML = `<div class="bag-empty">Memuat isi cell...</div>`;

        try {
            const res = await apiFetch(`{{ url('warehouse/outbound/cells') }}/${cellId}`);
            if (seq !== cellDetailSeq) return false;

            currentCell = res.cell;
            // _jumlah & _digits hanya dipakai baris Stock Adjustment:
            // jumlah bag yang diambil per warna, dan angka kg yang diketik per bag.
            currentBags = sortBags(res.bags.map(b => ({ ...b, _key: bagKey(b), _checked: false, _jumlah: {}, _digits: {} })));

            if (tertundaCell) {
                const berubah = pasangPilihanCell(tertundaCell);
                tertundaCell = null;
                if (berubah) catatanPulih.push(`Pilihan bag di Cell ${currentCell.kodeCell} (belum ditambahkan ke DO) berubah karena stock berubah. Cek lagi.`);
            }

            document.getElementById('detailKodeCell').innerText = currentCell.kodeCell;

            // Nama produk diambil dari cache dropdown, jadi tidak perlu request baru
            const opt = cellOptionsCache.find(c => c.id === Number(cellId));
            document.getElementById('detailProdukNama').innerText = opt ? (opt.produkNama ?? 'Stock Adjustment') : '';

            renderBagList();
            saveDraft('frozen');
            return true;
        } catch (err) {
            if (seq !== cellDetailSeq) return false;
            container.innerHTML = `<div class="bag-empty">Gagal memuat isi cell: ${escHtml(err.message)}. Pilih cell ini lagi.</div>`;
            setCellPickerValue(''); // supaya cell yang sama bisa dipilih ulang
            return false;
        }
    }

    function bagKey(b) {
        return b.type === 'generic' ? 'generic' : `${b.batch_id}-${b.nomor_bag}`;
    }

    // BARU - Urut dari bag paling ringan ke paling berat. Kg sama -> urut
    // nomor bag (lalu batch) supaya urutan stabil. Baris generik
    // ("Stock Adjustment") isinya gabungan banyak bag, jadi selalu paling bawah.
    function sortBags(bags) {
        return [...bags].sort((a, b) => {
            const ga = a.type === 'generic' ? 1 : 0;
            const gb = b.type === 'generic' ? 1 : 0;
            if (ga !== gb) return ga - gb;
            if (ga === 1) return 0;

            const kgDiff = Number(a.kg) - Number(b.kg);
            if (kgDiff !== 0) return kgDiff;

            const noDiff = Number(a.nomor_bag) - Number(b.nomor_bag);
            if (noDiff !== 0) return noDiff;

            return Number(a.batch_id) - Number(b.batch_id);
        });
    }

    // BARU - Warna karung. Selalu menampilkan teks, bukan hanya warna.
    const WARNA_LABEL = { merah: 'Merah', biru: 'Biru', hijau: 'Hijau', kuning: 'Kuning' };
    const WARNA_URUT = ['merah', 'biru', 'hijau', 'kuning'];

    function warnaBadge(warna, teks) {
        if (!warna || !WARNA_LABEL[warna]) return '';
        return `<span class="warna-badge warna-${warna}"><i class="warna-dot"></i>${teks ?? WARNA_LABEL[warna]}</span>`;
    }

    function renderBagList() {
        const container = document.getElementById('bagListContainer');

        if (currentBags.length === 0) {
            container.innerHTML = `<div class="bag-empty">Cell ini tidak memiliki bag yang tersedia untuk dikeluarkan.</div>`;
            return;
        }

        container.innerHTML = currentBags.map(b => {
            if (b.type === 'generic') return genericBlockHtml(b);

            return `
                <label class="bag-item" style="cursor:pointer;">
                    <input type="checkbox" ${b._checked ? 'checked' : ''} onchange="toggleBag('${b._key}', this.checked)">
                    <span class="bag-chip">Bag #${b.nomor_bag}</span>
                    ${warnaBadge(b.warna)}
                    <span class="bag-meta">${b.kode_produksi ?? '-'} &middot; ${b.produk ?? '-'}</span>
                    <span class="bag-kg">${Number(b.kg).toLocaleString('id-ID', {maximumFractionDigits:1})} Kg</span>
                </label>
            `;
        }).join('');

        updateGenericSummary();
    }

    // ==================== STOCK ADJUSTMENT (AMBIL SEBAGIAN) ====================
    // Checker mengisi jumlah bag per warna, lalu kg tiap bag. Angka terakhir
    // yang diketik otomatis jadi desimal: 265 -> 26.5, 250 -> 25.0.
    // 'tanpa' = bag tanpa data warna (dikirim sebagai warna null).
    const SA_TANPA = 'tanpa';
    const SA_MAX_DIGIT = 9; // 99999999.9 - mengikuti kapasitas kolom kg

    function saLabel(key) {
        return key === SA_TANPA ? 'Tanpa Warna' : WARNA_LABEL[key];
    }

    // Warna yang masih punya sisa: [{ key, sisa }]
    function saGroups(b) {
        const groups = WARNA_URUT.map(w => ({ key: w, sisa: Number(b.warna_ringkasan?.[w]?.bag || 0) }));
        groups.push({ key: SA_TANPA, sisa: Number(b.tanpa_warna_bag || 0) });
        return groups.filter(g => g.sisa > 0);
    }

    function getGenericBag() {
        return currentBags.find(b => b.type === 'generic') || null;
    }

    function saTotalDiambil(b, kecuali = null) {
        return saGroups(b).reduce((s, g) => s + (g.key === kecuali ? 0 : (b._jumlah[g.key] || 0)), 0);
    }

    // Batas ambil 1 warna: sisa warna itu, dan tidak melebihi sisa total.
    function saMaks(b, group) {
        return Math.max(0, Math.min(group.sisa, Number(b.jumlah_bag) - saTotalDiambil(b, group.key)));
    }

    // Daftar bag yang diambil, 1 elemen per bag: { key, no, digits }
    function saPilihan(b) {
        const hasil = [];
        saGroups(b).forEach(g => {
            for (let i = 0; i < (b._jumlah[g.key] || 0); i++) {
                hasil.push({ key: g.key, no: i + 1, digits: b._digits[g.key]?.[i] ?? '' });
            }
        });
        return hasil;
    }

    function digitsKeKg(digits) {
        return Number(digits || 0) / 10;
    }

    function digitsKeTeks(digits) {
        return digits ? digitsKeKg(digits).toFixed(1) : '';
    }

    function genericBlockHtml(b) {
        return `
            <div class="sa-block">
                <div class="sa-head">
                    <span class="bag-generic-badge">Stock Adjustment</span>
                    <span class="bag-meta">Sisa <b>${b.jumlah_bag}</b> bag &middot; catatan ${Number(b.kg).toLocaleString('id-ID', {maximumFractionDigits:1})} Kg</span>
                </div>
                <div class="sa-hint">Isi jumlah bag yang diambil, lalu kg tiap bag. Ketik tanpa titik: 265 menjadi 26.5, dan 25 kg bulat diketik 250.</div>

                ${saGroups(b).map(g => `
                    <div class="sa-warna">
                        <div class="sa-warna-head">
                            ${g.key === SA_TANPA ? '<span class="warna-badge">Tanpa Warna</span>' : warnaBadge(g.key)}
                            <span class="bag-meta sa-sisa">Sisa ${g.sisa} bag</span>
                            <span class="sa-ambil">Ambil
                                <input type="text" inputmode="numeric" autocomplete="off" class="form-control" id="saJumlah-${g.key}"
                                    placeholder="0" value="${b._jumlah[g.key] || ''}"
                                    oninput="updateGenericJumlah('${g.key}', this)">
                            </span>
                        </div>
                        <div class="sa-kg-grid" id="saKg-${g.key}">${saKgInputsHtml(b, g.key)}</div>
                    </div>
                `).join('')}

                <div class="sa-total">Diambil: <b id="saTotalBag">0</b> bag &middot; <b id="saTotalKg">0.0</b> Kg</div>
            </div>
        `;
    }

    function saKgInputsHtml(b, key) {
        return Array.from({ length: b._jumlah[key] || 0 }, (_, i) => `
            <div>
                <label for="saKgIn-${key}-${i}">${saLabel(key)} - Bag ${i + 1}</label>
                <input type="text" inputmode="numeric" autocomplete="off" class="form-control" id="saKgIn-${key}-${i}"
                    placeholder="0.0" value="${digitsKeTeks(b._digits[key]?.[i])}"
                    oninput="updateGenericKg('${key}', ${i}, this)">
            </div>
        `).join('');
    }

    // Hanya kolom kg warna ini yang dirender ulang, supaya fokus tidak hilang.
    // Angka kg yang sudah diketik tetap disimpan walau jumlahnya diubah.
    function updateGenericJumlah(key, input) {
        const b = getGenericBag();
        const group = b && saGroups(b).find(g => g.key === key);
        if (!group) return;

        const teks = input.value.replace(/\D/g, '');
        const n = Math.min(Number(teks || 0), saMaks(b, group));

        b._jumlah[key] = n;
        input.value = teks === '' ? '' : String(n);

        document.getElementById(`saKg-${key}`).innerHTML = saKgInputsHtml(b, key);
        updateGenericSummary();
    }

    function updateGenericKg(key, index, input) {
        const b = getGenericBag();
        if (!b) return;

        const digits = input.value.replace(/\D/g, '').replace(/^0+/, '').slice(0, SA_MAX_DIGIT);

        if (!b._digits[key]) b._digits[key] = [];
        b._digits[key][index] = digits;

        input.value = digitsKeTeks(digits);
        input.setSelectionRange(input.value.length, input.value.length); // kursor selalu di akhir
        input.classList.remove('sa-invalid');

        updateGenericSummary();
    }

    function updateGenericSummary() {
        const b = getGenericBag();
        const elBag = document.getElementById('saTotalBag');
        if (!b || !elBag) return;

        const pilihan = saPilihan(b);
        // Dijumlahkan dalam satuan 0.1 kg supaya tidak ada error pembulatan.
        const totalDigit = pilihan.reduce((s, p) => s + Number(p.digits || 0), 0);

        elBag.innerText = pilihan.length.toLocaleString('id-ID');
        document.getElementById('saTotalKg').innerText = (totalDigit / 10).toFixed(1);
    }

    function toggleBag(key, checked) {
        const bag = currentBags.find(b => b._key === key);
        if (bag) bag._checked = checked;
    }

    // Bag batch dicentang semua; untuk Stock Adjustment jumlah diisi penuh,
    // kg-nya tetap harus diketik manual.
    function okAllBags() {
        currentBags.forEach(b => {
            if (b.type !== 'generic') {
                b._checked = true;
                return;
            }

            let sisaTotal = Number(b.jumlah_bag);
            saGroups(b).forEach(g => {
                const n = Math.min(g.sisa, sisaTotal);
                b._jumlah[g.key] = n;
                sisaTotal -= n;
            });
        });
        renderBagList();
    }

    // ==================== TAMBAH CELL (YANG SUDAH DICENTANG) KE DO (FROZEN) ====================
    function addCellToDo() {
        if (!currentCell) return;

        const checked = currentBags.filter(b => b.type !== 'generic' && b._checked);
        const generic = getGenericBag();
        const pilihanSa = generic ? saPilihan(generic) : [];

        if (checked.length + pilihanSa.length === 0) {
            Swal.fire({ title: 'Belum ada bag dipilih', text: 'Centang bag, isi jumlah Stock Adjustment yang diambil, atau klik OK ALL.', icon: 'warning' });
            return;
        }

        // Semua kg Stock Adjustment wajib diisi (lebih dari 0)
        const kosong = pilihanSa.filter(p => Number(p.digits || 0) <= 0);
        if (kosong.length > 0) {
            kosong.forEach(p => document.getElementById(`saKgIn-${p.key}-${p.no - 1}`)?.classList.add('sa-invalid'));
            Swal.fire({
                title: 'Kg belum lengkap',
                text: `${kosong.length} bag Stock Adjustment belum diisi kg-nya, mulai dari ${saLabel(kosong[0].key)} - Bag ${kosong[0].no}.`,
                icon: 'warning',
            });
            return;
        }

        const totalBag = checked.length + pilihanSa.length;
        const totalKg = Math.round((
            checked.reduce((sum, b) => sum + Number(b.kg), 0)
            + pilihanSa.reduce((sum, p) => sum + digitsKeKg(p.digits), 0)
        ) * 100) / 100;

        // REVISI 2: simpan produk cell ini (dari cache dropdown) untuk daftar produk di Data Tir
        const opt = cellOptionsCache.find(c => c.id === currentCell.id);

        doCells.push({
            cellId: currentCell.id,
            kodeCell: currentCell.kodeCell,
            produkId: opt?.produkId ?? null,
            produkNama: opt?.produkNama ?? null,
            // 1 elemen = 1 bag. Stock Adjustment membawa warna & kg manual.
            bags: [
                ...checked.map(b => ({ type: 'batch', batch_id: b.batch_id, nomor_bag: b.nomor_bag })),
                ...pilihanSa.map(p => ({
                    type: 'generic',
                    warna: p.key === SA_TANPA ? null : p.key,
                    kg: digitsKeKg(p.digits),
                })),
            ],
            totalBag,
            totalKg,
        });

        // Reset panel & dropdown
        setCellPickerValue('');
        document.getElementById('cellDetailPanel').style.display = 'none';
        currentCell = null;
        currentBags = [];

        renderDoCellTable();
        renderTirList(); // daftar produk di Data Tir ikut diperbarui
        loadCellOptions(); // cell yang baru ditambahkan hilang dari pilihan
        saveDraft('frozen');
    }

    function removeCellFromDo(index) {
        const removed = doCells[index];
        const keyRemoved = produkKey(removed.produkId);
        const masihAda = doCells.some((c, i) => i !== index && produkKey(c.produkId) === keyRemoved);
        const punyaIsiTir = !masihAda && tirRows.some(r => Number(r.items[keyRemoved]) > 0);

        const lakukan = () => {
            doCells.splice(index, 1);
            // Produk ini sudah tidak ada lagi di DO -> angkanya di semua Tir ikut dibuang
            if (!masihAda) tirRows.forEach(r => { delete r.items[keyRemoved]; });
            renderDoCellTable();
            renderTirList();
            loadCellOptions();
            saveDraft('frozen');
        };

        if (punyaIsiTir) {
            Swal.fire({
                title: 'Hapus Cell ini?',
                text: `Produk ${removed.produkNama ?? 'Stock Adjustment'} tidak ada lagi di DO ini, jadi angkanya di Data Tir ikut dihapus.`,
                icon: 'warning',
                showCancelButton: true,
                reverseButtons: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626',
            }).then(res => { if (res.isConfirmed) lakukan(); });
            return;
        }

        lakukan();
    }

    // Rincian kg manual per warna, supaya bisa dicek lagi sebelum disimpan.
    function doSaDetailHtml(cell) {
        const perWarna = new Map();
        cell.bags.filter(b => b.type === 'generic').forEach(b => {
            const key = b.warna ?? SA_TANPA;
            if (!perWarna.has(key)) perWarna.set(key, []);
            perWarna.get(key).push(b.kg.toFixed(1));
        });

        if (perWarna.size === 0) return '';

        return `<div class="do-sa-detail">${Array.from(perWarna, ([key, list]) =>
            `Stock Adj. ${saLabel(key)}: ${list.join(' &middot; ')} Kg`
        ).join('<br>')}</div>`;
    }

    // Hasil pengecekan stock setelah draft dipulihkan
    function doStatusHtml(cell) {
        if (cell.masalah) return `<div class="do-masalah">${escHtml(cell.masalah)} Hapus Cell ini, lalu tambahkan lagi.</div>`;
        if (cell.belumDicek) return `<div class="do-cek">Stock belum bisa dicek. Akan dicek lagi oleh server saat disimpan.</div>`;
        return '';
    }

    function renderDoCellTable() {
        const tbody = document.getElementById('doCellTableBody');

        if (doCells.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" class="empty-state">Belum ada Cell yang ditambahkan.</td></tr>`;
        } else {
            tbody.innerHTML = doCells.map((c, idx) => `
                <tr>
                    <td><span class="bag-chip">${c.kodeCell}</span>${doSaDetailHtml(c)}${doStatusHtml(c)}</td>
                    <td>${escHtml(c.produkNama ?? 'Stock Adjustment')}</td>
                    <td class="num">${c.totalBag}</td>
                    <td class="num">${c.totalKg.toLocaleString('id-ID', {maximumFractionDigits:1})}</td>
                    <td>
                        <button class="btn btn-danger-outline" style="padding:6px 10px;" onclick="removeCellFromDo(${idx})">
                            <span class="material-symbols-outlined" style="font-size:16px;">delete</span>
                        </button>
                    </td>
                </tr>
            `).join('');
        }

        const grandBag = doCells.reduce((a, b) => a + b.totalBag, 0);
        const grandKg = doCells.reduce((a, b) => a + b.totalKg, 0);
        document.getElementById('grandTotalBag').innerText = grandBag.toLocaleString('id-ID');
        document.getElementById('grandTotalKg').innerText = grandKg.toLocaleString('id-ID', {maximumFractionDigits:1});
    }

    // ==================== DATA TIR (OPSIONAL, FROZEN) ====================
    // 1 kartu per Tir, isinya 1 input jumlah bag per produk. Daftar produk
    // diturunkan dari Cell yang sudah ada di DO (cell terkunci ke 1 produk).
    // Produk tanpa identitas (cell tanpa currentProduct) memakai kunci 'adj'
    // dan dikirim ke server sebagai produk_id null.
    //
    // BARU: input produk di sebuah Tir disembunyikan kalau produk itu sudah
    // teralokasi penuh di Tir LAIN. Di Tir yang memuat angkanya sendiri,
    // input tetap tampil supaya bisa dikoreksi. Batas maksimal input =
    // total bag produk di Cell dikurangi isi Tir lain.
    const MAX_TIR = 22;
    const ADJ_KEY = 'adj';

    function produkKey(produkId) {
        return (produkId === null || produkId === undefined) ? ADJ_KEY : String(produkId);
    }

    // Produk unik di DO ini, urut sesuai cell yang pertama kali ditambahkan
    function getDoProducts() {
        const map = new Map();
        doCells.forEach(c => {
            const key = produkKey(c.produkId);
            if (!map.has(key)) {
                map.set(key, { key, produkId: c.produkId ?? null, nama: c.produkNama ?? 'Stock Adjustment' });
            }
        });
        return Array.from(map.values());
    }

    // Total bag per produk menurut Cell (untuk perbandingan info & batas maksimal)
    function getCellBagByProduk() {
        const m = {};
        doCells.forEach(c => {
            const k = produkKey(c.produkId);
            m[k] = (m[k] || 0) + c.totalBag;
        });
        return m;
    }

    function tirSubtotal(row) {
        return Object.values(row.items).reduce((sum, v) => sum + (Number(v) || 0), 0);
    }

    // BARU - Batas maksimal produk $key di Tir ke-$index:
    // total bag di Cell dikurangi isi produk itu di Tir LAIN.
    function sisaTir(index, key) {
        const total = getCellBagByProduk()[key] || 0;
        let lain = 0;
        tirRows.forEach((r, i) => {
            if (i !== index) lain += Number(r.items[key]) || 0;
        });
        return total - lain;
    }

    // BARU - Tampilkan/sembunyikan input produk di tiap kartu Tir dan
    // perbarui batas maksimalnya TANPA render ulang, supaya fokus dan
    // isi input yang sedang diketik tidak hilang.
    function refreshTirFields() {
        const produk = getDoProducts();

        tirRows.forEach((row, idx) => {
            let tampil = 0;

            produk.forEach(p => {
                const wrap = document.getElementById(`tirField-${idx}-${p.key}`);
                if (!wrap) return;

                const sisa = sisaTir(idx, p.key);
                const own = Number(row.items[p.key]) || 0;
                const show = sisa > 0 || own > 0;

                wrap.style.display = show ? '' : 'none';
                if (show) tampil++;

                const input = document.getElementById(`tirIn-${idx}-${p.key}`);
                if (input) input.max = Math.max(sisa, 0);

                const lbl = document.getElementById(`tirSisa-${idx}-${p.key}`);
                if (lbl) lbl.innerText = `Maks ${Math.max(sisa, 0).toLocaleString('id-ID')} Bag`;
            });

            const empty = document.getElementById(`tirEmpty-${idx}`);
            if (empty) empty.style.display = tampil === 0 ? 'block' : 'none';
        });
    }

    function addTirRow() {
        const produk = getDoProducts();

        if (produk.length === 0) {
            Swal.fire({
                title: 'Tambahkan Cell dulu',
                text: 'Daftar produk di Data Tir diambil dari Cell yang sudah ditambahkan ke DO.',
                icon: 'warning',
            });
            return;
        }
        if (tirRows.length >= MAX_TIR) {
            Swal.fire({ title: `Maksimal ${MAX_TIR} Tir`, icon: 'warning' });
            return;
        }

        // Kalau semua produk sudah teralokasi penuh, Tir baru pasti kosong
        const cellBag = getCellBagByProduk();
        const adaSisa = produk.some(p => {
            const terpakai = tirRows.reduce((s, r) => s + (Number(r.items[p.key]) || 0), 0);
            return (cellBag[p.key] || 0) - terpakai > 0;
        });

        if (tirRows.length > 0 && !adaSisa) {
            Swal.fire({
                title: 'Semua produk sudah teralokasi penuh',
                text: 'Tidak ada sisa bag untuk Tir baru. Kurangi angka di Tir lain kalau perlu menambah Tir.',
                icon: 'info',
            });
            return;
        }

        tirRows.push({ items: {} });
        renderTirList();

        // fokus otomatis ke input pertama yang tampil di kartu yang baru muncul
        const cards = document.querySelectorAll('.tir-card');
        if (cards.length > 0) {
            const idx = cards.length - 1;
            const target = produk
                .map(p => document.getElementById(`tirField-${idx}-${p.key}`))
                .find(w => w && w.style.display !== 'none');
            const firstInput = target ? target.querySelector('input') : null;
            if (firstInput) firstInput.focus();
        }
    }

    function removeTirRow(index) {
        tirRows.splice(index, 1);
        renderTirList();
    }

    function updateTirItem(index, key, value) {
        let n = value === '' ? null : parseInt(value, 10);

        if (n === null || Number.isNaN(n) || n <= 0) {
            delete tirRows[index].items[key];
        } else {
            // Batas keras: tidak boleh melebihi sisa bag produk ini
            const sisa = Math.max(sisaTir(index, key), 0);
            if (n > sisa) {
                n = sisa;
                const input = document.getElementById(`tirIn-${index}-${key}`);
                if (input) input.value = n > 0 ? n : '';
            }

            if (n > 0) {
                tirRows[index].items[key] = n;
            } else {
                delete tirRows[index].items[key];
            }
        }

        // Update subtotal kartu ini tanpa render ulang supaya fokus input tidak hilang
        const sub = document.getElementById(`tirSub-${index}`);
        if (sub) sub.innerText = tirSubtotal(tirRows[index]).toLocaleString('id-ID');

        refreshTirFields(); // input produk di Tir lain muncul/hilang sesuai sisa
        updateTirTotal();
    }

    function renderTirList() {
        const container = document.getElementById('tirListContainer');
        const btnAdd = document.getElementById('btnAddTir');
        const produk = getDoProducts();

        btnAdd.disabled = tirRows.length >= MAX_TIR;

        if (tirRows.length === 0) {
            container.innerHTML = `<div class="bag-empty">${
                produk.length === 0
                    ? 'Tambahkan Cell ke DO dulu - daftar produk Tir akan muncul dari situ.'
                    : 'Belum ada Tir ditambahkan.'
            }</div>`;
            updateTirTotal();
            return;
        }

        container.innerHTML = tirRows.map((row, idx) => `
            <div class="tir-card">
                <div class="tir-card-head">
                    <span class="bag-chip">Tir ${idx + 1}</span>
                    <span class="tir-sub">Subtotal: <b id="tirSub-${idx}">${tirSubtotal(row).toLocaleString('id-ID')}</b> Bag</span>
                    <button class="btn btn-danger-outline" style="padding:6px 10px;" onclick="removeTirRow(${idx})">
                        <span class="material-symbols-outlined" style="font-size:16px;">delete</span>
                    </button>
                </div>
                <div class="tir-card-body">
                    ${produk.map(p => `
                        <div id="tirField-${idx}-${p.key}">
                            <label title="${escHtml(p.nama)}">${escHtml(p.nama)}</label>
                            <input type="number" min="1" step="1" class="form-control"
                                id="tirIn-${idx}-${p.key}"
                                style="height:38px;"
                                placeholder="Jumlah Bag"
                                value="${row.items[p.key] ?? ''}"
                                oninput="updateTirItem(${idx}, '${p.key}', this.value)">
                            <div class="tir-sisa" id="tirSisa-${idx}-${p.key}"></div>
                        </div>
                    `).join('')}
                    <div class="tir-empty" id="tirEmpty-${idx}">Semua produk sudah teralokasi di Tir lain.</div>
                </div>
            </div>
        `).join('');

        refreshTirFields();
        updateTirTotal();
    }

    function updateTirTotal() {
        const total = tirRows.reduce((sum, r) => sum + tirSubtotal(r), 0);
        document.getElementById('tirTotalBag').innerText = total.toLocaleString('id-ID');

        // Perbandingan Tir vs Cell per produk - HANYA informasi, tidak memblokir simpan
        const box = document.getElementById('tirCompare');
        const produk = getDoProducts();

        if (tirRows.length === 0 || produk.length === 0) {
            box.innerHTML = '';
            return;
        }

        const cellBag = getCellBagByProduk();
        const tirBag = {};
        tirRows.forEach(r => {
            Object.entries(r.items).forEach(([k, v]) => {
                tirBag[k] = (tirBag[k] || 0) + (Number(v) || 0);
            });
        });

        box.innerHTML = `
            <div class="tir-compare-title">Perbandingan dengan Cell (info saja)</div>
            ${produk.map(p => {
                const t = tirBag[p.key] || 0;
                const c = cellBag[p.key] || 0;
                return `
                    <div class="tir-compare-row ${t !== c ? 'diff' : ''}">
                        <span>${escHtml(p.nama)}</span>
                        <span class="mono">Tir ${t.toLocaleString('id-ID')} / Cell ${c.toLocaleString('id-ID')} Bag</span>
                    </div>
                `;
            }).join('')}
        `;
    }

    // Hanya angka valid (> 0) yang dikirim. Tir yang semua inputnya kosong
    // dilewati - penomoran Tir 1, Tir 2, dst di server mengikuti urutan
    // array yang dikirim.
    function collectTirPayload() {
        const produk = getDoProducts();

        return tirRows
            .map(row => ({
                items: produk
                    .filter(p => Number.isInteger(row.items[p.key]) && row.items[p.key] > 0)
                    .map(p => ({ produk_id: p.produkId, jumlah_bag: row.items[p.key] })),
            }))
            .filter(t => t.items.length > 0);
    }

    // ==================== SAVE (FROZEN) ====================
    async function submitOutboundFrozen() {
        const payload = {
            tanggal: document.getElementById('f_tanggal').value,
            no_do: document.getElementById('f_no_do').value.trim(),
            nama_customer: document.getElementById('f_nama_customer').value.trim(),
            jam_muat: document.getElementById('f_jam_muat').value,
            no_pol: document.getElementById('f_no_pol').value.trim(),
            nama_driver: document.getElementById('f_nama_driver').value.trim(),
            cells: doCells.map(c => ({ cell_id: c.cellId, bags: c.bags })),
            tirs: collectTirPayload(),
        };

        if (!payload.tanggal || !payload.no_do || !payload.nama_customer || !payload.jam_muat || !payload.no_pol || !payload.nama_driver) {
            Swal.fire({ title: 'Data belum lengkap', text: 'Mohon lengkapi seluruh data pengiriman (DO).', icon: 'warning' });
            return;
        }
        if (payload.cells.length === 0) {
            Swal.fire({ title: 'Belum ada Cell', text: 'Tambahkan minimal 1 Cell sebelum menyimpan.', icon: 'warning' });
            return;
        }

        const bermasalah = doCells.filter(c => c.masalah);
        if (bermasalah.length > 0) {
            Swal.fire({
                title: 'Stock sudah berubah',
                text: `Cek Cell ${bermasalah.map(c => c.kodeCell).join(', ')} di daftar "Cell dalam DO Ini". Hapus, lalu tambahkan lagi.`,
                icon: 'warning',
            });
            return;
        }

        await kirimDenganDraft('frozen', '{{ route("warehouse.outbound.store") }}', payload, resetFrozenForm);
    }

    function resetFrozenForm() {
        document.getElementById('f_tanggal').value = hariIni();
        document.getElementById('f_no_do').value = '';
        document.getElementById('f_nama_customer').value = '';
        document.getElementById('f_jam_muat').value = '';
        document.getElementById('f_no_pol').value = '';
        document.getElementById('f_nama_driver').value = '';
        doCells = [];
        tirRows = [];
        currentCell = null;
        currentBags = [];
        tertundaCell = null;
        cellDetailSeq++; // abaikan isi cell yang masih dimuat
        statusKirim.frozen = null;
        hapusDraft('frozen');
        document.getElementById('cellDetailPanel').style.display = 'none';
        renderDoCellTable();
        renderTirList();
        loadCellOptions();
    }

    // ==================== LOAD DROPDOWN NO PO (FRESH) ====================
    // Analog loadCellOptions(), tapi sumbernya baris produksi_fresh
    // (tipe main) yang belum ter-outbound, bukan Cell.
    async function loadFreshPoOptions() {
        const select = document.getElementById('fr_no_po');
        select.innerHTML = `<option value="">-- Memuat daftar No PO... --</option>`;
        try {
            const list = await apiFetch('{{ route("warehouse.outbound.fresh.purchase-orders") }}');
            freshPoOptionsCache = list;

            if (list.length === 0) {
                select.innerHTML = `<option value="">-- Tidak ada No PO tersedia --</option>`;
                return true;
            }

            select.innerHTML = `<option value="">-- Pilih No PO --</option>` + list.map(p =>
                `<option value="${p.noPo}">${p.noPo} (${p.jumlahItem} item / ${p.totalQty} Qty)</option>`
            ).join('');
            return true;
        } catch (err) {
            select.innerHTML = `<option value="">Gagal memuat: ${err.message}</option>`;
            return false;
        }
    }

    // ==================== PILIH 1 NO PO -> TAMPILKAN CHECKLIST ITEM (FRESH) ====================
    let freshSeq = 0;

    async function onFreshPoPicked(noPo) {
        const seq = ++freshSeq;
        const itemPanel = document.getElementById('freshItemPanel');
        const emptyState = document.getElementById('freshItemEmptyState');
        const container = document.getElementById('freshItemListContainer');

        freshItems = [];
        updateFreshItemTotal();

        if (!noPo || (tertundaFresh && tertundaFresh.noPo !== noPo)) tertundaFresh = null;

        if (!noPo) {
            itemPanel.style.display = 'none';
            emptyState.style.display = 'block';
            saveDraft('fresh');
            return;
        }

        emptyState.style.display = 'none';
        itemPanel.style.display = 'block';
        container.innerHTML = `<div class="bag-empty">Memuat item...</div>`;

        try {
            const res = await apiFetch(`{{ url('warehouse/outbound/fresh/purchase-orders') }}/${encodeURIComponent(noPo)}/items`);
            if (seq !== freshSeq) return;

            freshItems = res.items.map(i => ({ ...i, _checked: false, _keterangan: '' }));

            if (tertundaFresh) {
                let hilang = 0;
                tertundaFresh.items.forEach(saved => {
                    const item = freshItems.find(i => i.id === saved.id);
                    if (!item) { hilang++; return; }
                    item._checked = saved.checked;
                    item._keterangan = saved.keterangan;
                });
                tertundaFresh = null;
                if (hilang > 0) catatanPulih.push(`${hilang} item Fresh di draft sudah tidak tersedia.`);
            }

            renderFreshItemList();
            saveDraft('fresh');
        } catch (err) {
            if (seq !== freshSeq) return;
            container.innerHTML = `<div class="bag-empty">Gagal memuat item: ${escHtml(err.message)}</div>`;
            if (tertundaFresh) catatanPulih.push('Item Fresh belum bisa dimuat. Draft masih tersimpan, refresh halaman untuk mencoba lagi.');
        }
    }

    function renderFreshItemList() {
        const container = document.getElementById('freshItemListContainer');

        if (freshItems.length === 0) {
            container.innerHTML = `<div class="bag-empty">Tidak ada item tersedia untuk No PO ini.</div>`;
            updateFreshItemTotal();
            return;
        }

        container.innerHTML = freshItems.map(item => `
            <div class="bag-item">
                <input type="checkbox" ${item._checked ? 'checked' : ''} onchange="toggleFreshItem(${item.id}, this.checked)" style="cursor:pointer;">
                <span class="bag-chip">${item.kodeProduksi}</span>
                <span class="bag-meta">${item.kodeProduk ?? '-'} &middot; ${item.namaProduk ?? '-'}</span>
                <span class="bag-kg">${Number(item.qty).toLocaleString('id-ID', {maximumFractionDigits:2})} Qty</span>
                <input type="text" class="form-control" style="max-width:200px; height:36px; margin-left:8px;"
                    placeholder="Keterangan (opsional)"
                    value="${escHtml(item._keterangan)}"
                    onclick="event.stopPropagation()"
                    oninput="updateFreshItemKeterangan(${item.id}, this.value)">
            </div>
        `).join('');

        updateFreshItemTotal();
    }

    function toggleFreshItem(id, checked) {
        const item = freshItems.find(i => i.id === id);
        if (item) item._checked = checked;
        updateFreshItemTotal();
    }

    function updateFreshItemKeterangan(id, value) {
        const item = freshItems.find(i => i.id === id);
        if (item) item._keterangan = value;
    }

    function okAllFreshItems() {
        freshItems.forEach(i => i._checked = true);
        renderFreshItemList();
    }

    function updateFreshItemTotal() {
        const checked = freshItems.filter(i => i._checked);
        const totalQty = checked.reduce((sum, i) => sum + Number(i.qty), 0);
        document.getElementById('freshTotalItem').innerText = checked.length.toLocaleString('id-ID');
        document.getElementById('freshTotalQty').innerText = totalQty.toLocaleString('id-ID', {maximumFractionDigits:2});
    }

    // ==================== SAVE (FRESH) ====================
    async function submitOutboundFresh() {
        const noPo = document.getElementById('fr_no_po').value;
        const checkedItems = freshItems.filter(i => i._checked);

        const payload = {
            tanggal: document.getElementById('fr_tanggal').value,
            no_po: noPo,
            nama_customer: document.getElementById('fr_nama_customer').value.trim(),
            jam_muat: document.getElementById('fr_jam_muat').value,
            no_pol: document.getElementById('fr_no_pol').value.trim(),
            nama_driver: document.getElementById('fr_nama_driver').value.trim(),
            items: checkedItems.map(i => ({
                produksi_fresh_id: i.id,
                keterangan: i._keterangan.trim() || null,
            })),
        };

        if (!payload.tanggal || !payload.no_po || !payload.nama_customer || !payload.jam_muat || !payload.no_pol || !payload.nama_driver) {
            Swal.fire({ title: 'Data belum lengkap', text: 'Mohon lengkapi seluruh data pengiriman (PO).', icon: 'warning' });
            return;
        }
        if (payload.items.length === 0) {
            Swal.fire({ title: 'Belum ada Item Dicentang', text: 'Centang minimal 1 item atau klik OK ALL.', icon: 'warning' });
            return;
        }

        await kirimDenganDraft('fresh', '{{ route("warehouse.outbound.fresh.store") }}', payload, resetFreshForm);
    }

    function resetFreshForm() {
        document.getElementById('fr_tanggal').value = hariIni();
        document.getElementById('fr_no_po').value = '';
        document.getElementById('fr_nama_customer').value = '';
        document.getElementById('fr_jam_muat').value = '';
        document.getElementById('fr_no_pol').value = '';
        document.getElementById('fr_nama_driver').value = '';
        freshItems = [];
        tertundaFresh = null;
        freshSeq++;
        statusKirim.fresh = null;
        hapusDraft('fresh');
        document.getElementById('freshItemPanel').style.display = 'none';
        document.getElementById('freshItemEmptyState').style.display = 'block';
        loadFreshPoOptions();
    }

    // ==================== DRAFT OTOMATIS ====================
    // Isian disimpan di localStorage perangkat ini, dipisah per user dan per
    // tab (Frozen / Fresh), supaya tidak hilang saat halaman ter-refresh.
    // Draft TIDAK mem-booking stock - validasi akhir tetap di server.
    const DRAFT_PREFIX = 'outbound_draft_v1_{{ $currentUser->id }}_';
    const FIELD_DRAFT = {
        frozen: ['f_tanggal', 'f_no_do', 'f_nama_customer', 'f_jam_muat', 'f_no_pol', 'f_nama_driver'],
        fresh: ['fr_tanggal', 'fr_nama_customer', 'fr_jam_muat', 'fr_no_pol', 'fr_nama_driver'],
    };

    let draftSiap = false;      // autosave baru jalan setelah draft lama dipulihkan/dibuang
    let tertundaCell = null;    // pilihan di cell terbuka yang belum terpasang
    let tertundaFresh = null;   // No PO + centang yang belum terpasang
    let catatanPulih = [];      // pemberitahuan setelah pemulihan
    let sedangKirim = false;
    // Terisi (waktu kirim) selama hasil simpan belum pasti
    const statusKirim = { frozen: null, fresh: null };

    function bacaStorage(key) {
        try { return JSON.parse(localStorage.getItem(DRAFT_PREFIX + key)); } catch (e) { return null; }
    }

    function tulisStorage(key, value) {
        try { localStorage.setItem(DRAFT_PREFIX + key, JSON.stringify(value)); } catch (e) { console.warn('Draft gagal disimpan', e); }
    }

    function hapusDraft(tab) {
        try { localStorage.removeItem(DRAFT_PREFIX + tab); } catch (e) { /* abaikan */ }
    }

    // Pilihan di cell yang sedang dibuka (belum diklik "Tambahkan Cell Ini ke DO")
    function ambilPilihanCell() {
        if (!currentCell) return tertundaCell;

        const bags = currentBags
            .filter(b => b._checked || Object.values(b._jumlah).some(n => n > 0) || Object.keys(b._digits).length > 0)
            .map(b => ({ key: b._key, checked: b._checked, jumlah: b._jumlah, digits: b._digits }));

        return { cellId: currentCell.id, bags };
    }

    // Pasang pilihan draft ke isi cell terbaru. true = ada yang tidak bisa dipulihkan.
    function pasangPilihanCell(saved) {
        let berubah = false;

        saved.bags.forEach(s => {
            const b = currentBags.find(x => x._key === s.key);
            if (!b) {
                if (s.checked || Object.values(s.jumlah || {}).some(n => n > 0)) berubah = true;
                return;
            }

            if (b.type !== 'generic') {
                b._checked = s.checked;
                return;
            }

            b._digits = s.digits || {};
            let sisaTotal = Number(b.jumlah_bag);
            const groups = saGroups(b);
            Object.entries(s.jumlah || {}).forEach(([key, jumlah]) => {
                const group = groups.find(g => g.key === key);
                const n = Math.min(jumlah, group ? group.sisa : 0, sisaTotal);
                if (n < jumlah) berubah = true;
                b._jumlah[key] = n;
                sisaTotal -= n;
            });
        });

        return berubah;
    }

    function ambilData(tab) {
        const fields = {};
        FIELD_DRAFT[tab].forEach(id => { fields[id] = document.getElementById(id).value; });

        if (tab === 'frozen') {
            return {
                fields,
                doCells: doCells.map(({ masalah, belumDicek, ...c }) => c),
                tirRows,
                cellTerbuka: ambilPilihanCell(),
            };
        }

        return {
            fields,
            noPo: tertundaFresh ? tertundaFresh.noPo : document.getElementById('fr_no_po').value,
            items: tertundaFresh ? tertundaFresh.items : freshItems
                .filter(i => i._checked || i._keterangan)
                .map(i => ({ id: i.id, checked: i._checked, keterangan: i._keterangan })),
        };
    }

    // Tanggal bawaan saja tidak dihitung sebagai isian
    function adaIsi(tab, data) {
        const adaField = Object.entries(data.fields).some(([id, v]) => !id.endsWith('tanggal') && v !== '');
        if (adaField) return true;

        return tab === 'frozen'
            ? data.doCells.length > 0 || data.tirRows.length > 0 || !!data.cellTerbuka
            : !!data.noPo;
    }

    function saveDraft(tab) {
        if (!draftSiap) return;

        const data = ambilData(tab);
        if (!adaIsi(tab, data)) {
            statusKirim[tab] = null;
            hapusDraft(tab);
            return;
        }

        const lama = bacaStorage(tab);
        // Waktu draft hanya diperbarui kalau isinya benar-benar berubah
        if (lama && lama.pending === statusKirim[tab] && JSON.stringify(lama.data) === JSON.stringify(data)) return;

        tulisStorage(tab, { savedAt: Date.now(), pending: statusKirim[tab], data });
    }

    function initAutoSave() {
        // Setiap ketikan, perubahan, dan klik tombol -> simpan tab aktif.
        // setTimeout supaya handler aslinya selesai dulu.
        ['input', 'change', 'click'].forEach(jenis => {
            document.addEventListener(jenis, () => {
                const tab = activeTab;
                setTimeout(() => saveDraft(tab), 0);
            });
        });
    }

    function formatWaktu(ms) {
        return new Date(ms).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    }

    const PESAN_PENDING = 'Data ini mungkin sudah tersimpan. Cek dulu sebelum menyimpan lagi.';

    function linkRiwayat(tab) {
        return tab === 'frozen'
            ? '<br><a href="{{ route('warehouse.outbound.history') }}" target="_blank" rel="noopener">Buka Riwayat (tab baru)</a>'
            : '';
    }

    // ==================== PULIHKAN DRAFT ====================
    function isiField(fields) {
        Object.entries(fields).forEach(([id, v]) => {
            const el = document.getElementById(id);
            if (el) el.value = v;
        });
    }

    // Cocokkan 1 Cell di draft dengan stock terbaru
    async function cekStockCell(cell, daftarBerhasil) {
        cell.masalah = null;
        cell.belumDicek = false;

        if (!daftarBerhasil) { cell.belumDicek = true; return; }

        const opt = cellOptionsCache.find(c => c.id === cell.cellId);
        if (!opt) { cell.masalah = 'Cell ini sudah tidak punya stock yang bisa dikeluarkan.'; return; }
        if ((opt.produkId ?? null) !== (cell.produkId ?? null)) { cell.masalah = 'Produk di Cell ini sudah berganti.'; return; }

        try {
            const res = await apiFetch(`{{ url('warehouse/outbound/cells') }}/${cell.cellId}`);
            const tersedia = new Set(res.bags.map(bagKey));
            const batchHilang = cell.bags.some(b => b.type === 'batch' && !tersedia.has(bagKey(b)));

            const diminta = cell.bags.filter(b => b.type === 'generic');
            let generikKurang = false;

            if (diminta.length > 0) {
                const stock = res.bags.find(b => b.type === 'generic');
                const sisa = {};
                if (stock) saGroups(stock).forEach(g => { sisa[g.key] = g.sisa; });

                generikKurang = !stock
                    || diminta.length > Number(stock.jumlah_bag)
                    || diminta.some(b => {
                        const key = b.warna ?? SA_TANPA;
                        sisa[key] = (sisa[key] || 0) - 1;
                        return sisa[key] < 0;
                    });
            }

            if (batchHilang || generikKurang) cell.masalah = 'Ada bag yang sudah tidak tersedia.';
        } catch (err) {
            cell.belumDicek = true;
        }
    }

    async function pulihkanFrozen(draft) {
        if (!draft) {
            await loadCellOptions();
            return;
        }

        const data = draft.data;
        statusKirim.frozen = draft.pending || null;
        isiField(data.fields);
        doCells = data.doCells || [];
        tirRows = data.tirRows || [];
        tertundaCell = data.cellTerbuka || null;
        renderDoCellTable();
        renderTirList();

        // Daftar cell harus selesai dimuat dulu (dipakai untuk nama produk)
        const berhasil = await loadCellOptions();
        await Promise.all(doCells.map(c => cekStockCell(c, berhasil)));
        renderDoCellTable();

        if (doCells.some(c => c.masalah)) catatanPulih.push('Ada Cell di DO yang stocknya sudah berubah (tulisan merah di daftar Cell).');
        if (!berhasil) catatanPulih.push('Daftar cell gagal dimuat, stock belum bisa dicek.');

        if (tertundaCell && berhasil) {
            const id = tertundaCell.cellId;
            if (cellOptionsCache.some(c => c.id === id)) {
                setCellPickerValue(String(id));
                if (!await onCellPicked(String(id))) catatanPulih.push('Isi cell yang sedang dibuka gagal dimuat. Pilih cell itu lagi.');
            } else {
                tertundaCell = null;
                catatanPulih.push('Cell yang sedang dibuka sudah tidak punya stock.');
            }
        }
    }

    async function pulihkanFresh(draft) {
        const berhasil = await loadFreshPoOptions();
        if (!draft) return;

        const data = draft.data;
        statusKirim.fresh = draft.pending || null;
        isiField(data.fields);
        if (!data.noPo) return;

        tertundaFresh = { noPo: data.noPo, items: data.items || [] };

        if (!berhasil) {
            catatanPulih.push('Daftar No PO gagal dimuat. Draft Fresh masih tersimpan, refresh halaman untuk mencoba lagi.');
        } else if (!freshPoOptionsCache.some(p => String(p.noPo) === data.noPo)) {
            tertundaFresh = null;
            catatanPulih.push(`No PO ${data.noPo} sudah tidak tersedia.`);
        } else {
            document.getElementById('fr_no_po').value = data.noPo;
            await onFreshPoPicked(data.noPo);
        }
    }

    async function mulaiHalaman() {
        const btnSave = document.getElementById('btnSave');
        btnSave.disabled = true;

        let draft = { frozen: bacaStorage('frozen'), fresh: bacaStorage('fresh') };
        const tabTerakhir = bacaStorage('tab');

        if (draft.frozen || draft.fresh) {
            const baris = ['frozen', 'fresh'].filter(t => draft[t]).map(t =>
                `<div><b>${t === 'frozen' ? 'Frozen' : 'Fresh'}</b>: ${formatWaktu(draft[t].savedAt)}</div>`
            ).join('');

            const hasil = await Swal.fire({
                title: 'Ada draft yang belum disimpan',
                html: `<div style="font-size:14px;color:#7a6f60;">Terakhir diubah:${baris}</div>`,
                icon: 'info',
                showCancelButton: true,
                reverseButtons: true,
                confirmButtonText: 'Lanjutkan',
                cancelButtonText: 'Buang',
                confirmButtonColor: '#c2701a',
                cancelButtonColor: '#7a6f60',
                allowOutsideClick: false,
                allowEscapeKey: false,
            });

            if (!hasil.isConfirmed) {
                hapusDraft('frozen');
                hapusDraft('fresh');
                draft = { frozen: null, fresh: null };
            } else {
                setActiveTab(tabTerakhir === 'fresh' ? 'fresh' : 'frozen');
                Swal.fire({ title: 'Memulihkan draft...', allowOutsideClick: false, allowEscapeKey: false, didOpen: () => Swal.showLoading() });
            }
        }

        const adaDipulihkan = !!(draft.frozen || draft.fresh);

        try {
            await Promise.all([pulihkanFrozen(draft.frozen), pulihkanFresh(draft.fresh)]);
            draftSiap = true;
        } catch (err) {
            // Draft lama tidak ditimpa (autosave tetap mati) kalau pemulihan error
            console.error(err);
            Swal.fire({ title: 'Draft gagal dipulihkan', text: 'Refresh halaman untuk mencoba lagi. Autosave dimatikan sementara.', icon: 'error' });
            return;
        }

        btnSave.disabled = false;
        if (!adaDipulihkan) return;

        Swal.close();

        const pending = ['frozen', 'fresh'].filter(t => statusKirim[t]);
        const pesan = catatanPulih.map(escHtml);
        pending.forEach(t => pesan.push(`<b>${t === 'frozen' ? 'Frozen' : 'Fresh'}: ${PESAN_PENDING}</b>${linkRiwayat(t)}`));
        catatanPulih = [];

        if (pesan.length > 0) {
            Swal.fire({ title: 'Perlu dicek', html: `<div style="font-size:14px;">${pesan.join('<br><br>')}</div>`, icon: 'warning' });
        }
    }

    // ==================== KIRIM KE SERVER (DENGAN TANDA "SEDANG DIKIRIM") ====================
    async function kirimDenganDraft(tab, url, payload, resetTab) {
        if (sedangKirim) return;
        sedangKirim = true;

        const btn = document.getElementById('btnSave');
        btn.disabled = true;

        try {
            const sebelumnya = statusKirim[tab];

            if (sebelumnya) {
                const yakin = await Swal.fire({
                    title: 'Cek dulu sebelum menyimpan',
                    html: `<div style="font-size:14px;">${PESAN_PENDING}<br>Percobaan terakhir: ${formatWaktu(sebelumnya)}${linkRiwayat(tab)}</div>`,
                    icon: 'warning',
                    showCancelButton: true,
                    reverseButtons: true,
                    focusCancel: true,
                    confirmButtonText: 'Sudah dicek, Simpan',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#dc2626',
                });
                if (!yakin.isConfirmed) return;
            }

            // Tandai SEBELUM request, supaya tetap tercatat kalau halaman ter-refresh
            statusKirim[tab] = Date.now();
            saveDraft(tab);

            Swal.fire({ title: 'Menyimpan...', allowOutsideClick: false, allowEscapeKey: false, didOpen: () => Swal.showLoading() });

            try {
                const res = await apiFetch(url, { method: 'POST', body: JSON.stringify(payload) });

                // Draft dihapus SEBELUM popup, supaya refresh saat popup tidak memunculkannya lagi
                resetTab();
                await Swal.fire({ title: 'Berhasil!', text: res.message, icon: 'success' });
            } catch (err) {
                // 4xx = server jelas menolak, data belum tersimpan
                const ditolak = err.status >= 400 && err.status < 500 && err.status !== 408;

                if (ditolak) {
                    // Kalau sebelumnya sudah belum pasti, peringatannya tetap dipertahankan
                    statusKirim[tab] = sebelumnya;
                    saveDraft(tab);
                    Swal.fire({ title: 'Gagal Menyimpan', text: err.message, icon: 'error' });
                } else {
                    Swal.fire({
                        title: 'Hasil Simpan Belum Pasti',
                        html: `<div style="font-size:14px;">${escHtml(err.message)}<br><br><b>${PESAN_PENDING}</b>${linkRiwayat(tab)}</div>`,
                        icon: 'warning',
                    });
                }
            }
        } finally {
            sedangKirim = false;
            btn.disabled = false;
        }
    }

    // ==================== SAVE-BAR BERSAMA (DISPATCH SESUAI TAB AKTIF) ====================
    function submitOutbound() {
        return activeTab === 'fresh' ? submitOutboundFresh() : submitOutboundFrozen();
    }

    async function resetForm() {
        if (!draftSiap || sedangKirim) return;

        const tab = activeTab;
        if (adaIsi(tab, ambilData(tab))) {
            const hasil = await Swal.fire({
                title: `Kosongkan form ${tab === 'fresh' ? 'Fresh' : 'Frozen'}?`,
                text: 'Isian dan draft di tab ini akan dihapus.',
                icon: 'warning',
                showCancelButton: true,
                reverseButtons: true,
                focusCancel: true,
                confirmButtonText: 'Ya, Reset',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc2626',
            });
            if (!hasil.isConfirmed) return;
        }

        return tab === 'fresh' ? resetFreshForm() : resetFrozenForm();
    }

    window.addEventListener('DOMContentLoaded', () => {
        const today = hariIni();
        document.getElementById('f_tanggal').value = today;
        document.getElementById('fr_tanggal').value = today;

        initCellPicker();
        renderDoCellTable();
        renderTirList();
        initAutoSave();

        mulaiHalaman();
    });
</script>
</body>
</html>