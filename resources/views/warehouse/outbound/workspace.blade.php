<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Outbound - CPI App Migrate</title>
    @include('partials.favicon')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
                    <select id="cellPicker" class="form-control" onchange="onCellPicked(this.value)">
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
                        <th class="num">Jumlah Bag</th>
                        <th class="num">Total Kg</th>
                        <th style="width:60px;"></th>
                    </tr>
                </thead>
                <tbody id="doCellTableBody">
                    <tr><td colspan="4" class="empty-state">Belum ada Cell yang ditambahkan.</td></tr>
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
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(data.message || 'Terjadi kesalahan pada server.');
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
    async function loadCellOptions() {
        const select = document.getElementById('cellPicker');
        select.innerHTML = `<option value="">-- Memuat daftar cell... --</option>`;
        try {
            const list = await apiFetch('{{ route("warehouse.outbound.cells") }}');
            cellOptionsCache = list;

            const dipakai = new Set(doCells.map(c => c.cellId));
            const tersedia = list.filter(c => !dipakai.has(c.id));

            if (tersedia.length === 0) {
                select.innerHTML = `<option value="">-- Tidak ada cell tersedia --</option>`;
                return;
            }

            select.innerHTML = `<option value="">-- Pilih Kode Cell --</option>` + tersedia.map(c =>
                `<option value="${c.id}">${c.kodeCell} · ${c.produkNama ?? 'Stock Adjustment'} (${c.stockBag} Bag / ${c.stockKg} Kg)</option>`
            ).join('');
        } catch (err) {
            select.innerHTML = `<option value="">Gagal memuat: ${err.message}</option>`;
        }
    }

    // ==================== KLIK / PILIH 1 CELL -> TAMPILKAN ISI (FROZEN) ====================
    async function onCellPicked(cellId) {
        const panel = document.getElementById('cellDetailPanel');
        const container = document.getElementById('bagListContainer');

        if (!cellId) {
            panel.style.display = 'none';
            currentCell = null;
            currentBags = [];
            return;
        }

        panel.style.display = 'block';
        container.innerHTML = `<div class="bag-empty">Memuat isi cell...</div>`;

        try {
            const res = await apiFetch(`{{ url('warehouse/outbound/cells') }}/${cellId}`);
            currentCell = res.cell;
            // _jumlah & _digits hanya dipakai baris Stock Adjustment:
            // jumlah bag yang diambil per warna, dan angka kg yang diketik per bag.
            currentBags = sortBags(res.bags.map(b => ({ ...b, _key: bagKey(b), _checked: false, _jumlah: {}, _digits: {} })));

            document.getElementById('detailKodeCell').innerText = currentCell.kodeCell;

            // Nama produk diambil dari cache dropdown, jadi tidak perlu request baru
            const opt = cellOptionsCache.find(c => c.id === Number(cellId));
            document.getElementById('detailProdukNama').innerText = opt ? (opt.produkNama ?? 'Stock Adjustment') : '';

            renderBagList();
        } catch (err) {
            container.innerHTML = `<div class="bag-empty">Gagal memuat isi cell: ${err.message}</div>`;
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
        document.getElementById('cellPicker').value = '';
        document.getElementById('cellDetailPanel').style.display = 'none';
        currentCell = null;
        currentBags = [];

        renderDoCellTable();
        renderTirList(); // daftar produk di Data Tir ikut diperbarui
        loadCellOptions(); // cell yang baru ditambahkan hilang dari pilihan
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

    function renderDoCellTable() {
        const tbody = document.getElementById('doCellTableBody');

        if (doCells.length === 0) {
            tbody.innerHTML = `<tr><td colspan="4" class="empty-state">Belum ada Cell yang ditambahkan.</td></tr>`;
        } else {
            tbody.innerHTML = doCells.map((c, idx) => `
                <tr>
                    <td><span class="bag-chip">${c.kodeCell}</span>${doSaDetailHtml(c)}</td>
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

        const btn = document.getElementById('btnSave');
        btn.disabled = true;

        try {
            const res = await apiFetch('{{ route("warehouse.outbound.store") }}', {
                method: 'POST',
                body: JSON.stringify(payload),
            });

            await Swal.fire({ title: 'Berhasil!', text: res.message, icon: 'success' });
            resetFrozenForm();
        } catch (err) {
            Swal.fire({ title: 'Gagal Menyimpan', text: err.message, icon: 'error' });
        } finally {
            btn.disabled = false;
        }
    }

    function resetFrozenForm() {
        document.getElementById('f_tanggal').value = new Date().toISOString().split('T')[0];
        document.getElementById('f_no_do').value = '';
        document.getElementById('f_nama_customer').value = '';
        document.getElementById('f_jam_muat').value = '';
        document.getElementById('f_no_pol').value = '';
        document.getElementById('f_nama_driver').value = '';
        doCells = [];
        tirRows = [];
        currentCell = null;
        currentBags = [];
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
                return;
            }

            select.innerHTML = `<option value="">-- Pilih No PO --</option>` + list.map(p =>
                `<option value="${p.noPo}">${p.noPo} (${p.jumlahItem} item / ${p.totalQty} Qty)</option>`
            ).join('');
        } catch (err) {
            select.innerHTML = `<option value="">Gagal memuat: ${err.message}</option>`;
        }
    }

    // ==================== PILIH 1 NO PO -> TAMPILKAN CHECKLIST ITEM (FRESH) ====================
    async function onFreshPoPicked(noPo) {
        const itemPanel = document.getElementById('freshItemPanel');
        const emptyState = document.getElementById('freshItemEmptyState');
        const container = document.getElementById('freshItemListContainer');

        if (!noPo) {
            itemPanel.style.display = 'none';
            emptyState.style.display = 'block';
            freshItems = [];
            return;
        }

        emptyState.style.display = 'none';
        itemPanel.style.display = 'block';
        container.innerHTML = `<div class="bag-empty">Memuat item...</div>`;

        try {
            const res = await apiFetch(`{{ url('warehouse/outbound/fresh/purchase-orders') }}/${encodeURIComponent(noPo)}/items`);
            freshItems = res.items.map(i => ({ ...i, _checked: false, _keterangan: '' }));
            renderFreshItemList();
        } catch (err) {
            container.innerHTML = `<div class="bag-empty">Gagal memuat item: ${err.message}</div>`;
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
                    value="${item._keterangan}"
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

        const btn = document.getElementById('btnSave');
        btn.disabled = true;

        try {
            const res = await apiFetch('{{ route("warehouse.outbound.fresh.store") }}', {
                method: 'POST',
                body: JSON.stringify(payload),
            });

            await Swal.fire({ title: 'Berhasil!', text: res.message, icon: 'success' });
            resetFreshForm();
        } catch (err) {
            Swal.fire({ title: 'Gagal Menyimpan', text: err.message, icon: 'error' });
        } finally {
            btn.disabled = false;
        }
    }

    function resetFreshForm() {
        document.getElementById('fr_tanggal').value = new Date().toISOString().split('T')[0];
        document.getElementById('fr_no_po').value = '';
        document.getElementById('fr_nama_customer').value = '';
        document.getElementById('fr_jam_muat').value = '';
        document.getElementById('fr_no_pol').value = '';
        document.getElementById('fr_nama_driver').value = '';
        freshItems = [];
        document.getElementById('freshItemPanel').style.display = 'none';
        document.getElementById('freshItemEmptyState').style.display = 'block';
        loadFreshPoOptions();
    }

    // ==================== SAVE-BAR BERSAMA (DISPATCH SESUAI TAB AKTIF) ====================
    function submitOutbound() {
        return activeTab === 'fresh' ? submitOutboundFresh() : submitOutboundFrozen();
    }

    function resetForm() {
        return activeTab === 'fresh' ? resetFreshForm() : resetFrozenForm();
    }

    window.addEventListener('DOMContentLoaded', () => {
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('f_tanggal').value = today;
        document.getElementById('fr_tanggal').value = today;

        loadCellOptions();
        renderDoCellTable();
        renderTirList();

        loadFreshPoOptions();
    });
</script>
</body>
</html>