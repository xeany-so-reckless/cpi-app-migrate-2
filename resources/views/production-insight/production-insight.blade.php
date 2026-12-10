<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Production Insight</title>
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <style>
        :root {
            --canvas: #eef3f2;
            --surface: #ffffff;
            --ink: #12302b;
            --muted: #5d716d;
            --line: #dbe5e2;
            --soft: #f4f8f7;

            --lb: #2b6f9e;
            --lb-soft: #e3eef6;
            --prod: #0f8a67;
            --prod-soft: #def3ec;
            --fresh: #c98a0b;
            --fresh-soft: #fbefd3;
            --st: #6250c4;
            --st-soft: #e9e6f8;
            --tally: #0e7490;
            --tally-soft: #dff1f5;

            --good: #12804f;
            --warn: #b7791f;
            --bad: #c0392b;

            --font-display: 'Bricolage Grotesque', 'Segoe UI', sans-serif;
            --font-body: 'Figtree', 'Segoe UI', Tahoma, sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body {
            background: var(--canvas); color: var(--ink);
            font-family: var(--font-body); font-size: 14.5px; line-height: 1.5;
        }
        :focus-visible { outline: 3px solid #7cc4b4; outline-offset: 2px; border-radius: 6px; }
        .num { font-variant-numeric: tabular-nums; }

        /* ---------- TOPBAR ---------- */
        .topbar {
            position: sticky; top: 0; z-index: 50;
            background: var(--surface); border-bottom: 1px solid var(--line);
        }
        .topbar-inner {
            max-width: 1360px; margin: 0 auto; padding: 12px clamp(16px, 4vw, 40px);
            display: flex; align-items: center; justify-content: space-between; gap: 16px;
        }
        .brand { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .brand img { height: 36px; width: auto; }
        .brand-name { font-family: var(--font-display); font-weight: 700; font-size: 1.05rem; line-height: 1.15; }
        .brand-sub { font-size: .76rem; color: var(--muted); }
        .back-link {
            color: var(--muted); text-decoration: none; font-weight: 600; font-size: .85rem;
            padding: 8px 14px; border: 1px solid var(--line); border-radius: 99px; white-space: nowrap;
        }
        .back-link:hover { color: var(--ink); border-color: var(--ink); }
        .progress-line { height: 3px; background: transparent; overflow: hidden; }
        .progress-line i { display: block; height: 100%; width: 35%; background: var(--prod); opacity: 0; }
        body.is-busy .progress-line i { opacity: 1; animation: slide 1s ease-in-out infinite; }
        @keyframes slide { from { transform: translateX(-100%); } to { transform: translateX(300%); } }

        .wrap { max-width: 1360px; margin: 0 auto; padding: 0 clamp(16px, 4vw, 40px); }

        /* ---------- HERO + FILTER ---------- */
        .hero {
            display: flex; justify-content: space-between; align-items: flex-end;
            gap: 24px; flex-wrap: wrap; padding: 34px 0 22px;
        }
        .hero h1 {
            font-family: var(--font-display); font-weight: 800; letter-spacing: -0.025em;
            font-size: clamp(2rem, 4.6vw, 3rem); line-height: 1.02;
        }
        .hero p { color: var(--muted); max-width: 56ch; margin-top: 10px; }
        .period { margin-top: 6px; font-weight: 600; color: var(--ink); }

        .filters {
            display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
            background: var(--surface); border: 1px solid var(--line); border-radius: 14px; padding: 10px;
        }
        .seg { display: inline-flex; background: var(--soft); border-radius: 10px; padding: 3px; }
        .seg button {
            border: 0; background: transparent; font: inherit; font-weight: 600; font-size: .83rem;
            color: var(--muted); padding: 6px 14px; border-radius: 8px; cursor: pointer;
        }
        .seg button[aria-pressed="true"] { background: var(--surface); color: var(--ink); box-shadow: 0 1px 2px rgba(18,48,43,.12); }
        .filters input, .filters select, .tools input, .tools select {
            height: 38px; border: 1px solid var(--line); border-radius: 9px; padding: 0 10px;
            font: inherit; font-size: .85rem; background: #fff; color: var(--ink);
        }
        .filters .sep { color: var(--muted); font-size: .82rem; }
        .btn-reload {
            height: 38px; border: 0; border-radius: 9px; padding: 0 16px; font: inherit; font-weight: 700;
            font-size: .85rem; background: var(--ink); color: #fff; cursor: pointer;
        }
        .btn-reload:hover { background: #0b211d; }
        [hidden] { display: none !important; }

        .alert {
            border-radius: 12px; padding: 12px 16px; margin-bottom: 18px; font-size: .88rem;
            border: 1px solid; display: flex; gap: 10px; align-items: flex-start;
        }
        .alert.warn { background: #fff7e6; border-color: #f0d9a4; color: #7a5410; }
        .alert.error { background: #fdecea; border-color: #f2c0ba; color: #8e2a1f; }
        .alert button {
            margin-left: auto; border: 0; background: transparent; font: inherit; font-weight: 700;
            color: inherit; cursor: pointer; text-decoration: underline; white-space: nowrap;
        }

        /* ---------- STAGES (hero visual) ---------- */
        .stages {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 14px;
            position: relative;
        }
        .stage {
            background: var(--surface); border: 1px solid var(--line); border-top: 5px solid var(--c);
            border-radius: 16px; padding: 18px 18px 16px; position: relative;
        }
        .stage.lb { --c: var(--lb); --cs: var(--lb-soft); }
        .stage.prod { --c: var(--prod); --cs: var(--prod-soft); }
        .stage.fresh { --c: var(--fresh); --cs: var(--fresh-soft); }
        .stage.st { --c: var(--st); --cs: var(--st-soft); }
        .stage.tally { --c: var(--tally); --cs: var(--tally-soft); }
        .stage-head { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; }
        .stage-title { font-family: var(--font-display); font-weight: 700; font-size: 1.05rem; color: var(--c); }
        .stage-cov { font-size: .76rem; color: var(--muted); }
        .stage-big {
            font-family: var(--font-display); font-weight: 800; font-size: clamp(2rem, 3.4vw, 2.7rem);
            line-height: 1.05; letter-spacing: -0.02em; margin-top: 12px;
        }
        .stage-big small { font-family: var(--font-body); font-weight: 600; font-size: .9rem; color: var(--muted); margin-left: 4px; }
        .stage-cap { font-size: .8rem; color: var(--muted); margin-top: 2px; }
        .track { height: 9px; background: var(--cs); border-radius: 99px; margin: 14px 0 6px; overflow: hidden; }
        .fill { height: 100%; width: 0; background: var(--c); border-radius: 99px; transition: width .9s cubic-bezier(.2,.7,.2,1); }
        .bar-label { font-size: .8rem; font-weight: 600; }
        .bar-label.none { color: var(--muted); font-weight: 500; }
        .stage dl { margin-top: 12px; border-top: 1px solid var(--line); padding-top: 10px; display: grid; gap: 6px; }
        .stage dl div { display: flex; justify-content: space-between; gap: 10px; font-size: .84rem; }
        .stage dt { color: var(--muted); }
        .stage dd { font-weight: 600; text-align: right; }

        .good { color: var(--good); } .warn { color: var(--warn); } .bad { color: var(--bad); }

        .facts {
            display: flex; flex-wrap: wrap; gap: 8px 32px; margin: 18px 0 30px; padding: 0 4px;
            color: var(--muted); font-size: .88rem;
        }
        .facts b { color: var(--ink); font-weight: 700; font-variant-numeric: tabular-nums; }

        /* ---------- CHARTS ---------- */
        .grid-charts { display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 14px; margin-bottom: 14px; }
        .card { background: var(--surface); border: 1px solid var(--line); border-radius: 16px; padding: 18px; }
        .card h2 { font-family: var(--font-display); font-weight: 700; font-size: 1.08rem; }
        .card .hint { color: var(--muted); font-size: .82rem; margin: 2px 0 12px; }
        .chart-body { height: 290px; position: relative; }
        .card.wide { grid-column: 1 / -1; }
        .card.wide .chart-body { height: 310px; }
        .empty { display: grid; place-items: center; height: 100%; text-align: center; color: var(--muted); padding: 20px; font-size: .88rem; }

        /* ---------- TABLE ---------- */
        .table-card { margin-top: 14px; margin-bottom: 56px; padding: 18px 0 6px; }
        .table-head { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 12px; padding: 0 18px 14px; }
        .tools { display: flex; gap: 8px; flex-wrap: wrap; }
        .tools input { width: 190px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: .86rem; }
        th, td { padding: 10px 12px; text-align: left; border-top: 1px solid var(--line); vertical-align: middle; }
        th { font-size: .78rem; font-weight: 700; color: var(--muted); white-space: nowrap; background: var(--soft); border-top: 0; }
        th.r, td.r { text-align: right; font-variant-numeric: tabular-nums; }
        td.nw { white-space: nowrap; }
        tbody tr.po-row { cursor: pointer; }
        tbody tr.po-row:hover td { background: var(--soft); }
        tbody tr.po-row.open td { background: #eaf5f2; }
        .tg { width: 28px; padding-right: 0; }
        .chev { width: 18px; height: 18px; color: var(--muted); transition: transform .18s; display: block; }
        tr.open .chev { transform: rotate(90deg); color: var(--ink); }
        .po-no { font-weight: 700; }
        .po-sub { font-size: .76rem; color: var(--muted); }
        .sub { display: block; font-size: .75rem; color: var(--muted); font-weight: 500; }
        .jenis { font-weight: 700; }
        td.na { text-align: center; color: var(--muted); font-size: .78rem; font-style: italic; }
        .chip {
            display: inline-block; font-size: .7rem; font-weight: 700; padding: 2px 8px; border-radius: 99px;
            background: #e9efed; color: #86938f; margin: 1px 2px 1px 0; white-space: nowrap;
        }
        .chip.lb { background: var(--lb-soft); color: var(--lb); }
        .chip.prod { background: var(--prod-soft); color: var(--prod); }
        .chip.fresh { background: var(--fresh-soft); color: #9a6806; }
        .chip.st { background: var(--st-soft); color: var(--st); }
        .chip.part { background: #fdf0d5; color: #9a6806; }
        .chip.teco { background: #dff3e8; color: var(--good); margin-left: 6px; }
        .chip.amb { background: #fdecea; color: var(--bad); }

        tr.detail > td { background: #f7fbfa; padding: 16px 18px 20px; white-space: normal; }
        .detail-grid { display: grid; gap: 20px; }
        .detail h3 { font-family: var(--font-display); font-size: .98rem; font-weight: 700; margin-bottom: 8px; }
        .detail .tbl { background: #fff; border: 1px solid var(--line); border-radius: 10px; overflow: hidden; }
        .detail table { font-size: .82rem; }
        .detail th, .detail td { padding: 8px 10px; }
        .mini { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; }
        .mini div { background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 10px 12px; }
        .mini span { display: block; font-size: .76rem; color: var(--muted); }
        .mini b { font-family: var(--font-display); font-size: 1.15rem; font-variant-numeric: tabular-nums; }
        .note { font-size: .82rem; color: var(--muted); padding: 10px 2px 0; }
        .note.pad { padding: 14px; background: #fff; border: 1px dashed var(--line); border-radius: 10px; }

        .empty-row { text-align: center; color: var(--muted); padding: 36px 16px !important; }

        details.how { margin: 0 0 60px; background: var(--surface); border: 1px solid var(--line); border-radius: 16px; padding: 14px 18px; }
        details.how summary { cursor: pointer; font-weight: 700; }
        details.how ul { margin: 10px 0 2px 18px; color: var(--muted); display: grid; gap: 4px; }

        body.is-busy #app { opacity: .6; }
        #app { transition: opacity .2s; }

        @media (max-width: 640px) {
            .grid-charts { grid-template-columns: 1fr; }
            .filters { width: 100%; }
            .tools input { width: 100%; }
        }
        @media (prefers-reduced-motion: reduce) {
            .fill, .chev, #app { transition: none; }
            body.is-busy .progress-line i { animation: none; }
        }
    </style>
</head>
<body>

    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">
                <img src="{{ asset('images/logo.png') }}" alt="Logo">
                <div>
                    <div class="brand-name">Production Insight</div>
                    <div class="brand-sub">Plant Jombang</div>
                </div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
                <a href="{{ route('insight.clearance.index') }}" class="back-link">Production Clearance Record</a>
                <a href="{{ route('dashboard') }}" class="back-link">Kembali ke menu utama</a>
            </div>
        </div>
        <div class="progress-line" aria-hidden="true"><i></i></div>
    </header>

    <main class="wrap" id="app">

        <section class="hero">
            <div>
                <h1>Dari kandang sampai gudang</h1>
                <p>Satu alur per PO: ayam yang datang, susutnya, hasil produksinya, sampai yang sudah diserahterimakan ke gudang.</p>
                <div class="period" id="periodLabel">Memuat periode...</div>
            </div>

            <div class="filters" role="group" aria-label="Filter periode">
                <div class="seg" role="group" aria-label="Jenis periode">
                    <button type="button" id="segBulan" aria-pressed="true">Bulan</button>
                    <button type="button" id="segRentang" aria-pressed="false">Rentang tanggal</button>
                </div>
                <input type="month" id="fBulan" aria-label="Bulan">
                <span id="rentangWrap" hidden style="display:none;">
                    <input type="date" id="fDari" aria-label="Dari tanggal">
                    <span class="sep">sampai</span>
                    <input type="date" id="fSampai" aria-label="Sampai tanggal">
                </span>
                <select id="fJenis" aria-label="Jenis PO">
                    <option value="">Semua jenis PO</option>
                    <option value="FEH0">FEH0</option>
                    <option value="FEH1">FEH1</option>
                    <option value="FEH2">FEH2</option>
                    <option value="FEHM">FEHM</option>
                    <option value="FEHT">FEHT</option>
                </select>
                <button type="button" class="btn-reload" id="btnReload">Muat ulang</button>
            </div>
        </section>

        <div class="alert error" id="errorBox" hidden role="alert">
            <span id="errorText"></span>
            <button type="button" id="btnRetry">Coba lagi</button>
        </div>
        <div class="alert warn" id="ambiguBox" hidden>
            <span id="ambiguText"></span>
        </div>

        <section class="stages" id="stages" aria-label="Ringkasan alur produksi"></section>

        <div class="facts" id="facts"></div>

        <section class="grid-charts">
            <div class="card wide">
                <h2>Tren harian</h2>
                <p class="hint">Kg Live Birds yang datang, kg netto setelah bongkar, dan kg hasil Serah Terima pada tanggal yang sama.</p>
                <div class="chart-body" id="boxTrend"></div>
            </div>
            <div class="card">
                <h2>Perbandingan per jenis PO</h2>
                <p class="hint">Kg netto, hasil FG/BP, qty Fresh, dan Serah Terima.</p>
                <div class="chart-body" id="boxJenis"></div>
            </div>
            <div class="card">
                <h2>Susut per PO</h2>
                <p class="hint">Hanya dari rit yang sudah selesai. Garis putus-putus adalah batas 4%.</p>
                <div class="chart-body" id="boxSusut"></div>
            </div>
            <div class="card">
                <h2>Yield per PO</h2>
                <p class="hint">Hasil dibagi kg netto PO yang sama. Menampilkan 12 PO terbaru yang punya data hasil.</p>
                <div class="chart-body" id="boxYield"></div>
            </div>
        </section>

        <section class="card table-card">
            <div class="table-head">
                <div>
                    <h2>Rincian per PO</h2>
                    <p class="hint" style="margin:2px 0 0;">Klik baris untuk melihat rit, produk Fresh, dan batch Serah Terima.</p>
                </div>
                <div class="tools">
                    <input type="search" id="fCari" placeholder="Cari nomor PO" aria-label="Cari nomor PO">
                    <select id="fUrut" aria-label="Urutkan">
                        <option value="terbaru">Terbaru dulu</option>
                        <option value="susut">Susut tertinggi</option>
                        <option value="yieldSt">Yield Serah Terima terendah</option>
                        <option value="nomor">Nomor PO</option>
                    </select>
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th class="tg"></th>
                            <th>No. PO</th>
                            <th>Jenis</th>
                            <th>Tahap terisi</th>
                            <th class="r">Kg DTA</th>
                            <th class="r">Kg netto</th>
                            <th class="r">Susut</th>
                            <th class="r">Hasil FG/BP (kg)</th>
                            <th class="r">Fresh main (qty)</th>
                            <th class="r">Serah Terima (kg)</th>
                        </tr>
                    </thead>
                    <tbody id="poBody">
                        <tr><td colspan="10" class="empty-row">Memuat data...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <details class="how">
            <summary>Cara membaca angka</summary>
            <ul>
                <li>Kg netto, ekor netto, dan ayam mati dihitung dari rit yang sudah melewati Setelah Bongkar. Susut dihitung dari rit yang sama, jadi PO yang masih berjalan tidak membuat susut tampak besar.</li>
                <li>Yield selalu dibagi kg netto PO yang sama. Ringkasan di atas hanya membandingkan PO yang sudah punya data di tahap itu.</li>
                <li>Hasil produksi (titik nol, FG/BP, by-product) diinput supervisor di Dashboard Produksi Bulanan. PO yang belum diinput tampil kosong di kolom hasil.</li>
                <li>Qty Produksi Fresh dianggap berunit kg.</li>
                <li>Serah Terima menghitung bag yang tidak di-reject. Batch disambungkan ke PO lewat tanggal produksi dan jenis PO, karena tabelnya tidak menyimpan nomor PO. Kalau satu tanggal punya lebih dari satu PO berjenis sama, batch itu tidak dimasukkan ke PO mana pun dan diberi tanda Ambigu.</li>
                <li>Warna susut: hijau sampai 3%, kuning sampai 4%, merah di atas 4%.</li>
                <li>Tanda "-" berarti datanya belum diinput. PO selain FEH0 umumnya tidak memakai Report Live Birds, jadi kolom Kg DTA, Kg netto, dan Susut ditulis "Tidak lewat Live Birds".</li>
                <li>Tally Pro disambungkan ke PO lewat tanggal dan jenis PO dari kode produknya (kode 1 sampai 36 masuk PO FEH1), sama seperti Serah Terima. Tally ditampilkan di baris PO FEH1, bukan FEH0.</li>
            </ul>
        </details>
    </main>

    <script>
        const URL_DATA = @json(route('insight.data'));
        const URL_DETAIL = @json(route('insight.po-detail'));
        const SUSUT_OK = 3;
        const SUSUT_MAX = 4;
        const COLOR = { lb: '#2b6f9e', lbLight: '#8bb4cf', prod: '#0f8a67', fresh: '#c98a0b', st: '#6250c4', good: '#12804f', warn: '#d9a23a', bad: '#c0392b' };

        let mode = 'bulan';
        let DATA = null;
        let charts = {};
        let detailCache = {};
        let reqId = 0;

        const $ = id => document.getElementById(id);

        // ---------- format ----------
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const fmt = (n, d = 0) => (n === null || n === undefined || isNaN(n)) ? '-' : Number(n).toLocaleString('id-ID', { maximumFractionDigits: d });
        const pct = (n, d = 1) => (n === null || n === undefined || isNaN(n)) ? '-' : fmt(n, d) + '%';
        const clamp = (n, a, b) => Math.max(a, Math.min(b, n));
        const susutClass = v => v === null || v === undefined ? '' : (v <= SUSUT_OK ? 'good' : (v <= SUSUT_MAX ? 'warn' : 'bad'));
        const sum = (arr, fn) => arr.reduce((a, x) => a + (Number(fn(x)) || 0), 0);

        function localMonth() {
            const d = new Date();
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
        }
        function localDate(d) {
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }
        function longDate(s) {
            return new Date(s + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        }

        // ---------- filter ----------
        function setMode(m) {
            mode = m;
            $('segBulan').setAttribute('aria-pressed', m === 'bulan');
            $('segRentang').setAttribute('aria-pressed', m === 'rentang');
            $('fBulan').hidden = m !== 'bulan';
            const rw = $('rentangWrap');
            rw.hidden = m !== 'rentang';
            rw.style.display = m === 'rentang' ? 'inline-flex' : 'none';
            rw.style.alignItems = 'center';
            rw.style.gap = '8px';
            loadData();
        }

        function buildParams() {
            const p = new URLSearchParams();
            if (mode === 'bulan') {
                if ($('fBulan').value) p.set('bulan', $('fBulan').value);
            } else {
                if ($('fDari').value) p.set('dari', $('fDari').value);
                if ($('fSampai').value) p.set('sampai', $('fSampai').value);
            }
            if ($('fJenis').value) p.set('jenis_po', $('fJenis').value);
            return p;
        }

        async function loadData() {
            const my = ++reqId;
            document.body.classList.add('is-busy');
            $('errorBox').hidden = true;
            try {
                const res = await fetch(URL_DATA + '?' + buildParams().toString(), { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Server menjawab kode ' + res.status + '.');
                const json = await res.json();
                if (my !== reqId) return; // permintaan lama, abaikan
                DATA = json;
                detailCache = {};
                renderAll();
            } catch (err) {
                if (my !== reqId) return;
                $('errorText').textContent = 'Data belum bisa dimuat. ' + err.message + ' Periksa koneksi ke server, lalu coba lagi.';
                $('errorBox').hidden = false;
            } finally {
                if (my === reqId) document.body.classList.remove('is-busy');
            }
        }

        function renderAll() {
            renderPeriod();
            renderAmbigu();
            renderStages();
            renderFacts();
            renderCharts();
            renderTable();
        }

        function renderPeriod() {
            const n = DATA.summary.jumlahPo;
            const jenis = DATA.jenisPo ? ', jenis ' + DATA.jenisPo : '';
            $('periodLabel').textContent = longDate(DATA.dari) + ' sampai ' + longDate(DATA.sampai) + ', ' + n + ' PO' + jenis;
        }

        function renderAmbigu() {
            const s = DATA.summary.serahTerima;
            const t = DATA.summary.tally || { ambiguHari: 0, ambiguKg: 0, tidakTerpetakanKg: 0 };
            const box = $('ambiguBox');
            const pesan = [];
            if (s.ambiguBatch > 0) {
                pesan.push(s.ambiguBatch + ' batch Serah Terima (' + fmt(s.ambiguKg, 0) + ' kg) belum dimasukkan ke PO mana pun, karena pada tanggal itu ada lebih dari satu PO dengan jenis yang sama. Angka Serah Terima di bawah memang lebih kecil dari yang sebenarnya.');
            }
            if (t.ambiguHari > 0) {
                pesan.push('Tally Pro pada ' + t.ambiguHari + ' tanggal (' + fmt(t.ambiguKg, 0) + ' kg) belum dimasukkan ke PO mana pun, karena tanggal itu punya lebih dari satu PO.');
            }
            if (t.tidakTerpetakanKg > 0) {
                pesan.push('Tally Pro sebanyak ' + fmt(t.tidakTerpetakanKg, 0) + ' kg belum terpetakan ke PO mana pun: kode produknya belum punya jenis PO, atau tidak ada PO jenis itu pada tanggalnya.');
            }
            $('ambiguText').textContent = pesan.join(' ');
            box.hidden = pesan.length === 0;
        }

        // ---------- stages ----------
        function stageHtml(cls, title, cov, big, unit, caption, barVal, barText, lines) {
            const has = barVal !== null && barVal !== undefined && !isNaN(barVal);
            return `
                <article class="stage ${cls}">
                    <div class="stage-head">
                        <div class="stage-title">${title}</div>
                        <div class="stage-cov">${cov}</div>
                    </div>
                    <div class="stage-big num">${big}<small>${unit}</small></div>
                    <div class="stage-cap">${caption}</div>
                    <div class="track"><div class="fill" data-w="${has ? clamp(barVal, 0, 100) : 0}"></div></div>
                    <div class="bar-label ${has ? '' : 'none'}">${has ? barText : 'Belum ada data untuk dihitung'}</div>
                    <dl>${lines.map(l => `<div><dt>${l[0]}</dt><dd class="num ${l[2] || ''}">${l[1]}</dd></div>`).join('')}</dl>
                </article>`;
        }

        function renderStages() {
            const S = DATA.summary;
            const rows = DATA.perPo;
            const kgDtaSelesai = sum(rows, r => r.lb.kgDtaSelesai);
            const total = S.jumlahPo;

            const lb = stageHtml('lb', 'Live Birds', S.lb.ritSelesai + ' dari ' + S.lb.totalRit + ' rit selesai',
                fmt(S.lb.kgNetto, 0), 'kg', 'netto setelah bongkar',
                S.lb.susutPct === null ? null : 100 - S.lb.susutPct,
                'Netto ' + pct(S.lb.susutPct === null ? null : 100 - S.lb.susutPct) + ' dari DTA',
                [
                    ['Kg DTA (rit selesai)', fmt(kgDtaSelesai, 0) + ' kg'],
                    ['Susut', pct(S.lb.susutPct, 2), susutClass(S.lb.susutPct)],
                    ['Ayam mati', fmt(S.lb.mati) + ' ekor'],
                    ['Ekor netto', fmt(S.lb.ekorNetto) + ' ekor'],
                ]);

            const pr = S.produksi;
            const prod = stageHtml('prod', 'Hasil produksi', pr.jumlahPo + ' dari ' + total + ' PO',
                fmt(pr.kgFgBp, 0), 'kg', 'FG/BP',
                pr.yieldFgBp, 'Yield FG/BP ' + pct(pr.yieldFgBp) + ' dari netto',
                [
                    ['Titik nol', fmt(pr.kgTitikNol, 0) + ' kg (' + pct(pr.yieldTitikNol) + ')'],
                    ['By-product', fmt(pr.kgByProduct, 0) + ' kg (' + pct(pr.yieldByProduct) + ')'],
                    ['Total hasil', fmt(pr.totalHasil, 0) + ' kg'],
                ]);

            const fr = S.fresh;
            const fresh = stageHtml('fresh', 'Produksi Fresh', fr.jumlahPo + ' dari ' + total + ' PO',
                fmt(fr.qtyMain, 0), 'qty', 'main product',
                fr.yieldMain, 'Yield main ' + pct(fr.yieldMain) + ' dari netto',
                [
                    ['By-product', fmt(fr.qtyByProduct, 0)],
                    ['Qty total', fmt(fr.qtyTotal, 0)],
                ]);

            const st = S.serahTerima;
            const serah = stageHtml('st', 'Serah Terima', st.jumlahPo + ' dari ' + total + ' PO',
                fmt(st.kg, 0), 'kg', 'bag yang lolos',
                st.yieldPct, 'Yield ' + pct(st.yieldPct) + ' dari netto',
                [
                    ['Bag', fmt(st.bag) + (st.bagReject ? ' (reject ' + fmt(st.bagReject) + ')' : '')],
                    ['Batch', fmt(st.batch)],
                    ['Kg reject', fmt(st.kgReject, 0) + ' kg', st.kgReject > 0 ? 'bad' : ''],
                ]);

            const tl = S.tally || { jumlahPo: 0, kelompok: {}, kg: 0, ekor: 0, yieldPct: null, ambiguHari: 0 };
            const kel = k => (tl.kelompok && tl.kelompok[k]) ? fmt(tl.kelompok[k].kg, 0) + ' kg' : '-';
            const tallyStage = stageHtml('tally', 'Tally Produksi', tl.jumlahPo + ' dari ' + total + ' PO',
                fmt(tl.kg, 0), 'kg', 'KW 1, KW 2, Griller Mix, Boneless',
                tl.yieldPct, 'Yield ' + pct(tl.yieldPct) + ' dari netto',
                [
                    ['KW 1', kel('kw1')],
                    ['KW 2', kel('kw2')],
                    ['Griller Mix', kel('griller_mix')],
                    ['Bahan Boneless', kel('bahan_boneless')],
                    ['Ekor', fmt(tl.ekor) + ' ekor'],
                ]);

            $('stages').innerHTML = lb + prod + fresh + tallyStage + serah;
            requestAnimationFrame(() => requestAnimationFrame(() => {
                document.querySelectorAll('#stages .fill').forEach(f => { f.style.width = f.dataset.w + '%'; });
            }));
        }

        function renderFacts() {
            const S = DATA.summary;
            $('facts').innerHTML = `
                <span><b>${fmt(S.jumlahPo)}</b> PO di periode ini</span>
                <span><b>${fmt(S.jumlahPoTeco)}</b> PO sudah TECO</span>
                <span><b>${fmt(S.jumlahPoLbLengkap)}</b> PO dengan semua rit selesai</span>
                <span><b>${fmt(S.lb.kgDta, 0)}</b> kg DTA tercatat (semua rit)</span>`;
        }

        // ---------- charts ----------
        Chart.defaults.font.family = "'Figtree', 'Segoe UI', sans-serif";
        Chart.defaults.color = '#5d716d';

        function baseOptions(unit, d = 0) {
            return {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                    tooltip: { callbacks: { label: c => ' ' + c.dataset.label + ': ' + fmt(c.parsed.y, d) + (unit ? ' ' + unit : '') } },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { callback: v => fmt(v, d) }, grid: { color: '#e6eeec' } },
                },
            };
        }

        function mountChart(key, boxId, hasData, emptyMsg, build) {
            if (charts[key]) { charts[key].destroy(); delete charts[key]; }
            const box = $(boxId);
            if (!hasData) { box.innerHTML = '<div class="empty">' + emptyMsg + '</div>'; return; }
            box.innerHTML = '<canvas></canvas>';
            charts[key] = new Chart(box.firstElementChild, build());
        }

        function renderCharts() {
            const trend = DATA.trend || [];
            mountChart('trend', 'boxTrend', trend.length > 0, 'Belum ada kedatangan atau Serah Terima pada periode ini.', () => ({
                type: 'line',
                data: {
                    labels: trend.map(t => t.label),
                    datasets: [
                        { label: 'DTA', data: trend.map(t => t.kgDta), borderColor: COLOR.lbLight, backgroundColor: COLOR.lbLight, borderDash: [6, 4], pointRadius: 2, tension: 0.25 },
                        { label: 'Netto', data: trend.map(t => t.kgNetto), borderColor: COLOR.lb, backgroundColor: COLOR.lb, pointRadius: 2, tension: 0.25 },
                        { label: 'Serah Terima', data: trend.map(t => t.kgSerahTerima), borderColor: COLOR.st, backgroundColor: COLOR.st, pointRadius: 2, tension: 0.25 },
                    ],
                },
                options: baseOptions('kg', 0),
            }));

            const jenis = DATA.perJenis || [];
            mountChart('jenis', 'boxJenis', jenis.length > 0, 'Belum ada PO pada periode ini.', () => ({
                type: 'bar',
                data: {
                    labels: jenis.map(j => j.jenisPo),
                    datasets: [
                        { label: 'Netto', data: jenis.map(j => j.kgNetto), backgroundColor: COLOR.lb, borderRadius: 4 },
                        { label: 'FG/BP', data: jenis.map(j => j.kgFgBp), backgroundColor: COLOR.prod, borderRadius: 4 },
                        { label: 'Fresh', data: jenis.map(j => j.qtyFresh), backgroundColor: COLOR.fresh, borderRadius: 4 },
                        { label: 'Serah Terima', data: jenis.map(j => j.kgSerahTerima), backgroundColor: COLOR.st, borderRadius: 4 },
                    ],
                },
                options: baseOptions('kg', 0),
            }));

            const rows = DATA.perPo.slice().sort((a, b) => a.tanggalSort.localeCompare(b.tanggalSort));

            const susutRows = rows.filter(r => r.lb.susutPct !== null).slice(-20);
            mountChart('susut', 'boxSusut', susutRows.length > 0, 'Belum ada rit yang selesai Setelah Bongkar.', () => {
                const opt = baseOptions('%', 2);
                opt.plugins.legend.display = false;
                return {
                    data: {
                        labels: susutRows.map(r => r.nomorPo),
                        datasets: [
                            {
                                type: 'bar', label: 'Susut',
                                data: susutRows.map(r => r.lb.susutPct),
                                backgroundColor: susutRows.map(r => r.lb.susutPct <= SUSUT_OK ? COLOR.good : (r.lb.susutPct <= SUSUT_MAX ? COLOR.warn : COLOR.bad)),
                                borderRadius: 4,
                            },
                            {
                                type: 'line', label: 'Batas ' + SUSUT_MAX + '%',
                                data: susutRows.map(() => SUSUT_MAX),
                                borderColor: COLOR.bad, borderDash: [6, 4], borderWidth: 1.5, pointRadius: 0,
                            },
                        ],
                    },
                    options: opt,
                };
            });

            const yieldRows = rows.filter(r => (r.produksi && r.produksi.yieldFgBp !== null) || (r.serahTerima && r.serahTerima.yieldPct !== null)).slice(-12);
            mountChart('yield', 'boxYield', yieldRows.length > 0, 'Belum ada PO dengan data hasil produksi atau Serah Terima.', () => ({
                type: 'bar',
                data: {
                    labels: yieldRows.map(r => r.nomorPo),
                    datasets: [
                        { label: 'Yield FG/BP', data: yieldRows.map(r => r.produksi ? r.produksi.yieldFgBp : null), backgroundColor: COLOR.prod, borderRadius: 4 },
                        { label: 'Yield Serah Terima', data: yieldRows.map(r => r.serahTerima ? r.serahTerima.yieldPct : null), backgroundColor: COLOR.st, borderRadius: 4 },
                    ],
                },
                options: baseOptions('%', 1),
            }));
        }

        // ---------- table ----------
        const chevron = '<svg class="chev" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 4l6 6-6 6"/></svg>';

        function visibleRows() {
            const q = $('fCari').value.trim().toUpperCase();
            let rows = DATA.perPo.filter(r => !q || r.nomorPo.toUpperCase().includes(q));
            const key = $('fUrut').value;
            const nullLast = (a, b, dir) => {
                if (a === null && b === null) return 0;
                if (a === null) return 1;
                if (b === null) return -1;
                return dir * (a - b);
            };
            if (key === 'susut') rows.sort((a, b) => nullLast(a.lb.susutPct, b.lb.susutPct, -1));
            else if (key === 'yieldSt') rows.sort((a, b) => nullLast(a.serahTerima ? a.serahTerima.yieldPct : null, b.serahTerima ? b.serahTerima.yieldPct : null, 1));
            else if (key === 'nomor') rows.sort((a, b) => a.nomorPo.localeCompare(b.nomorPo, 'id', { numeric: true }));
            return rows;
        }

        function tahapChips(r) {
            const lb = r.lb;
            let lbCls = 'chip', lbTxt = 'LB';
            if (lb.totalRit > 0) {
                lbCls = 'chip ' + (lb.ritLengkap ? 'lb' : 'part');
                lbTxt = 'LB ' + lb.ritSelesai + '/' + lb.totalRit;
            }
            return `<span class="${lbCls}">${lbTxt}</span>`
                + `<span class="chip ${r.tahap.produksi ? 'prod' : ''}">Produksi</span>`
                + `<span class="chip ${r.tahap.fresh ? 'fresh' : ''}">Fresh</span>`
                + `<span class="chip ${r.tahap.serahTerima ? 'st' : ''}">Serah Terima</span>`;
        }

        function renderTable() {
            const tbody = $('poBody');
            if (!DATA.perPo.length) {
                tbody.innerHTML = '<tr><td colspan="10" class="empty-row">Belum ada PO pada periode ini. Ubah bulan, rentang tanggal, atau jenis PO.</td></tr>';
                return;
            }
            const rows = visibleRows();
            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="10" class="empty-row">Tidak ada PO yang cocok dengan pencarian.</td></tr>';
                return;
            }

            tbody.innerHTML = rows.map(r => {
                const lb = r.lb, p = r.produksi, f = r.fresh, s = r.serahTerima;
                // PO yang bukan FEH0 umumnya tidak lewat Live Birds: bedakan dari "belum diinput".
                const tanpaLb = lb.totalRit === 0 && r.jenisPo !== 'FEH0';
                const kolomLb = tanpaLb
                    ? '<td class="na" colspan="3" title="PO jenis ini tidak memakai alur Report LB">Tidak lewat Live Birds</td>'
                    : `<td class="r">${lb.totalRit ? fmt(lb.kgDta, 0) : '-'}</td>
                    <td class="r">${lb.ritSelesai ? fmt(lb.kgNetto, 0) : '-'}</td>
                    <td class="r ${susutClass(lb.susutPct)}">${pct(lb.susutPct, 2)}</td>`;
                const ambig = r.serahTerimaAmbigu ? '<span class="chip amb" title="Ada batch Serah Terima pada tanggal PO ini yang tidak bisa dipastikan milik PO yang mana.">Ambigu</span>' : '';
                return `
                <tr class="po-row" data-po="${esc(r.nomorPo)}" tabindex="0" role="button" aria-expanded="false">
                    <td class="tg">${chevron}</td>
                    <td class="nw"><div class="po-no">${esc(r.nomorPo)}</div><div class="po-sub">${esc(r.tanggal)}</div></td>
                    <td class="nw"><span class="jenis">${esc(r.jenisPo)}</span>${r.teco ? '<span class="chip teco">TECO</span>' : ''}</td>
                    <td>${tahapChips(r)}</td>
                    ${kolomLb}
                    <td class="r">${p ? fmt(p.kgFgBp, 0) + '<span class="sub">' + pct(p.yieldFgBp) + '</span>' : '-'}</td>
                    <td class="r">${f ? fmt(f.qtyMain, 0) + '<span class="sub">' + pct(f.yieldMain) + '</span>' : '-'}</td>
                    <td class="r">${s ? fmt(s.kg, 0) + '<span class="sub">' + pct(s.yieldPct) + '</span>' : '-'}${ambig}</td>
                </tr>
                <tr class="detail" hidden><td colspan="10"><div class="detail"></div></td></tr>`;
            }).join('');
        }

        async function togglePo(tr) {
            const detailTr = tr.nextElementSibling;
            const box = detailTr.querySelector('.detail');
            const noPo = tr.dataset.po;

            if (!detailTr.hidden) {
                detailTr.hidden = true;
                tr.classList.remove('open');
                tr.setAttribute('aria-expanded', 'false');
                return;
            }
            detailTr.hidden = false;
            tr.classList.add('open');
            tr.setAttribute('aria-expanded', 'true');

            const row = DATA.perPo.find(x => x.nomorPo === noPo);

            if (detailCache[noPo]) { box.innerHTML = detailHtml(row, detailCache[noPo]); return; }

            box.innerHTML = '<div class="note">Memuat rincian...</div>';
            try {
                const res = await fetch(URL_DETAIL + '?no_po=' + encodeURIComponent(noPo), { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Server menjawab kode ' + res.status + '.');
                const d = await res.json();
                detailCache[noPo] = d;
                box.innerHTML = detailHtml(row, d);
            } catch (err) {
                box.innerHTML = '<div class="note pad">Rincian belum bisa dimuat. ' + esc(err.message) + ' Tutup baris ini lalu buka lagi untuk mencoba ulang.</div>';
            }
        }

        function produksiBlock(r) {
            const p = r.produksi;
            if (!p) return '<div class="note pad">Hasil produksi PO ini belum diinput di Dashboard Produksi Bulanan.</div>';
            const items = [
                ['Titik nol', fmt(p.kgTitikNol, 1) + ' kg', 'yield ' + pct(p.yieldTitikNol)],
                ['Bulu dan darah', fmt(p.kgBuluDarah, 1) + ' kg', ''],
                ['FG/BP', fmt(p.kgFgBp, 1) + ' kg', 'yield ' + pct(p.yieldFgBp)],
                ['By-product', fmt(p.kgByProduct, 1) + ' kg', 'yield ' + pct(p.yieldByProduct)],
                ['Griller', fmt(p.prodGriller, 1) + ' kg', ''],
                ['Parting', fmt(p.prodParting, 1) + ' kg', ''],
                ['Marinasi', fmt(p.prodMarinasi, 1) + ' kg', ''],
                ['KW2', pct(p.pctKw2, 2), ''],
                ['Defect', pct(p.pctDefect, 2), ''],
            ];
            return '<div class="mini">' + items.map(i => `<div><span>${i[0]}</span><b>${i[1]}</b>${i[2] ? '<span>' + i[2] + '</span>' : ''}</div>`).join('') + '</div>';
        }

        function ritTable(rits) {
            if (!rits.length) return '<div class="note pad">Belum ada rit Live Birds untuk PO ini.</div>';
            const body = rits.map(x => `
                <tr>
                    <td class="nw">${esc(x.tanggal)}<span class="sub">${esc(x.jam || '-')}</span></td>
                    <td class="nw"><b>${esc(x.noRit)}</b></td>
                    <td>${esc(x.farm || '-')}<span class="sub">${esc(x.area || '-')}</span></td>
                    <td class="r">${fmt(x.kgDta, 1)}</td>
                    <td class="r">${fmt(x.ekorDta)}</td>
                    <td class="r">${x.kgNetto === null ? '-' : fmt(x.kgNetto, 1)}</td>
                    <td class="r">${x.ekorNetto === null ? '-' : fmt(x.ekorNetto)}</td>
                    <td class="r">${x.mati === null ? '-' : fmt(x.mati)}</td>
                    <td class="r ${susutClass(x.susutPercent)}">${pct(x.susutPercent, 2)}</td>
                    <td class="r">${x.hangingEkor === null ? '-' : fmt(x.hangingEkor)}${x.hangingStatus ? '<span class="sub">' + esc(x.hangingStatus) + '</span>' : ''}</td>
                    <td class="nw">${esc(x.status)}</td>
                </tr>`).join('');
            return `<div class="tbl table-wrap"><table>
                <thead><tr><th>Tanggal</th><th>Rit</th><th>Farm</th><th class="r">Kg DTA</th><th class="r">Ekor DTA</th><th class="r">Kg netto</th><th class="r">Ekor netto</th><th class="r">Mati</th><th class="r">Susut</th><th class="r">Ekor hanging</th><th>Status</th></tr></thead>
                <tbody>${body}</tbody></table></div>`;
        }

        function freshTable(list) {
            if (!list.length) return '<div class="note pad">Belum ada input Produksi Fresh untuk PO ini.</div>';
            const body = list.map(x => `
                <tr>
                    <td class="nw">${esc(x.kodeProduk)}</td>
                    <td>${esc(x.namaProduk)}</td>
                    <td><span class="chip ${x.tipe === 'main' ? 'prod' : 'fresh'}">${x.tipe === 'main' ? 'Main' : 'By-product'}</span></td>
                    <td class="r">${fmt(x.qty, 2)}</td>
                    <td class="r">${pct(x.persen)}</td>
                    <td class="r">${fmt(x.jumlahEntri)}</td>
                </tr>`).join('');
            return `<div class="tbl table-wrap"><table>
                <thead><tr><th>Kode</th><th>Nama produk</th><th>Tipe</th><th class="r">Qty</th><th class="r">Porsi</th><th class="r">Entri</th></tr></thead>
                <tbody>${body}</tbody></table></div>`;
        }

        function serahTable(st) {
            const ambig = st.ambigu ? '<div class="note">Ada batch lain pada tanggal PO ini yang tidak bisa dipastikan milik PO yang mana, jadi tidak ikut dihitung di sini.</div>' : '';
            if (!st.batches.length) return '<div class="note pad">Belum ada batch Serah Terima yang terpetakan ke PO ini.</div>' + ambig;
            const body = st.batches.map(x => `
                <tr>
                    <td class="nw"><b>${esc(x.kodeBatch)}</b></td>
                    <td class="nw">${esc(x.tanggal)}</td>
                    <td class="nw">${esc(x.kodeProduk)}</td>
                    <td>${esc(x.namaProduk)}</td>
                    <td class="r">${fmt(x.bag)}${x.bagReject ? '<span class="sub bad">reject ' + fmt(x.bagReject) + '</span>' : ''}</td>
                    <td class="r">${fmt(x.kg, 1)}</td>
                    <td class="r ${x.kgReject > 0 ? 'bad' : ''}">${x.kgReject > 0 ? fmt(x.kgReject, 1) : '-'}</td>
                    <td><span class="chip ${x.approved ? 'prod' : ''}">${x.approved ? 'Disetujui' : 'Belum disetujui'}</span></td>
                </tr>`).join('');
            return `<div class="tbl table-wrap"><table>
                <thead><tr><th>Kode batch</th><th>Tanggal</th><th>Kode</th><th>Nama produk</th><th class="r">Bag</th><th class="r">Kg</th><th class="r">Kg reject</th><th>Persetujuan</th></tr></thead>
                <tbody>${body}</tbody></table></div>` + ambig;
        }

        function tallyBlock(t) {
            const amb = t && t.ambigu ? '<div class="note">Ada data Tally pada tanggal PO ini yang dipakai bersama PO lain, jadi tidak dimasukkan ke PO mana pun.</div>' : '';
            if (!t || !t.hari || !t.hari.length) return '<div class="note pad">Belum ada data Tally Pro yang terpetakan ke PO ini.</div>' + amb;
            const body = t.hari.map(h => `
                <tr>
                    <td class="nw">${esc(h.tanggal)}</td>
                    <td class="r">${fmt(h.kelompok.kw1.kg, 1)}</td>
                    <td class="r">${fmt(h.kelompok.kw2.kg, 1)}</td>
                    <td class="r">${fmt(h.kelompok.griller_mix.kg, 1)}</td>
                    <td class="r">${fmt(h.kelompok.bahan_boneless.kg, 1)}</td>
                    <td class="r"><b>${fmt(h.kg, 1)}</b></td>
                    <td class="r">${fmt(h.ekor)}</td>
                </tr>`).join('');
            return `<div class="tbl table-wrap"><table>
                <thead><tr><th>Tanggal</th><th class="r">KW 1 (kg)</th><th class="r">KW 2 (kg)</th><th class="r">Griller Mix (kg)</th><th class="r">Bahan Boneless (kg)</th><th class="r">Total (kg)</th><th class="r">Ekor</th></tr></thead>
                <tbody>${body}</tbody></table></div>` + amb;
        }

        function detailHtml(row, d) {
            return `<div class="detail-grid">
                <div><h3>Hasil produksi harian</h3>${produksiBlock(row)}</div>
                <div><h3>Rit Live Birds</h3>${ritTable(d.rit)}</div>
                <div><h3>Produksi Fresh per produk</h3>${freshTable(d.fresh)}</div>
                <div><h3>Tally Produksi</h3>${tallyBlock(d.tally)}</div>
                <div><h3>Batch Serah Terima</h3>${serahTable(d.serahTerima)}</div>
            </div>`;
        }

        // ---------- events ----------
        $('poBody').addEventListener('click', e => {
            const tr = e.target.closest('tr.po-row');
            if (tr) togglePo(tr);
        });
        $('poBody').addEventListener('keydown', e => {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            const tr = e.target.closest('tr.po-row');
            if (tr) { e.preventDefault(); togglePo(tr); }
        });
        $('segBulan').addEventListener('click', () => setMode('bulan'));
        $('segRentang').addEventListener('click', () => setMode('rentang'));
        $('fBulan').addEventListener('change', loadData);
        $('fDari').addEventListener('change', loadData);
        $('fSampai').addEventListener('change', loadData);
        $('fJenis').addEventListener('change', loadData);
        $('btnReload').addEventListener('click', loadData);
        $('btnRetry').addEventListener('click', loadData);
        $('fCari').addEventListener('input', () => { if (DATA) renderTable(); });
        $('fUrut').addEventListener('change', () => { if (DATA) renderTable(); });

        // ---------- start ----------
        (function init() {
            const now = new Date();
            $('fBulan').value = localMonth();
            $('fDari').value = localDate(new Date(now.getFullYear(), now.getMonth(), 1));
            $('fSampai').value = localDate(now);
            loadData();
        })();
    </script>
</body>
</html>