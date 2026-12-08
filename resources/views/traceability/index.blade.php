<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Traceability Produk</title>
    <style>
        :root { --bg:#f6f7fb; --card:#fff; --garis:#e8eaf1; --teks:#111827; --redup:#6b7280; --utama:#4f46e5; --lembut:#eef2ff; }
        * { box-sizing: border-box; }
        body { margin:0; font-family:Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background:var(--bg); color:var(--teks); font-size:14px; line-height:1.5; -webkit-font-smoothing:antialiased; }
        .hero { background:radial-gradient(900px 300px at 85% -20%, #7c3aed 0%, transparent 65%), linear-gradient(135deg,#1e1b4b,#312e81 55%,#4338ca); color:#fff; padding:22px 16px 84px; }
        .wadah { max-width:1160px; margin:0 auto; }
        .hero .atas { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
        .hero h1 { margin:0; font-size:26px; letter-spacing:-.02em; }
        .hero p { margin:6px 0 0; color:#c7d2fe; }
        .kembali { color:#fff; text-decoration:none; background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.2); padding:8px 14px; border-radius:999px; font-size:13px; }
        .kembali:hover { background:rgba(255,255,255,.22); }
        main { max-width:1192px; margin:-60px auto 40px; padding:0 16px; }
        .card { background:var(--card); border:1px solid var(--garis); border-radius:18px; padding:20px; margin-bottom:18px; box-shadow:0 1px 2px rgba(17,24,39,.04), 0 12px 32px -18px rgba(17,24,39,.18); }
        .judul { display:flex; align-items:center; gap:12px; margin-bottom:16px; }
        .judul h2 { margin:0; font-size:16px; letter-spacing:-.01em; }
        .langkah { width:30px; height:30px; border-radius:10px; background:var(--lembut); color:var(--utama); display:grid; place-items:center; font-weight:700; flex:none; }
        .toolbar { display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
        .tabs { display:inline-flex; background:#f1f2f7; padding:4px; border-radius:12px; }
        button { font:inherit; font-weight:600; cursor:pointer; border:0; border-radius:10px; padding:9px 16px; background:transparent; color:var(--redup); transition:.15s; }
        .tabs .aktif { background:#fff; color:var(--utama); box-shadow:0 1px 3px rgba(17,24,39,.12); }
        .utama { background:var(--utama); color:#fff; }
        .utama:hover { background:#4338ca; }
        button:focus-visible, input:focus-visible, summary:focus-visible, a:focus-visible { outline:3px solid #a5b4fc; outline-offset:2px; }
        form { display:flex; flex-wrap:wrap; gap:10px; flex:1; }
        input { font:inherit; border:1px solid var(--garis); background:#fafbfd; border-radius:10px; padding:9px 13px; color:var(--teks); }
        #q { flex:1; min-width:200px; }
        .daftar { display:grid; grid-template-columns:repeat(auto-fill,minmax(250px,1fr)); gap:12px; max-height:340px; overflow:auto; padding:2px; }
        .kirim { text-align:left; border:1px solid var(--garis); border-radius:14px; padding:14px; background:#fff; color:var(--teks); font-weight:400; }
        .kirim:hover { border-color:#a5b4fc; transform:translateY(-1px); box-shadow:0 8px 20px -12px rgba(79,70,229,.5); }
        .kirim.dipilih { border-color:var(--utama); background:var(--lembut); box-shadow:0 0 0 1px var(--utama); }
        .kirim span { display:block; }
        .kirim .no { font-weight:700; font-size:15px; overflow-wrap:anywhere; }
        .kirim .meta { color:var(--redup); font-size:12.5px; }
        .stat { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:12px; margin-bottom:18px; }
        .stat div { background:#fff; border:1px solid var(--garis); border-radius:16px; padding:14px 16px; }
        .stat b { display:block; font-size:24px; letter-spacing:-.02em; }
        .stat span { color:var(--redup); font-size:12.5px; }
        .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(165px,1fr)); gap:14px; }
        .label { font-size:11px; color:var(--redup); text-transform:uppercase; letter-spacing:.05em; }
        .nilai { font-weight:600; overflow-wrap:anywhere; }
        .blok { border:1px solid var(--garis); border-radius:14px; padding:16px; margin-bottom:12px; }
        .blok-kepala { display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:14px; }
        .blok h3 { margin:0; font-size:15px; }
        .chip { display:inline-block; padding:3px 10px; border-radius:999px; font-size:12px; font-weight:600; background:var(--lembut); color:var(--utama); white-space:nowrap; }
        .chip.ok { background:#dcfce7; color:#166534; }
        .chip.tunggu { background:#fef3c7; color:#92400e; }
        .chip.bahaya { background:#fee2e2; color:#991b1b; }
        details { margin-top:14px; border-top:1px dashed var(--garis); padding-top:10px; }
        summary { cursor:pointer; color:var(--utama); font-weight:600; }
        .tabel { overflow-x:auto; margin-top:10px; }
        table { width:100%; border-collapse:collapse; }
        th, td { text-align:left; padding:9px 11px; border-bottom:1px solid var(--garis); white-space:nowrap; vertical-align:top; }
        th { font-size:11px; color:var(--redup); text-transform:uppercase; letter-spacing:.05em; }
        .rits { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:12px; }
        .rit { border:1px solid var(--garis); border-radius:14px; padding:14px; min-width:0; }
        .rit h4 { margin:8px 0 2px; font-size:15px; overflow-wrap:anywhere; }
        .rit .meta { color:var(--redup); font-size:12.5px; }
        .angka { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; background:#f8f9fc; border-radius:10px; padding:10px; margin-top:10px; }
        .angka .nilai { font-size:13.5px; }
        .bar { display:flex; height:8px; border-radius:99px; overflow:hidden; background:#eceef4; margin:6px 0; }
        .legenda { display:flex; flex-wrap:wrap; gap:10px; font-size:12px; color:var(--redup); }
        .legenda i { display:inline-block; width:8px; height:8px; border-radius:50%; margin-right:4px; }
        .info { color:var(--redup); margin:8px 0 0; }
        .kosong { text-align:center; padding:26px; color:var(--redup); }
        .peringatan { background:#fffbeb; border:1px solid #fde68a; color:#92400e; border-radius:12px; padding:11px 14px; margin-top:6px; }
        [hidden] { display:none !important; }
        @media (max-width:600px) { .hero h1 { font-size:22px; } .card { padding:15px; } .rits { grid-template-columns:1fr; } }
    </style>
</head>
<body>
<header class="hero">
    <div class="wadah">
        <div class="atas">
            <h1>Traceability Produk</h1>
            <a class="kembali" href="{{ route('dashboard') }}">&larr; Dashboard</a>
        </div>
        <p>Lacak produk dari pengiriman, produksi, sampai asal bahan baku.</p>
    </div>
</header>

<main>
    <section class="card">
        <div class="toolbar">
            <div class="tabs">
                <button type="button" class="aktif" data-jenis="frozen">Frozen</button>
                <button type="button" data-jenis="fresh">Fresh</button>
            </div>
            <form id="formCari">
                <input type="search" id="q" placeholder="Cari No DO atau customer">
                <input type="date" id="tanggal" title="Tanggal pengiriman">
                <button type="submit" class="utama">Cari</button>
            </form>
        </div>
    </section>

    <section class="card">
        <div class="judul"><h2>Pilih Pengiriman</h2></div>
        <div id="daftar"><div class="kosong">Memuat...</div></div>
    </section>

    <div id="hasil" hidden></div>
</main>

<script>
(() => {
    const URL_CARI = @json(route('traceability.search'));
    const URL_FROZEN = @json(url('traceability/frozen'));
    const URL_FRESH = @json(url('traceability/fresh'));

    const el = id => document.getElementById(id);
    let jenis = 'frozen';
    let urutanCari = 0;
    let urutanDetail = 0;

    // Semua teks dari database wajib lewat esc() sebelum masuk innerHTML.
    const esc = v => String(v ?? '-').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
    const angka = v => Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });

    const tabel = (judul, baris) => `<div class="tabel"><table>
        <thead><tr>${judul.map(j => `<th>${j}</th>`).join('')}</tr></thead>
        <tbody>${baris.map(b => `<tr>${b.map(k => `<td>${k}</td>`).join('')}</tr>`).join('')}</tbody>
    </table></div>`;

    const rincian = pasangan => `<div class="grid">${pasangan.map(([label, nilai]) =>
        `<div><div class="label">${label}</div><div class="nilai">${esc(nilai)}</div></div>`).join('')}</div>`;

    async function ambil(url) {
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error(`Gagal memuat data (${res.status}).`);
        return res.json();
    }

    async function cari() {
        const nomor = ++urutanCari;
        const params = new URLSearchParams({ jenis, q: el('q').value.trim(), tanggal: el('tanggal').value });
        el('daftar').innerHTML = '<div class="kosong">Memuat...</div>';

        try {
            const data = await ambil(`${URL_CARI}?${params}`);
            if (nomor !== urutanCari) return;

            if (!data.length) {
                el('daftar').innerHTML = '<div class="kosong">Data tidak ditemukan.</div>';
                return;
            }

            el('daftar').innerHTML = `<div class="daftar">${data.map(d => `
                <button type="button" class="kirim" data-id="${Number(d.id)}">
                    <span class="no">${esc(d.nomor)}</span>
                    <span>${esc(d.namaCustomer)}</span>
                    <span class="meta">${esc(d.tanggal)} &middot; ${esc(d.noPol)}</span>
                </button>`).join('')}</div>`
                + (data.length >= 50 ? '<p class="info">Hanya 50 data terbaru. Persempit dengan pencarian atau tanggal.</p>' : '');
        } catch (e) {
            if (nomor === urutanCari) el('daftar').innerHTML = `<div class="kosong">${esc(e.message)}</div>`;
        }
    }

    async function lacak(id) {
        const nomor = ++urutanDetail;
        const jenisDipilih = jenis;
        el('hasil').hidden = false;
        el('hasil').innerHTML = '<section class="card"><div class="kosong">Melacak...</div></section>';
        el('hasil').scrollIntoView({ behavior: 'smooth' });

        try {
            const data = await ambil(`${jenisDipilih === 'frozen' ? URL_FROZEN : URL_FRESH}/${id}`);
            if (nomor !== urutanDetail) return;

            el('hasil').innerHTML = ringkasan(data, jenisDipilih)
                + bagianPengiriman(data.pengiriman, jenisDipilih)
                + bagianProduk(data, jenisDipilih)
                + bagianBahanBaku(data.bahanBaku);
        } catch (e) {
            if (nomor === urutanDetail) el('hasil').innerHTML = `<section class="card">${esc(e.message)}</section>`;
        }
    }

    const judul = (no, teks) => `<div class="judul"><span class="langkah">${no}</span><h2>${teks}</h2></div>`;

    const chipStatus = status => `<span class="chip ${status === 'VERIFIED & APPROVED' ? 'ok' : 'tunggu'}">${esc(status)}</span>`;

    function ringkasan(data, jenisDipilih) {
        const frozen = jenisDipilih === 'frozen';
        const jumlah = (daftar, kunci) => daftar.reduce((t, x) => t + Number(x[kunci] || 0), 0);
        const rits = data.bahanBaku.flatMap(b => b.rits);
        const kg = frozen ? jumlah(data.produk, 'totalKg') + jumlah(data.tidakTerlacak, 'kg') : jumlah(data.produk, 'qty');
        const item = [
            [frozen ? angka(jumlah(data.produk, 'jumlahBag') + data.tidakTerlacak.length) : angka(data.produk.length), frozen ? 'Bag keluar' : 'Item keluar'],
            [`${angka(kg)} kg`, 'Total berat'],
            [angka(rits.length), 'Rit bahan baku'],
            [angka(new Set(rits.map(r => r.farm)).size), 'Farm asal'],
        ];

        return `<div class="stat">${item.map(([nilai, label]) => `<div><b>${nilai}</b><span>${label}</span></div>`).join('')}</div>`;
    }

    function bagianPengiriman(p, jenisDipilih) {
        return `<section class="card">${judul(1, 'Pengiriman')}${rincian([
            [jenisDipilih === 'frozen' ? 'No DO' : 'No PO', p.nomor],
            ['Tanggal', p.tanggal],
            ['Customer', p.namaCustomer],
            ['Jam Muat', p.jamMuat],
            ['No Polisi', p.noPol],
            ['Driver', p.namaDriver],
            ['Checker', p.checker],
        ])}</section>`;
    }

    function bagianProduk(data, jenisDipilih) {
        const blok = data.produk.map(p => jenisDipilih === 'frozen' ? blokFrozen(p) : blokFresh(p)).join('');

        const lain = data.tidakTerlacak.length ? `
            <div class="peringatan">${data.tidakTerlacak.length} bag tidak bisa dilacak ke produksi.</div>
            ${tabel(['Cell', 'Produk', 'Kode Produksi', 'Warna', 'Kg', 'Alasan'],
                data.tidakTerlacak.map(b => [esc(b.kodeCell), esc(b.namaProduk), esc(b.kodeProduksi),
                    esc(b.warna), angka(b.kg), esc(b.alasan)]))}` : '';

        return `<section class="card">${judul(2, 'Produk &amp; Produksi')}${blok}${lain}</section>`;
    }

    function blokFrozen(p) {
        const bag = tabel(['Bag', 'Kg', 'Cell Keluar', 'Riwayat Pindah'], p.bags.map(b => [
            esc(b.nomorBag), angka(b.kg), esc(b.cellKeluar),
            b.riwayatPindah.length
                ? b.riwayatPindah.map(r => `${esc(r.dari)} &rarr; ${esc(r.ke)} (${esc(r.waktu)})`).join('<br>')
                : '-',
        ]));

        return `<div class="blok"><div class="blok-kepala"><h3>${esc(p.kodeProduk)} - ${esc(p.namaProduk)}</h3>${chipStatus(p.statusApproval)}</div>${rincian([
            ['Kode Produksi', p.kodeProduksi],
            ['Tanggal Produksi', p.tanggalProduksi],
            ['No PO Produksi', `${p.poProduksi} (${p.jenisPo})`],
            ['No Trolly', p.noTrolly],
            ['Jumlah Keluar', `${p.jumlahBag} bag / ${angka(p.totalKg)} kg`],
            ['Tally Produksi', p.tallyProduksi],
            ['Tally Gudang', p.tallyGudang],
            ['Admin Gudang', p.adminGudang],
            ['SPV Produksi', p.supervisor],
        ])}<details><summary>Rincian bag</summary>${bag}</details></div>`;
    }

    function blokFresh(p) {
        return `<div class="blok"><div class="blok-kepala"><h3>${esc(p.kodeProduk)} - ${esc(p.namaProduk)}</h3><span class="chip">${angka(p.qty)} kg</span></div>${rincian([
            ['Kode Produksi', p.kodeProduksi],
            ['No PO Produksi', `${p.poProduksi} (${p.jenisPo})`],
            ['Diinput Oleh', p.diinputOleh],
            ['Waktu Input', p.waktuInput],
            ['Keterangan', p.keterangan || '-'],
        ])}</div>`;
    }

    function kartuRit(r) {
        const h = r.hanging;
        const u = r.uniformity;
        const kotak = pasangan => `<div class="angka">${pasangan.map(([label, nilai]) =>
            `<div><div class="label">${label}</div><div class="nilai">${nilai}</div></div>`).join('')}</div>`;

        const uniformity = u ? `
            <div style="margin-top:12px">
                <div class="label">Uniformity &middot; ABW ${angka(u.rerataAbw)}</div>
                <div class="bar">
                    <span style="width:${Number(u.undersize)}%;background:#f59e0b"></span>
                    <span style="width:${Number(u.sizeMasuk)}%;background:#22c55e"></span>
                    <span style="width:${Number(u.oversize)}%;background:#6366f1"></span>
                </div>
                <div class="legenda">
                    <span><i style="background:#f59e0b"></i>Under ${angka(u.undersize)}%</span>
                    <span><i style="background:#22c55e"></i>Masuk ${angka(u.sizeMasuk)}%</span>
                    <span><i style="background:#6366f1"></i>Over ${angka(u.oversize)}%</span>
                </div>
            </div>` : '<p class="info">Uniformity belum diinput.</p>';

        return `<article class="rit">
            <span class="chip">${esc(r.noRit)}</span>
            ${r.ayamMati ? `<span class="chip bahaya">${angka(r.ayamMati)} mati</span>` : ''}
            <h4>${esc(r.farm)}</h4>
            <div class="meta">${esc(r.area)} &middot; ${esc(r.tanggal)} ${esc(r.jamDatang)}</div>
            ${kotak([
                ['Ekor DTA', angka(r.ekorDta)], ['Ekor Netto', angka(r.ekorNetto)], ['Size', esc(r.size)],
                ['Kg DTA', angka(r.kgDta)], ['Kg Netto', angka(r.kgNetto)], ['Mati', angka(r.ayamMati)],
            ])}
            ${uniformity}
            <details>
                <summary>Dokumen &amp; hanging</summary>
                <div class="grid" style="margin-top:10px">
                    ${[
                        ['Ekspedisi', r.ekspedisi], ['No Polisi', r.noPolisi], ['No DTA', r.noDta], ['No SPPA', r.noSppa],
                        ['Jam Hanging', h ? `${h.jamBongkar} - ${h.jamSelesai}` : '-'],
                        ['Ekor Diterima', h ? angka(h.totalDiterima) : '-'],
                        ['Tally', h ? h.tally : '-'], ['Foreman', h ? h.foreman : '-'],
                    ].map(([label, nilai]) => `<div><div class="label">${label}</div><div class="nilai">${esc(nilai)}</div></div>`).join('')}
                </div>
            </details>
        </article>`;
    }

    function bagianBahanBaku(daftar) {
        const kepala = judul(3, 'Bahan Baku Live Birds');

        if (!daftar.length) {
            return `<section class="card">${kepala}<div class="kosong">Tidak ada data yang bisa dilacak.</div></section>`;
        }

        const blok = daftar.map(b => `<div class="blok">
            <div class="blok-kepala"><h3>PO FEH0 ${esc(b.noPo)}</h3><span class="chip">${esc(b.tanggal)} &middot; ${b.rits.length} rit</span></div>
            ${b.catatan ? `<p class="info">${esc(b.catatan)}</p>` : `<div class="rits">${b.rits.map(kartuRit).join('')}</div>`}
        </div>`).join('');

        return `<section class="card">${kepala}
            <p class="info" style="margin:-6px 0 14px">Semua rit pada hari produksi. Data tidak menunjukkan rit tertentu per bag.</p>${blok}</section>`;
    }

    document.querySelectorAll('[data-jenis]').forEach(tombol => tombol.addEventListener('click', () => {
        jenis = tombol.dataset.jenis;
        document.querySelectorAll('[data-jenis]').forEach(t => t.classList.toggle('aktif', t === tombol));
        el('q').value = '';
        el('q').placeholder = jenis === 'frozen' ? 'Cari No DO atau customer' : 'Cari No PO atau customer';
        urutanDetail++;
        el('hasil').hidden = true;
        cari();
    }));

    el('formCari').addEventListener('submit', e => { e.preventDefault(); cari(); });

    el('daftar').addEventListener('click', e => {
        const tombol = e.target.closest('[data-id]');
        if (!tombol) return;
        el('daftar').querySelectorAll('.kirim').forEach(k => k.classList.toggle('dipilih', k === tombol));
        lacak(tombol.dataset.id);
    });

    cari();
})();
</script>
</body>
</html>
