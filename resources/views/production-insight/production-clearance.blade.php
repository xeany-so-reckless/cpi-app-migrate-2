<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Production Clearance Record</title>
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.0.3/qrcode.min.js"></script>
    <style>
        :root {
            --canvas: #eef3f2; --surface: #ffffff; --ink: #12302b; --muted: #5d716d;
            --line: #dbe5e2; --soft: #f4f8f7;
            --dirty: #b4730a; --dirty-soft: #fbefd3;
            --clean: #0f8a67; --clean-soft: #def3ec;
            --seal: #2b4a8f; --seal-soft: #e4eaf7;
            --good: #12804f; --bad: #c0392b;
            --font-display: 'Bricolage Grotesque', 'Segoe UI', sans-serif;
            --font-body: 'Figtree', 'Segoe UI', Tahoma, sans-serif;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: var(--canvas); color: var(--ink); font-family: var(--font-body); font-size: 14.5px; line-height: 1.5; }
        :focus-visible { outline: 3px solid #7cc4b4; outline-offset: 2px; border-radius: 6px; }
        [hidden] { display: none !important; }
        .num { font-variant-numeric: tabular-nums; }

        .topbar { position: sticky; top: 0; z-index: 50; background: var(--surface); border-bottom: 1px solid var(--line); }
        .topbar-inner { max-width: 1100px; margin: 0 auto; padding: 12px clamp(14px, 4vw, 32px); display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .brand { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .brand img { height: 34px; width: auto; }
        .brand-name { font-family: var(--font-display); font-weight: 700; font-size: 1.02rem; line-height: 1.15; }
        .brand-sub { font-size: .75rem; color: var(--muted); }
        .link-btn { color: var(--muted); text-decoration: none; font-weight: 600; font-size: .85rem; padding: 8px 14px; border: 1px solid var(--line); border-radius: 99px; white-space: nowrap; }
        .link-btn:hover { color: var(--ink); border-color: var(--ink); }
        .progress-line { height: 3px; overflow: hidden; }
        .progress-line i { display: block; height: 100%; width: 35%; background: var(--clean); opacity: 0; }
        body.is-busy .progress-line i { opacity: 1; animation: slide 1s ease-in-out infinite; }
        @keyframes slide { from { transform: translateX(-100%); } to { transform: translateX(300%); } }

        .wrap { max-width: 1100px; margin: 0 auto; padding: 0 clamp(14px, 4vw, 32px) 80px; }

        .head { padding: 28px 0 18px; display: flex; justify-content: space-between; gap: 20px; flex-wrap: wrap; align-items: flex-end; }
        .head h1 { font-family: var(--font-display); font-weight: 800; letter-spacing: -0.02em; font-size: clamp(1.8rem, 4vw, 2.5rem); line-height: 1.05; }
        .head p { color: var(--muted); margin-top: 6px; }
        .docmeta { font-size: .8rem; color: var(--muted); margin-top: 6px; }
        .datebox { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; background: var(--surface); border: 1px solid var(--line); border-radius: 14px; padding: 10px; }
        .datebox label { font-weight: 600; font-size: .85rem; padding-left: 4px; }

        input[type=text], input[type=number], input[type=date], input[type=password], textarea, select {
            font: inherit; font-size: .88rem; color: var(--ink); background: #fff;
            border: 1px solid var(--line); border-radius: 9px; padding: 7px 10px; width: 100%;
        }
        input:disabled, textarea:disabled { background: var(--soft); color: #6b7d79; }
        textarea { resize: vertical; min-height: 84px; }
        .datebox input { width: auto; height: 38px; }

        .btn { font: inherit; font-weight: 700; font-size: .86rem; border: 0; border-radius: 10px; padding: 9px 16px; cursor: pointer; background: var(--ink); color: #fff; }
        .btn:hover { background: #0b211d; }
        .btn:disabled { background: #b9c6c3; cursor: not-allowed; }
        .btn.ghost { background: #fff; color: var(--ink); border: 1px solid var(--line); }
        .btn.ghost:hover { border-color: var(--ink); background: #fff; }
        .btn.dirty { background: var(--dirty); } .btn.dirty:hover { background: #8f5a07; }
        .btn.clean { background: var(--clean); } .btn.clean:hover { background: #0b6b51; }
        .btn.seal { background: var(--seal); } .btn.seal:hover { background: #1f376d; }
        .btn.danger { background: var(--bad); } .btn.danger:hover { background: #962d22; }
        .btn.small { padding: 5px 10px; font-size: .78rem; border-radius: 8px; }

        .toolbar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-bottom: 16px; }
        .toolbar .grow { flex: 1; }
        .flag { font-size: .78rem; font-weight: 700; padding: 3px 10px; border-radius: 99px; }
        .flag.unsaved { background: #fdf0d5; color: #8f5a07; }
        .flag.saved { background: #dff3e8; color: var(--good); }
        .flag.locked { background: var(--seal-soft); color: var(--seal); }

        .steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 16px; }
        .step { background: var(--surface); border: 1px solid var(--line); border-radius: 14px; padding: 12px 14px; border-left: 5px solid #cfd9d6; }
        .step.on.dirty { border-left-color: var(--dirty); } .step.on.clean { border-left-color: var(--clean); } .step.on.spv { border-left-color: var(--seal); }
        .step b { display: block; font-family: var(--font-display); }
        .step span { font-size: .8rem; color: var(--muted); }
        .step.on span { color: var(--ink); }

        .alert { border-radius: 12px; padding: 12px 16px; margin-bottom: 14px; font-size: .88rem; border: 1px solid; }
        .alert.warn { background: #fff7e6; border-color: #f0d9a4; color: #7a5410; }
        .alert.error { background: #fdecea; border-color: #f2c0ba; color: #8e2a1f; display: flex; gap: 10px; align-items: flex-start; }
        .alert.error button { margin-left: auto; border: 0; background: transparent; font: inherit; font-weight: 700; color: inherit; text-decoration: underline; cursor: pointer; white-space: nowrap; }
        .alert ul { margin: 4px 0 0 18px; }

        .sec { background: var(--surface); border: 1px solid var(--line); border-top: 6px solid var(--c); border-radius: 16px; padding: 20px; margin-bottom: 16px; }
        .sec.dirty { --c: var(--dirty); --cs: var(--dirty-soft); }
        .sec.clean { --c: var(--clean); --cs: var(--clean-soft); }
        .sec.seal { --c: var(--seal); --cs: var(--seal-soft); }
        .sec-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
        .sec-head h2 { font-family: var(--font-display); font-weight: 800; font-size: 1.45rem; color: var(--c); letter-spacing: -0.01em; }
        .sec-head .halaman { font-size: .78rem; color: var(--muted); }
        .closed-note { font-size: .8rem; color: var(--ink); background: var(--cs); border-radius: 10px; padding: 6px 12px; }
        .shiftrow { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 18px; max-width: 560px; }
        .shiftrow label, .fld label { display: block; font-size: .78rem; font-weight: 700; color: var(--muted); margin-bottom: 4px; }

        h3.sub { font-family: var(--font-display); font-size: .98rem; margin: 20px 0 8px; }
        .tbl { border: 1px solid var(--line); border-radius: 12px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: .85rem; }
        th, td { padding: 8px 10px; text-align: left; border-top: 1px solid var(--line); vertical-align: middle; }
        th { background: var(--soft); font-size: .76rem; color: var(--muted); border-top: 0; white-space: nowrap; }
        .tbl td input { min-width: 120px; }
        .tbl .sm { font-size: .74rem; color: var(--muted); display: block; }
        .auto { font-weight: 700; }
        .tag { display: inline-block; font-size: .68rem; font-weight: 700; padding: 1px 7px; border-radius: 99px; background: var(--cs, #e3eef6); color: var(--c, var(--ink)); margin-left: 6px; }

        .rows { border: 1px solid var(--line); border-radius: 12px; }
        .row { display: grid; grid-template-columns: minmax(180px, 250px) 1fr; gap: 10px; align-items: center; padding: 8px 12px; border-top: 1px solid var(--line); }
        .row:first-child { border-top: 0; }
        .row .lbl { font-weight: 600; font-size: .86rem; }
        .row .val { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .row .val input[type=number] { width: 120px; }
        .row .val .u { font-size: .8rem; color: var(--muted); }
        .row .val .auto { min-width: 70px; }
        .row .hint { font-size: .76rem; color: var(--muted); flex-basis: 100%; }
        .radios { display: inline-flex; gap: 12px; font-size: .84rem; margin-left: 4px; }
        .radios label { display: inline-flex; gap: 4px; align-items: center; font-weight: 600; cursor: pointer; }
        .radios input { width: auto; }

        .ask { background: var(--cs); border-radius: 12px; padding: 12px 14px; margin-bottom: 12px; display: flex; gap: 14px; flex-wrap: wrap; align-items: center; }
        .ask.need { outline: 2px solid var(--bad); }
        .ask b { font-size: .9rem; }
        .ask .full { flex-basis: 100%; }
        .pk { margin-bottom: 14px; }
        .pk h4 { font-size: .86rem; margin-bottom: 6px; }
        .pk .tbl td input { min-width: 90px; }
        .none-box { padding: 12px 14px; color: var(--muted); font-style: italic; background: var(--soft); border-radius: 10px; }
        .btn-row { margin-top: 8px; }

        .yieldbox { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 10px; }
        .yield { border: 1px solid var(--line); border-radius: 12px; padding: 10px 12px; }
        .yield span { font-size: .8rem; color: var(--muted); font-weight: 600; display: block; }
        .yield b { font-family: var(--font-display); font-size: 1.5rem; }
        .yield small { display: block; font-size: .74rem; color: var(--muted); }
        .yield input { margin-top: 4px; }

        .sec-foot { margin-top: 18px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; justify-content: flex-end; }

        .sign3 { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; }
        .sign { border: 1px dashed #b9c6c3; border-radius: 14px; padding: 14px; text-align: center; min-height: 190px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; }
        .sign.on { border: 1px solid var(--line); background: #fff; }
        .sign img { width: 112px; height: 112px; image-rendering: pixelated; }
        .sign b { font-family: var(--font-display); }
        .sign small { color: var(--muted); font-size: .76rem; }

        dialog { border: 0; border-radius: 16px; padding: 0; width: min(460px, 94vw); box-shadow: 0 24px 60px rgba(18,48,43,.28); }
        dialog.wide { width: min(780px, 96vw); }
        dialog::backdrop { background: rgba(18,48,43,.5); }
        .dlg { padding: 22px; }
        .dlg h3 { font-family: var(--font-display); font-size: 1.3rem; margin-bottom: 4px; }
        .dlg p { color: var(--muted); font-size: .86rem; margin-bottom: 14px; }
        .dlg .fld { margin-bottom: 10px; }
        .dlg .err { color: var(--bad); font-size: .84rem; font-weight: 600; margin: 6px 0; min-height: 1.2em; }
        .dlg .acts { display: flex; justify-content: flex-end; gap: 8px; margin-top: 8px; }
        .evlist { max-height: 260px; overflow: auto; border: 1px solid var(--line); border-radius: 10px; }
        .evlist div { padding: 8px 12px; border-top: 1px solid var(--line); font-size: .84rem; }
        .evlist div:first-child { border-top: 0; }
        .evlist .dead { color: var(--muted); text-decoration: line-through; }
        .evlist small { color: var(--muted); display: block; }
        .formlist button { width: 100%; text-align: left; font: inherit; background: #fff; border: 0; border-top: 1px solid var(--line); padding: 9px 12px; cursor: pointer; display: flex; justify-content: space-between; gap: 10px; }
        .formlist button:first-child { border-top: 0; }
        .formlist button:hover { background: var(--soft); }

        .toast { position: fixed; left: 50%; bottom: 24px; transform: translateX(-50%); background: var(--ink); color: #fff; padding: 10px 18px; border-radius: 12px; font-size: .88rem; z-index: 200; box-shadow: 0 10px 30px rgba(0,0,0,.25); }
        .toast.bad { background: var(--bad); }

        @media (max-width: 680px) {
            .steps { grid-template-columns: 1fr; }
            .row { grid-template-columns: 1fr; gap: 4px; }
        }
        @media (prefers-reduced-motion: reduce) { body.is-busy .progress-line i { animation: none; } }
    </style>
</head>
<body>

<header class="topbar">
    <div class="topbar-inner">
        <div class="brand">
            <img src="{{ asset('images/logo.png') }}" alt="Logo">
            <div>
                <div class="brand-name">Production Clearance Record</div>
                <div class="brand-sub">Production Insight, Plant Jombang</div>
            </div>
        </div>
        <a href="{{ route('insight.index') }}" class="link-btn">Kembali ke Production Insight</a>
    </div>
    <div class="progress-line" aria-hidden="true"><i></i></div>
</header>

<main class="wrap">
    <section class="head">
        <div>
            <h1>Satu form per hari produksi</h1>
            <p>Angka dari sistem terisi otomatis. QC dan foreman melengkapi sisanya, lalu closing dengan QR.</p>
            <div class="docmeta" id="docMeta"></div>
        </div>
        <div class="datebox">
            <label for="fTanggal">Tanggal produksi</label>
            <input type="date" id="fTanggal">
        </div>
    </section>

    <div class="alert error" id="errBox" hidden role="alert"><span id="errText"></span><button type="button" id="btnMuatUlang">Muat ulang</button></div>
    <div class="alert warn" id="catatanBox" hidden></div>

    <div class="steps" id="steps"></div>

    <div class="toolbar">
        <button type="button" class="btn" id="btnSimpan">Simpan isian</button>
        <button type="button" class="btn ghost" id="btnPdf">Unduh PDF</button>
        <button type="button" class="btn ghost" id="btnRiwayat">Riwayat</button>
        <span class="grow"></span>
        <span class="flag saved" id="flagState">Tersimpan</span>
    </div>

    <div id="formRoot"><div class="alert warn">Memuat form...</div></div>
</main>

<!-- Dialog closing / buka kembali -->
<dialog id="dlgCred">
    <form class="dlg" id="credForm" autocomplete="off">
        <h3 id="credTitle">Closing</h3>
        <p id="credDesc"></p>
        <div class="fld" id="credAlasanWrap" hidden>
            <label for="credAlasan">Alasan membuka kembali</label>
            <textarea id="credAlasan" maxlength="500" placeholder="Contoh: salah input berat bersih"></textarea>
        </div>
        <div class="fld"><label for="credId">ID pegawai</label><input type="text" id="credId" required></div>
        <div class="fld"><label for="credPw">Password</label><input type="password" id="credPw" required></div>
        <div class="err" id="credErr" role="alert"></div>
        <div class="acts">
            <button type="button" class="btn ghost" id="credBatal">Batal</button>
            <button type="submit" class="btn" id="credOk">Konfirmasi</button>
        </div>
    </form>
</dialog>

<!-- Dialog riwayat -->
<dialog id="dlgRiwayat" class="wide">
    <div class="dlg">
        <h3>Riwayat</h3>
        <p>Closing dan pembukaan kembali pada form tanggal ini, lalu daftar form bulan berjalan.</p>
        <h3 class="sub" style="font-size:1rem;">Form tanggal ini</h3>
        <div class="evlist" id="evList"></div>
        <h3 class="sub" style="font-size:1rem;margin-top:18px;">Form per bulan</h3>
        <div class="fld" style="max-width:200px;"><input type="month" id="fBulanRiwayat"></div>
        <div class="evlist formlist" id="formList"></div>
        <div class="acts"><button type="button" class="btn ghost" id="riwayatTutup">Tutup</button></div>
    </div>
</dialog>

<script>
    const URL_DATA = @json(route('insight.clearance.data'));
    const URL_RIWAYAT = @json(route('insight.clearance.riwayat'));
    const URL_SIMPAN = @json(route('insight.clearance.simpan'));
    const URL_CLOSING = @json(route('insight.clearance.closing'));
    const URL_BUKA = @json(route('insight.clearance.buka-kembali'));
    const URL_LOGO = @json(asset('images/logo.png'));
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;

    const FORM_DIRTY = ['Form Sampling Uniformity', 'Tally Sheet By Product Fresh', 'Form Checklist Kebersihan Area Dirty', 'Form Sanitasi Loker & Toilet', 'Form Checklist Kebersihan Boots'];
    const NOTE_DIRTY = { 4: '(setiap 2 minggu sekali)' };
    const FORM_CLEAN = ['Form Hasil Produksi Karkas', 'Form Checklist Kebersihan Area Clean', 'Form Sanitasi Loker & Toilet', 'Form Checklist Kebersihan Boots', 'Form Checklist Peralatan Sanitasi'];
    const NOTE_CLEAN = { 3: '(setiap 2 minggu sekali)', 4: 'Bulanan' };
    const DEFECTS = [['defect_1', '1. Patah Sayap After Plucker'], ['defect_2', '2. Defect After Mesin Leg Cutter'], ['defect_3', '3. Patah Paha Kiri'], ['defect_4', '4. Pecah Empedu']];
    const YIELDS = [['usus', 'Usus'], ['hati_jantung_ampela', 'Hati, Jantung, Ampela'], ['kepala_leher', 'Kepala, Leher'], ['ceker', 'Ceker']];
    const PACK = [['plastik', 'Plastik', 12], ['karung', 'Karung', 2], ['isolasi', 'Isolasi', 1], ['tinta', 'Tinta, Make up, Solvent', 2]];

    let S = { data: null, form: null, auto: null, bisa: {}, closing: {}, dirty: false };
    let credCtx = null;

    const $ = id => document.getElementById(id);
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = (n, d = 1) => (n === null || n === undefined || n === '' || isNaN(n)) ? '' : Number(n).toLocaleString('id-ID', { maximumFractionDigits: d });
    const blank = v => v === null || v === undefined || v === '';
    const first = (a, b) => (!blank(a) ? a : (!blank(b) ? b : null));

    function localDate(d = new Date()) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
    function longDate(s) { return new Date(s + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }); }

    // ---------- API ----------
    async function api(url, method = 'GET', body = null) {
        const res = await fetch(url, {
            method,
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: body ? JSON.stringify(body) : undefined,
        });
        let json = null;
        try { json = await res.json(); } catch (e) { /* bukan JSON */ }
        if (!res.ok) {
            let msg = (json && json.message) || 'Server menjawab kode ' + res.status + '.';
            if (res.status === 419) msg = 'Sesi halaman habis. Muat ulang halaman, lalu coba lagi. Isian yang belum disimpan akan hilang.';
            if (json && json.errors) msg = Object.values(json.errors)[0][0];
            const err = new Error(msg); err.status = res.status; throw err;
        }
        return json;
    }

    function toast(msg, bad = false) {
        const t = document.createElement('div');
        t.className = 'toast' + (bad ? ' bad' : '');
        t.textContent = msg;
        document.body.appendChild(t);
        setTimeout(() => t.remove(), 3600);
    }

    function setBusy(b) { document.body.classList.toggle('is-busy', b); }
    function showErr(msg) { $('errText').textContent = msg; $('errBox').hidden = false; }

    // ---------- load ----------
    async function load() {
        setBusy(true); $('errBox').hidden = true;
        try {
            const d = await api(URL_DATA + '?tanggal=' + encodeURIComponent($('fTanggal').value));
            S.data = d;
            S.form = JSON.parse(JSON.stringify(d.form));
            S.auto = d.auto; S.bisa = d.bisa; S.closing = d.closing;
            setDirty(false);
            renderAll();
        } catch (e) {
            showErr('Form belum bisa dimuat. ' + e.message);
        } finally { setBusy(false); }
    }

    function setDirty(v) {
        S.dirty = v;
        const f = $('flagState');
        if (S.form && S.form.terkunci) { f.className = 'flag locked'; f.textContent = 'Terkunci'; return; }
        f.className = 'flag ' + (v ? 'unsaved' : 'saved');
        f.textContent = v ? 'Ada perubahan, belum disimpan' : 'Tersimpan';
    }

    // ---------- render ----------
    function renderAll() {
        const dk = S.data.dokumen;
        $('docMeta').textContent = dk.nomor + ', revisi ' + dk.revisi + ' (' + dk.tanggalRevisi + '), efektif ' + dk.tanggalEfektif;

        const cb = $('catatanBox');
        if (S.data.catatan.length) {
            cb.innerHTML = '<b>Perlu diperhatikan</b><ul>' + S.data.catatan.map(c => '<li>' + esc(c) + '</li>').join('') + '</ul>';
            cb.hidden = false;
        } else cb.hidden = true;

        const step = (k, label) => {
            const c = S.closing[k];
            return `<div class="step ${c ? 'on' : ''} ${k}"><b>${label}</b><span>${c ? 'Ditutup oleh ' + esc(c.nama) + ', ' + esc(c.waktu) : 'Belum closing'}</span></div>`;
        };
        $('steps').innerHTML = step('dirty', 'Foreman Dirty') + step('clean', 'Foreman Clean') + step('spv', 'Production SPV');

        $('btnSimpan').disabled = !(S.bisa.simpanDirty || S.bisa.simpanClean);
        $('formRoot').innerHTML = dirtySection() + cleanSection() + sealSection();
    }

    const off = k => (S.bisa[k] ? '' : 'disabled');

    // satu angka: otomatis kalau ada, kalau tidak input manual
    function numCell(path, autoVal, o, step = 'any') {
        if (!blank(autoVal)) return `<span class="auto num">${fmt(autoVal)}</span>`;
        const v = getPath(S.form, path);
        return `<input type="number" step="${step}" min="0" data-bind="${path}" data-num value="${blank(v) ? '' : v}" ${o}>`;
    }

    function pairRow(label, base, a, o, units = ['Ekor', 'Kg'], hint = '') {
        const autoOn = a && (!blank(a.ekor) || !blank(a.kg));
        return `<div class="row"><div class="lbl">${label}${autoOn ? '<span class="tag">otomatis</span>' : ''}</div>
            <div class="val">${numCell(base + '.ekor', a ? a.ekor : null, o, '1')}<span class="u">${units[0]}</span>
            ${numCell(base + '.kg', a ? a.kg : null, o)}<span class="u">${units[1]}</span>
            ${hint ? `<span class="hint">${hint}</span>` : ''}</div></div>`;
    }

    function manualPair(label, base, o) {
        const e = getPath(S.form, base + '.ekor'), k = getPath(S.form, base + '.kg');
        return `<div class="row"><div class="lbl">${label}</div><div class="val">
            <input type="number" min="0" step="1" data-bind="${base}.ekor" data-num value="${blank(e) ? '' : e}" ${o}><span class="u">Ekor</span>
            <input type="number" min="0" step="any" data-bind="${base}.kg" data-num value="${blank(k) ? '' : k}" ${o}><span class="u">Kg</span></div></div>`;
    }

    function checklist(kind, forms, notes, autoList, o) {
        const rows = S.form[kind];
        return `<div class="tbl"><table><thead><tr><th>No</th><th>Form</th><th>Diserahkan oleh</th><th>Keterangan</th></tr></thead><tbody>` +
            forms.map((nama, i) => {
                const au = autoList[i];
                const ket = au && au.otomatis
                    ? `<span class="auto">${esc(au.keterangan)}</span><span class="tag">otomatis</span>`
                    : `<input type="text" data-bind="${kind}.${i}.keterangan" value="${esc(rows[i].keterangan)}" ${o}>`;
                const ph = au && au.diserahkanOleh ? au.diserahkanOleh : '';
                return `<tr><td>${i + 1}</td><td>${esc(nama)}${notes[i] ? `<span class="sm">${notes[i]}</span>` : ''}</td>
                    <td><input type="text" data-bind="${kind}.${i}.diserahkan_oleh" value="${esc(rows[i].diserahkan_oleh)}" placeholder="${esc(ph)}" ${o}></td><td>${ket}</td></tr>`;
            }).join('') + `</tbody></table></div>`;
    }

    function closedNote(k) {
        const c = S.closing[k];
        if (!c) return '';
        return `<div class="closed-note">Ditutup oleh <b>${esc(c.nama)}</b>, ${esc(c.waktu)}. Angka otomatis dibekukan.</div>`;
    }

    function yieldBox(auto) {
        const o = off('simpanDirty');
        return `<div class="yieldbox">` + YIELDS.map(([k, label]) => {
            const y = auto.yield[k];
            if (y && y.ada) {
                const rin = [];
                if (y.fresh !== null) rin.push('Fresh ' + fmt(y.fresh) + ' kg');
                if (y.serahTerima !== null) rin.push('Serah Terima ' + fmt(y.serahTerima) + ' kg');
                return `<div class="yield"><span>${label}<span class="tag">otomatis</span></span>
                    <b class="num">${y.persen === null ? '-' : fmt(y.persen, 2) + '%'}</b>
                    <small>${fmt(y.kg)} kg (${rin.join(' + ')})</small></div>`;
            }
            const v = S.form.isianDirty.yield[k];
            return `<div class="yield"><span>${label}</span><input type="number" min="0" step="any" data-bind="isianDirty.yield.${k}" data-num value="${blank(v) ? '' : v}" placeholder="% manual" ${o}><small>Belum ada data otomatis</small></div>`;
        }).join('') + `</div>`;
    }

    function dirtySection() {
        const A = S.auto.dirty, F = S.form, o = off('simpanDirty'), i = F.isianDirty;
        const rit = !blank(A.rit) && A.rit > 0 ? `<span class="auto num">${A.rit}</span>` :
            `<input type="number" min="0" step="1" data-bind="isianDirty.rit" data-num value="${blank(i.rit) ? '' : i.rit}" ${o}>`;
        return `<section class="sec dirty">
            <div class="sec-head"><div><h2>Dirty</h2><span class="halaman">Halaman 2 dari 4</span></div>${closedNote('dirty')}</div>
            <div class="shiftrow"><div><label for="shiftDirty">Shift</label><input type="text" id="shiftDirty" data-bind="shiftDirty" value="${esc(F.shiftDirty)}" maxlength="30" ${o}></div></div>

            <h3 class="sub">Production checklist harian</h3>
            ${checklist('checklistDirty', FORM_DIRTY, NOTE_DIRTY, A.checklist, o)}

            <h3 class="sub">Production detail</h3>
            <div class="rows">
                <div class="row"><div class="lbl">Rit${A.rit > 0 ? '<span class="tag">otomatis</span>' : ''}</div><div class="val">${rit}<span class="u">Truck</span></div></div>
                ${pairRow('Berat Bersih', 'isianDirty.berat_bersih', A.beratBersih, o)}
                ${pairRow('Ayam Mati', 'isianDirty.ayam_mati', A.ayamMati, o, ['Ekor', 'Kg'], 'Kg dihitung ekor mati x ABW rit.')}
                ${manualPair('Ayam Gagal Stunning', 'isianDirty.gagal_stunning', o)}
                ${manualPair('Ayam Over Scalder', 'isianDirty.over_scalder', o)}
                ${manualPair('Ayam Merah / Gagal Sembelih', 'isianDirty.merah_gagal_sembelih', o)}
                ${DEFECTS.map(([k, l]) => manualPair('Defect: ' + l, 'isianDirty.' + k, o)).join('')}
                <div class="row"><div class="lbl">Downtime</div><div class="val"><input type="number" min="0" step="1" data-bind="isianDirty.downtime_menit" data-num value="${blank(i.downtime_menit) ? '' : i.downtime_menit}" ${o}><span class="u">Menit</span></div></div>
                <div class="row"><div class="lbl">Root cause downtime</div><div class="val" style="display:block;"><textarea data-bind="isianDirty.root_cause" maxlength="2000" ${o}>${esc(i.root_cause)}</textarea></div></div>
            </div>

            <h3 class="sub">Yield (kg item dibagi kg berat bersih)</h3>
            ${yieldBox(A)}

            <h3 class="sub">Outstanding</h3>
            <textarea data-bind="outstandingDirty" maxlength="5000" ${o}>${esc(F.outstandingDirty)}</textarea>

            <div class="sec-foot"><button type="button" class="btn dirty" data-act="closing" data-tahap="dirty" ${off('closingDirty')}>Closing Dirty</button></div>
        </section>`;
    }

    function jenisRadios(path, val, o) {
        const r = (v, t) => `<label><input type="radio" name="${path}" data-bind="${path}" data-val="${v}" ${val === v ? 'checked' : ''} ${o}>${t}</label>`;
        return `<span class="radios">${r('fresh', 'Fresh')}${r('thawing', 'Thawing')}${r('null', 'Belum dipilih')}</span>`;
    }

    // Saat "Tidak ada", semua tabel kosong. Pengecualian: form lama yang sudah
    // closing dan masih punya baris Isolasi/Tinta tetap ditampilkan apa adanya.
    function tampilTidakAda(key) {
        return S.form.memakaiPlastikKarung === false
            && !(S.closing.clean && (S.form.packaging[key] || []).length);
    }

    function packagingBlock() {
        const o = off('simpanClean'), F = S.form, m = F.memakaiPlastikKarung;
        let html = `<div class="ask ${m === null && !S.closing.clean ? 'need' : ''}" id="askPack"><b>Apakah ada pengambilan stok dari warehouse?</b>
            <span class="radios">
                <label><input type="radio" name="mpk" data-bind="memakaiPlastikKarung" data-val="true" ${m === true ? 'checked' : ''} ${o}>Ada</label>
                <label><input type="radio" name="mpk" data-bind="memakaiPlastikKarung" data-val="false" ${m === false ? 'checked' : ''} ${o}>Tidak ada</label>
            </span></div>`;

        PACK.forEach(([k, label]) => {
            html += `<div class="pk"><h4>${label}</h4>`;
            if (tampilTidakAda(k)) {
                html += `<div class="none-box">Tidak ada</div></div>`;
                return;
            }
            if (m === null && !S.closing.clean) {
                html += `<div class="none-box">Jawab pertanyaan di atas dulu.</div></div>`;
                return;
            }
            const rows = F.packaging[k] || [];
            html += `<div class="tbl"><table><thead><tr><th>Nama item</th><th>Qty</th><th>Kode karung</th><th>Keterangan</th><th></th></tr></thead><tbody>` +
                (rows.length ? rows.map((r, i) => `<tr>
                    <td><input type="text" data-bind="packaging.${k}.${i}.nama" value="${esc(r.nama)}" ${o}></td>
                    <td><input type="text" data-bind="packaging.${k}.${i}.qty" value="${esc(r.qty)}" ${o}></td>
                    <td><input type="text" data-bind="packaging.${k}.${i}.kode_karung" value="${esc(r.kode_karung)}" ${o}></td>
                    <td><input type="text" data-bind="packaging.${k}.${i}.keterangan" value="${esc(r.keterangan)}" ${o}></td>
                    <td><button type="button" class="btn ghost small" data-act="delrow" data-group="${k}" data-i="${i}" ${o}>Hapus</button></td></tr>`).join('')
                    : `<tr><td colspan="5" style="color:var(--muted)">Belum ada baris.</td></tr>`) +
                `</tbody></table></div><div class="btn-row"><button type="button" class="btn ghost small" data-act="addrow" data-group="${k}" ${o}>Tambah baris</button></div></div>`;
        });
        return html;
    }

    function sisaBlock() {
        const o = off('simpanClean'), i = S.form.isianClean, s = i.sisa_plastik;
        const r = (v, t) => `<label><input type="radio" name="sisa" data-bind="isianClean.sisa_plastik" data-val="${v}" ${s === v ? 'checked' : ''} ${o}>${t}</label>`;
        return `<div class="ask ${s === null && !S.closing.clean ? 'need' : ''}" id="askSisa">
            <b>Apakah terdapat sisa plastik kemasan yang tertinggal di area proses?</b>
            <span class="radios">${r(true, 'Ada')}${r(false, 'Tidak ada')}</span>
            ${s === true ? `<div class="full"><textarea id="sisaKet" data-bind="isianClean.sisa_plastik_keterangan" maxlength="500" placeholder="Keterangan (wajib diisi)" ${o}>${esc(i.sisa_plastik_keterangan)}</textarea></div>` : ''}
        </div>`;
    }

    function yieldFgBox(auto) {
        const y = auto.yieldFgBp, o = off('simpanClean'), v = S.form.isianClean.yield_fg_bp;
        if (y.ada) {
            return `<div class="yield"><span>FG + BP Others<span class="tag">otomatis</span></span>
                <b class="num">${y.persen === null ? '-' : fmt(y.persen, 2) + '%'}</b>
                <small>${fmt(y.kgFgBp)} kg FG/BP dari ${fmt(y.kgNetto)} kg berat bersih (${y.jumlahPo} PO, Dashboard Produksi Bulanan)</small></div>`;
        }
        return `<div class="yield"><span>FG + BP Others</span><input type="number" min="0" step="any" data-bind="isianClean.yield_fg_bp" data-num value="${blank(v) ? '' : v}" placeholder="% manual" ${o}><small>Hasil produksi tanggal ini belum diinput di Dashboard Produksi Bulanan</small></div>`;
    }

    function cleanSection() {
        const A = S.auto.clean, F = S.form, o = off('simpanClean'), i = F.isianClean;
        return `<section class="sec clean">
            <div class="sec-head"><div><h2>Clean</h2><span class="halaman">Halaman 3 dari 4</span></div>${closedNote('clean')}</div>
            <div class="shiftrow">
                <div><label for="shiftClean">Shift</label><input type="text" id="shiftClean" data-bind="shiftClean" value="${esc(F.shiftClean)}" maxlength="30" ${o}></div>
                <div><label for="kodeProduksi">Kode produksi</label><input type="text" id="kodeProduksi" data-bind="kodeProduksi" value="${esc(F.kodeProduksi)}" maxlength="150" ${o}></div>
            </div>

            <h3 class="sub">Production checklist harian</h3>
            ${checklist('checklistClean', FORM_CLEAN, NOTE_CLEAN, A.checklist, o)}

            <h3 class="sub">Production detail</h3>
            <div class="rows">
                <div class="row"><div class="lbl">Packing</div><div class="val"><input type="number" min="0" step="1" data-bind="isianClean.packing_rit" data-num value="${blank(i.packing_rit) ? '' : i.packing_rit}" ${o}><span class="u">Rit</span></div></div>
                ${pairRow('Total KW 1', 'isianClean.kw1', A.kw1, o)}
                ${pairRow('Total KW 2', 'isianClean.kw2', A.kw2, o)}
                ${pairRow('Griller Mix / Ayam ATU', 'isianClean.griller_mix', A.grillerMix, o)}
                ${pairRow('Bahan Parting', 'isianClean.bahan_parting', A.bahanParting, o)}
                <div class="row"><div class="lbl">Jenis bahan parting</div><div class="val">${jenisRadios('isianClean.bahan_parting_jenis', i.bahan_parting_jenis === null ? 'null' : i.bahan_parting_jenis, o)}</div></div>
                ${pairRow('Bahan Boneless', 'isianClean.bahan_boneless', A.bahanBoneless, o)}
                <div class="row"><div class="lbl">Jenis bahan boneless</div><div class="val">${jenisRadios('isianClean.bahan_boneless_jenis', i.bahan_boneless_jenis === null ? 'null' : i.bahan_boneless_jenis, o)}</div></div>
                ${pairRow('Griller Fresh', 'isianClean.griller_fresh', A.grillerFresh, o, ['Ekor', 'Kg'], 'Produksi Fresh hanya mencatat kg. Ekor diketik manual.')}
                ${manualPair('Hasil Marinasi (pack / kg)', 'isianClean.hasil_marinasi', o)}
                <div class="row"><div class="lbl">Downtime</div><div class="val"><input type="number" min="0" step="1" data-bind="isianClean.downtime_menit" data-num value="${blank(i.downtime_menit) ? '' : i.downtime_menit}" ${o}><span class="u">Menit</span></div></div>
                <div class="row"><div class="lbl">Root cause downtime</div><div class="val" style="display:block;"><textarea data-bind="isianClean.root_cause" maxlength="2000" ${o}>${esc(i.root_cause)}</textarea></div></div>
            </div>

            <h3 class="sub">Packaging &amp; Labelling</h3>
            <div id="packBox">${packagingBlock()}</div>

            <h3 class="sub">Yield</h3>
            <div class="yieldbox">${yieldFgBox(A)}</div>

            <h3 class="sub">Outstanding</h3>
            <textarea data-bind="outstandingClean" maxlength="5000" ${o}>${esc(F.outstandingClean)}</textarea>

            <h3 class="sub">Pemeriksaan akhir</h3>
            <div id="sisaBox">${sisaBlock()}</div>

            <div class="sec-foot"><button type="button" class="btn clean" data-act="closing" data-tahap="clean" ${off('closingClean')}>Closing Clean</button></div>
        </section>`;
    }

    function sealSection() {
        const slot = (k, label) => {
            const c = S.closing[k];
            if (!c) return `<div class="sign"><b>${label}</b><small>Belum closing</small></div>`;
            return `<div class="sign on"><img src="${qrUrl(c.qr)}" alt="QR ${label}"><b>${esc(c.nama)}</b><small>${label}</small><small>${esc(c.waktu)}</small></div>`;
        };
        return `<section class="sec seal">
            <div class="sec-head"><div><h2>Persetujuan</h2><span class="halaman">Halaman 4 dari 4</span></div></div>
            <div class="sign3">${slot('dirty', 'Foreman Dirty')}${slot('clean', 'Foreman Clean')}${slot('spv', 'Production SPV')}</div>
            <div class="sec-foot">
                <button type="button" class="btn ghost" data-act="buka" ${S.bisa.bukaKembali ? '' : 'disabled'}>Buka kembali</button>
                <button type="button" class="btn seal" data-act="closing" data-tahap="spv" ${S.bisa.closingSpv ? '' : 'disabled'}>Closing SPV</button>
            </div>
            ${S.form.terkunci ? '<p style="margin-top:10px;color:var(--muted);font-size:.84rem;">Form terkunci. Hanya supervisor yang bisa membukanya kembali, dengan alasan yang tercatat di riwayat.</p>' : ''}
        </section>`;
    }

    // ---------- QR ----------
    const qrCache = {};
    function qrUrl(text) {
        if (!text) return '';
        if (qrCache[text]) return qrCache[text];
        let qr = null;
        for (let t = 1; t <= 40; t++) {
            try { qr = qrcode(t, 'M'); qr.addData(String(text)); qr.make(); break; } catch (e) { qr = null; }
        }
        if (!qr) return '';
        const n = qr.getModuleCount(), cell = 5, margin = 2, size = (n + margin * 2) * cell;
        const cv = document.createElement('canvas');
        cv.width = cv.height = size;
        const ctx = cv.getContext('2d');
        ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, size, size);
        ctx.fillStyle = '#000';
        for (let r = 0; r < n; r++) for (let c = 0; c < n; c++) if (qr.isDark(r, c)) ctx.fillRect((c + margin) * cell, (r + margin) * cell, cell, cell);
        return (qrCache[text] = cv.toDataURL('image/png'));
    }

    // ---------- binding ----------
    function getPath(obj, path) {
        return path.split('.').reduce((o, k) => (o === null || o === undefined ? undefined : o[k]), obj);
    }
    function setPath(obj, path, val) {
        const keys = path.split('.');
        let o = obj;
        for (let i = 0; i < keys.length - 1; i++) {
            if (o[keys[i]] === undefined || o[keys[i]] === null) o[keys[i]] = /^\d+$/.test(keys[i + 1]) ? [] : {};
            o = o[keys[i]];
        }
        o[keys[keys.length - 1]] = val;
    }

    $('formRoot').addEventListener('input', e => {
        const el = e.target;
        if (!el.dataset || !el.dataset.bind || el.type === 'radio') return;
        let v = el.value;
        if (el.hasAttribute('data-num')) v = (v === '' ? null : Number(v));
        setPath(S.form, el.dataset.bind, v);
        setDirty(true);
    });

    $('formRoot').addEventListener('change', e => {
        const el = e.target;
        if (el.type !== 'radio' || !el.dataset.bind) return;
        const raw = el.dataset.val;
        const v = raw === 'true' ? true : (raw === 'false' ? false : (raw === 'null' ? null : raw));
        setPath(S.form, el.dataset.bind, v);
        setDirty(true);
        if (el.dataset.bind === 'memakaiPlastikKarung') $('packBox').innerHTML = packagingBlock();
        if (el.dataset.bind === 'isianClean.sisa_plastik') $('sisaBox').innerHTML = sisaBlock();
    });

    $('formRoot').addEventListener('click', e => {
        const b = e.target.closest('[data-act]');
        if (!b || b.disabled) return;
        const act = b.dataset.act;
        if (act === 'addrow') {
            const g = b.dataset.group;
            (S.form.packaging[g] = S.form.packaging[g] || []).push({ nama: '', qty: '', kode_karung: '', keterangan: '' });
            setDirty(true); $('packBox').innerHTML = packagingBlock();
        } else if (act === 'delrow') {
            S.form.packaging[b.dataset.group].splice(Number(b.dataset.i), 1);
            setDirty(true); $('packBox').innerHTML = packagingBlock();
        } else if (act === 'closing') {
            mulaiClosing(b.dataset.tahap);
        } else if (act === 'buka') {
            bukaDialogBuka();
        }
    });

    // ---------- simpan ----------
    function payloadSimpan() {
        const F = S.form, p = { tanggal: S.data.tanggal, versi: F.versi };
        if (S.bisa.simpanDirty) {
            p.shift_dirty = F.shiftDirty; p.isian_dirty = F.isianDirty;
            p.checklist_dirty = F.checklistDirty; p.outstanding_dirty = F.outstandingDirty;
        }
        if (S.bisa.simpanClean) {
            p.shift_clean = F.shiftClean; p.kode_produksi = F.kodeProduksi; p.isian_clean = F.isianClean;
            p.checklist_clean = F.checklistClean; p.memakai_plastik_karung = F.memakaiPlastikKarung;
            p.packaging = F.packaging; p.outstanding_clean = F.outstandingClean;
        }
        return p;
    }

    async function simpan(diam = false) {
        if (!(S.bisa.simpanDirty || S.bisa.simpanClean)) return true;
        setBusy(true);
        try {
            const r = await api(URL_SIMPAN, 'POST', payloadSimpan());
            S.form.versi = r.versi;
            setDirty(false);
            if (!diam) toast('Isian tersimpan.');
            return true;
        } catch (e) {
            showErr(e.message + (e.status === 409 ? ' Klik Muat ulang untuk memuat isian terbaru.' : ''));
            toast('Gagal menyimpan', true);
            return false;
        } finally { setBusy(false); }
    }

    // ---------- closing ----------
    async function mulaiClosing(tahap) {
        const F = S.form;
        if (tahap === 'dirty' && blank((F.shiftDirty || '').trim())) { toast('Isi Shift Dirty dulu.', true); $('shiftDirty').focus(); return; }
        if (tahap === 'clean') {
            if (blank((F.shiftClean || '').trim())) { toast('Isi Shift Clean dulu.', true); $('shiftClean').focus(); return; }
            if (blank((F.kodeProduksi || '').trim())) { toast('Kode produksi masih kosong.', true); $('kodeProduksi').focus(); return; }
            if (F.memakaiPlastikKarung === null) { toast('Jawab dulu: ada pengambilan stok dari warehouse?', true); $('askPack').scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
            const adaBaris = PACK.some(([k]) => (F.packaging[k] || []).some(r => Object.values(r).some(x => String(x ?? '').trim() !== '')));
            if (F.memakaiPlastikKarung === true && !adaBaris) {
                toast('Isi minimal satu baris di Packaging & Labelling.', true); $('packBox').scrollIntoView({ behavior: 'smooth' }); return;
            }
            const i = F.isianClean;
            if (i.sisa_plastik === null) { toast('Jawab dulu: ada sisa plastik kemasan di area proses?', true); $('askSisa').scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
            if (i.sisa_plastik === true && blank((i.sisa_plastik_keterangan || '').trim())) { toast('Isi keterangan sisa plastik.', true); $('sisaKet').focus(); return; }
        }
        if (tahap !== 'spv' && !(await simpan(true))) return;

        const label = { dirty: 'Foreman Dirty', clean: 'Foreman Clean', spv: 'Production SPV' }[tahap];
        credCtx = { mode: 'closing', tahap };
        $('credTitle').textContent = 'Closing ' + label;
        $('credDesc').textContent = tahap === 'spv'
            ? 'Closing SPV mengunci seluruh form. Masukkan ID dan password Production SPV.'
            : 'Setelah closing, bagian ini tidak bisa diubah dan angka otomatis dibekukan. Masukkan ID dan password ' + label + '.';
        bukaCred(false);
    }

    function bukaDialogBuka() {
        credCtx = { mode: 'buka' };
        $('credTitle').textContent = 'Buka kembali form';
        $('credDesc').textContent = 'Semua closing yang berlaku dibatalkan dan tercatat di riwayat. Hanya supervisor yang bisa melakukannya.';
        bukaCred(true);
    }

    function bukaCred(denganAlasan) {
        $('credAlasanWrap').hidden = !denganAlasan;
        $('credAlasan').value = ''; $('credId').value = ''; $('credPw').value = ''; $('credErr').textContent = '';
        $('dlgCred').showModal();
        $('credId').focus();
    }
    $('credBatal').addEventListener('click', () => $('dlgCred').close());

    $('credForm').addEventListener('submit', async e => {
        e.preventDefault();
        if (!credCtx) return;
        const ok = $('credOk'); ok.disabled = true; $('credErr').textContent = '';
        try {
            if (credCtx.mode === 'closing') {
                await api(URL_CLOSING, 'POST', { tanggal: S.data.tanggal, tahap: credCtx.tahap, versi: S.form.versi, employee_code: $('credId').value, password: $('credPw').value });
                toast('Closing berhasil.');
            } else {
                await api(URL_BUKA, 'POST', { tanggal: S.data.tanggal, employee_code: $('credId').value, password: $('credPw').value, alasan: $('credAlasan').value });
                toast('Form dibuka kembali.');
            }
            $('dlgCred').close();
            await load();
        } catch (err) {
            $('credErr').textContent = err.message;
            $('credPw').value = '';
        } finally { ok.disabled = false; }
    });

    // ---------- riwayat ----------
    async function bukaRiwayat() {
        const ev = S.data.riwayat || [];
        $('evList').innerHTML = ev.length ? ev.map(x => `<div class="${x.dibatalkan ? 'dead' : ''}">
            <b>${x.aksi === 'closing' ? 'Closing ' + esc(x.label) : 'Dibuka kembali'}</b>, ${esc(x.nama)}, ${esc(x.waktu)}
            ${x.alasan ? `<small>Alasan: ${esc(x.alasan)}</small>` : ''}${x.dibatalkan ? `<small>Dibatalkan ${esc(x.dibatalkan)}</small>` : ''}</div>`).join('')
            : '<div style="color:var(--muted)">Belum ada closing pada tanggal ini.</div>';
        $('fBulanRiwayat').value = S.data.tanggal.slice(0, 7);
        $('dlgRiwayat').showModal();
        muatDaftarForm();
    }
    async function muatDaftarForm() {
        const box = $('formList');
        box.innerHTML = '<div style="color:var(--muted)">Memuat...</div>';
        try {
            const list = await api(URL_RIWAYAT + '?bulan=' + encodeURIComponent($('fBulanRiwayat').value));
            box.innerHTML = list.length ? list.map(f => `<button type="button" data-tgl="${f.tanggal}"><span>${longDate(f.tanggal)}</span>
                <span style="color:var(--muted)">${f.status === 'terkunci' ? 'Terkunci' : 'Draft'}${f.dirty ? ', Dirty' : ''}${f.clean ? ', Clean' : ''}</span></button>`).join('')
                : '<div style="color:var(--muted)">Belum ada form pada bulan ini.</div>';
        } catch (e) { box.innerHTML = '<div style="color:var(--bad)">' + esc(e.message) + '</div>'; }
    }
    $('fBulanRiwayat').addEventListener('change', muatDaftarForm);
    $('formList').addEventListener('click', e => {
        const b = e.target.closest('button[data-tgl]');
        if (!b) return;
        $('dlgRiwayat').close();
        gantiTanggal(b.dataset.tgl);
    });
    $('riwayatTutup').addEventListener('click', () => $('dlgRiwayat').close());
    $('btnRiwayat').addEventListener('click', bukaRiwayat);

    // ---------- PDF ----------
    function effPair(auto, manual) {
        return { ekor: first(auto ? auto.ekor : null, manual ? manual.ekor : null), kg: first(auto ? auto.kg : null, manual ? manual.kg : null) };
    }

    function buildPrint() {
        const F = S.form, D = S.auto.dirty, C = S.auto.clean, dk = S.data.dokumen;
        const iD = F.isianDirty, iC = F.isianClean;
        const v = x => (blank(x) ? '' : fmt(x, 2));
        const hdr = (h) => `<table class="hd"><tr>
            <td rowspan="4" class="lg"><img src="${URL_LOGO}" alt=""></td>
            <td rowspan="4" class="tt">PRODUCTION CLEARANCE RECORD</td>
            <td class="k">No. Dokumen</td><td>: ${esc(dk.nomor)}</td></tr>
            <tr><td class="k">Tanggal Efektif</td><td>: ${esc(dk.tanggalEfektif)}</td></tr>
            <tr><td class="k">Revisi/ Tgl</td><td>: ${esc(dk.revisi)}/ ${esc(dk.tanggalRevisi)}</td></tr>
            <tr><td class="k">Halaman</td><td>: ${h} dari 4</td></tr></table>`;

        const ck = (forms, notes, rows, autoList) => `<table class="ck"><tr><th style="width:5%">No.</th><th>Form</th><th style="width:18%">Diserahkan Oleh</th><th style="width:14%">Tanda Tangan</th><th style="width:24%">Keterangan</th></tr>` +
            forms.map((n, i) => {
                const au = autoList[i];
                const dari = rows[i].diserahkan_oleh || (au && au.diserahkanOleh) || '';
                const ket = (au && au.otomatis) ? au.keterangan : rows[i].keterangan;
                return `<tr><td class="c">${i + 1}</td><td>${esc(n)}${notes[i] ? ` <i class="sm">${notes[i]}</i>` : ''}</td><td>${esc(dari)}</td><td></td><td>${esc(ket)}</td></tr>`;
            }).join('') + `</table>`;

        const ln = (label, e, k, ue = 'Ekor/', uk = 'Kg', extra = '') => `<tr><td class="l">${label}</td><td class="s">:</td><td class="n">${v(e)} ${ue}</td><td class="n">${v(k)} ${uk}</td><td>${extra}</td></tr>`;

        const rit = (D.rit > 0 ? D.rit : iD.rit);
        const bb = effPair(D.beratBersih, iD.berat_bersih), am = effPair(D.ayamMati, iD.ayam_mati);
        const yd = YIELDS.map(([k, l]) => {
            const y = D.yield[k];
            const p = (y && y.persen !== null) ? y.persen : S.form.isianDirty.yield[k];
            return `<tr><td class="l">${l}</td><td class="s">:</td><td class="n">${blank(p) ? '' : fmt(p, 2)} %</td></tr>`;
        }).join('');

        const jenis = j => j === 'fresh' ? '(Fresh)' : (j === 'thawing' ? '(Thawing)' : '(Fresh/ Thawing)*');
        const k1 = effPair(C.kw1, iC.kw1), k2 = effPair(C.kw2, iC.kw2), gm = effPair(C.grillerMix, iC.griller_mix);
        const pt = effPair(C.bahanParting, iC.bahan_parting), bl = effPair(C.bahanBoneless, iC.bahan_boneless), gf = effPair(C.grillerFresh, iC.griller_fresh);
        const mr = iC.hasil_marinasi;
        const yfg = C.yieldFgBp.persen !== null ? C.yieldFgBp.persen : iC.yield_fg_bp;

        const packRows = (key, min) => {
            if (tampilTidakAda(key)) return `<tr><td colspan="4" class="c"><i>Tidak ada</i></td></tr>`;
            const rows = (F.packaging[key] || []).slice();
            while (rows.length < min) rows.push({ nama: '', qty: '', kode_karung: '', keterangan: '' });
            return rows.map(r => `<tr><td>${esc(r.nama)}</td><td>${esc(r.qty)}</td><td>${esc(r.kode_karung)}</td><td>${esc(r.keterangan)}</td></tr>`).join('');
        };
        const packHtml = PACK.map(([k, l, min]) => `<tr><td colspan="4" class="band">${l}</td></tr>${packRows(k, min)}`).join('');

        const sisa = iC.sisa_plastik === true ? 'Ada' : (iC.sisa_plastik === false ? 'Tidak ada' : '-');
        const sisaKet = iC.sisa_plastik === true ? `<br>Keterangan: ${esc(iC.sisa_plastik_keterangan)}` : '';

        const sig = (k, label) => {
            const c = S.closing[k];
            return `<td class="sg">${c ? `<img src="${qrUrl(c.qr)}" alt=""><div class="nm">${esc(c.nama)}</div>` : '<div class="gap"></div>'}<b>${label}</b></td>`;
        };

        return `<div class="pdf-root"><style>
            .pdf-root { font-family: Arial, Helvetica, sans-serif; font-size: 8.5pt; color: #000; width: 190mm; }
            .pdf-root th { white-space: normal; color: #000; }
            .pdf-root .pp { page-break-after: always; padding: 3mm 0 0 0; }
            .pdf-root .pp:last-child { page-break-after: auto; }
            .pdf-root table { border-collapse: collapse; width: 100%; }
            .pdf-root .hd td { border: 1px solid #000; padding: 2px 5px; font-size: 7pt; }
            .pdf-root .hd .lg { width: 17%; text-align: center; } .pdf-root .hd .lg img { height: 34px; }
            .pdf-root .hd .tt { text-align: center; font-weight: 700; font-size: 11pt; }
            .pdf-root .hd .k { width: 14%; }
            .pdf-root h6 { font-size: 7.5pt; margin: 10px 0 3px; }
            .pdf-root .who { font-weight: 700; font-size: 10pt; margin: 10px 0 2px; } .pdf-root .who span { margin-left: 40px; }
            .pdf-root .ck th, .pdf-root .ck td { border: 1px solid #000; padding: 3px 5px; font-size: 7.5pt; }
            .pdf-root .ck .c { text-align: center; } .pdf-root .sm { font-size: 6.5pt; }
            .pdf-root .box { border: 1px solid #000; padding: 6px 8px; }
            .pdf-root .box table td { padding: 2px 3px; font-size: 7.5pt; vertical-align: top; }
            .pdf-root .l { width: 25%; } .pdf-root .s { width: 2%; } .pdf-root .n { width: 17%; }
            .pdf-root .rc { border: 1px solid #000; min-height: 40px; padding: 4px 6px; margin: 4px 0 0 14px; font-size: 7.5pt; white-space: pre-wrap; }
            .pdf-root .pk td { border: 1px solid #000; padding: 2px 5px; font-size: 7.5pt; height: 13px; }
            .pdf-root .pk th { border: 1px solid #000; padding: 3px; font-size: 7.5pt; }
            .pdf-root .pk .band { background: #8db3e2; font-weight: 700; height: 13px; } .pdf-root .pk .c { text-align: center; }
            .pdf-root .out { border: 1px solid #000; min-height: 90px; padding: 5px 8px; white-space: pre-wrap; font-size: 8pt; }
            .pdf-root .sgn { width: 62%; margin: 20px 0 0 auto; }
            .pdf-root .sgn td { border: 1px solid #000; text-align: center; padding: 4px; vertical-align: top; font-size: 8pt; }
            .pdf-root .sg img { width: 78px; height: 78px; } .pdf-root .sg .gap { height: 78px; } .pdf-root .nm { font-size: 7pt; }
        </style>

        <div class="pp">${hdr(2)}
            <div class="who">Dirty <span>Shift : ${esc(F.shiftDirty)}</span></div>
            <h6>PRODUCTION CHECKLIST HARIAN</h6>
            ${ck(FORM_DIRTY, NOTE_DIRTY, F.checklistDirty, D.checklist)}
            <h6>PRODUCTION DETAIL</h6>
            <div class="box"><table>
                <tr><td class="l">Rit</td><td class="s">:</td><td class="n">${v(rit)} Truck</td><td></td><td></td></tr>
                ${ln('Berat Bersih', bb.ekor, bb.kg)}
                ${ln('Ayam Mati', am.ekor, am.kg)}
                ${ln('Ayam Gagal Stunning', iD.gagal_stunning.ekor, iD.gagal_stunning.kg)}
                ${ln('Ayam Over Scalder', iD.over_scalder.ekor, iD.over_scalder.kg)}
                ${ln('Ayam Merah/ Gagal Sembelih', iD.merah_gagal_sembelih.ekor, iD.merah_gagal_sembelih.kg)}
                <tr><td colspan="5"><b>Defect Proses</b></td></tr>
                ${DEFECTS.map(([k, l]) => ln(l, iD[k].ekor, iD[k].kg)).join('')}
                <tr><td class="l">Downtime</td><td class="s">:</td><td class="n">${v(iD.downtime_menit)} Menit</td><td></td><td></td></tr>
            </table>
            <div class="rc"><span style="font-size:6.5pt">Root Cause Downtime :</span> ${esc(iD.root_cause)}</div></div>
            <h6>Yield</h6>
            <div class="box"><div style="font-size:7.5pt;margin-bottom:3px"><u><b>= Kg Item x 100%</b></u><br><b>&nbsp;&nbsp;Kg Berat Bersih</b></div><table>${yd}</table></div>
            <h6>Outstanding</h6><div class="out">${esc(F.outstandingDirty)}</div>
        </div>

        <div class="pp">${hdr(3)}
            <div class="who">Clean <span>Shift : ${esc(F.shiftClean)}</span></div>
            <div class="who" style="margin-top:2px">Kode Produksi : <span style="margin-left:6px;font-weight:400">${esc(F.kodeProduksi)}</span></div>
            <h6>PRODUCTION CHECKLIST HARIAN</h6>
            ${ck(FORM_CLEAN, NOTE_CLEAN, F.checklistClean, C.checklist)}
            <h6>PRODUCTION DETAIL</h6>
            <div class="box"><table>
                <tr><td class="l">Packing</td><td class="s">:</td><td class="n">${v(iC.packing_rit)} Rit</td><td></td><td></td></tr>
                ${ln('Total KW 1', k1.ekor, k1.kg)}
                ${ln('Total KW 2', k2.ekor, k2.kg)}
                ${ln('Griller Mix/ Ayam ATU', gm.ekor, gm.kg)}
                ${ln('Bahan Parting', pt.ekor, pt.kg, 'Ekor/', 'Kg', `<i>${jenis(iC.bahan_parting_jenis)}</i>`)}
                ${ln('Bahan Boneless', bl.ekor, bl.kg, 'Ekor/', 'Kg', `<i>${jenis(iC.bahan_boneless_jenis)}</i>`)}
                ${ln('Griller Fresh', gf.ekor, gf.kg)}
                ${ln('Hasil Marinasi', mr.ekor, mr.kg, 'Pack/', 'Kg')}
                <tr><td class="l">Downtime</td><td class="s">:</td><td class="n">${v(iC.downtime_menit)} Menit</td><td></td><td></td></tr>
            </table>
            <div class="rc"><span style="font-size:6.5pt">Root Cause Downtime :</span> ${esc(iC.root_cause)}</div></div>
            <h6>Packaging &amp; Labelling</h6>
            <table class="pk"><tr><th style="width:34%">Nama Item</th><th style="width:10%">Qty</th><th style="width:28%">Kode karung</th><th>Keterangan</th></tr>${packHtml}</table>
            <h6>Yield</h6>
            <div class="box"><div style="font-size:7.5pt;margin-bottom:3px"><u><b>= Kg FG + BP Others x 100%</b></u><br><b>&nbsp;&nbsp;Kg Berat Bersih</b></div>
                <table><tr><td class="l">FG + BP Others</td><td class="s">:</td><td class="n">${blank(yfg) ? '' : fmt(yfg, 2)} %</td></tr></table></div>
        </div>

        <div class="pp">${hdr(4)}
            <h6>Outstanding</h6><div class="out" style="min-height:120px">${esc(F.outstandingClean)}</div>
            <h6>Pemeriksaan Akhir</h6>
            <div class="box" style="font-size:7.5pt">Apakah terdapat sisa plastik kemasan yang tertinggal di area proses? <b>${sisa}</b>${sisaKet}</div>
            <table class="sgn"><tr><td colspan="2"><b>Prepared By,</b></td><td><b>Approved By,</b></td></tr>
                <tr>${sig('dirty', 'Foreman Dirty')}${sig('clean', 'Foreman Clean')}${sig('spv', 'Production SPV')}</tr></table>
        </div></div>`;
    }

    async function unduhPdf() {
        if (!S.data) return;
        if (S.dirty) toast('PDF memakai isian yang sedang tampil di layar (belum disimpan).');
        const host = document.createElement('div');
        host.style.cssText = 'position:absolute;left:-9999px;top:0;background:#fff;';
        host.innerHTML = buildPrint();
        document.body.appendChild(host);
        setBusy(true);
        try {
            await html2pdf().set({
                margin: [8, 8, 8, 8],
                filename: 'Production_Clearance_' + S.data.tanggal + '.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                pagebreak: { mode: ['css'] },
            }).from(host.firstElementChild).save();
        } catch (e) {
            toast('PDF gagal dibuat: ' + e.message, true);
        } finally { host.remove(); setBusy(false); }
    }

    // ---------- tanggal & start ----------
    function gantiTanggal(t) {
        if (S.dirty && !confirm('Ada perubahan yang belum disimpan. Pindah tanggal dan buang perubahan itu?')) { $('fTanggal').value = S.data.tanggal; return; }
        $('fTanggal').value = t;
        history.replaceState(null, '', '?tanggal=' + t);
        load();
    }

    $('fTanggal').addEventListener('change', () => { if ($('fTanggal').value) gantiTanggal($('fTanggal').value); });
    $('btnSimpan').addEventListener('click', () => simpan(false));
    $('btnPdf').addEventListener('click', unduhPdf);
    $('btnMuatUlang').addEventListener('click', () => { S.dirty = false; load(); });
    window.addEventListener('beforeunload', e => { if (S.dirty) { e.preventDefault(); e.returnValue = ''; } });

    (function init() {
        const q = new URLSearchParams(location.search).get('tanggal');
        $('fTanggal').value = /^\d{4}-\d{2}-\d{2}$/.test(q || '') ? q : localDate();
        load();
    })();
</script>
</body>
</html>