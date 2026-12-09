@extends('tally-pro.layout')

@section('title', 'Input Tally')

@push('styles')
<style>
    :root {
        --primary-color: #27ae60;
        --secondary-color: #2c3e50;
        --bg-color: #f4f7f6;
        --text-light: #ecf0f1;
        --danger-color: #e74c3c;
        --warning-color: #f39c12;
    }



    .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 25px; }
    .card h2 { margin-bottom: 20px; color: var(--secondary-color); border-left: 5px solid var(--primary-color); padding-left: 15px; font-size: 1.5rem; }
    .card h3 { color: var(--secondary-color); font-size: 1.3rem; }

    .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
    .full-width { grid-column: span 2; }
    .form-group { display: flex; flex-direction: column; }
    .form-group label { margin-bottom: 8px; font-weight: 600; font-size: 0.9rem; color: #555; }
    .form-group input { padding: 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem; outline: none; transition: border 0.2s; }
    .form-group input:focus { border-color: var(--primary-color); }

    .btn { padding: 12px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; transition: 0.3s; text-align: center; }
    .btn-save {
    background: var(--primary-color);
    color: white;

    width: 220px;       /* Lebar tombol */
    padding: 10px 18px; /* Tinggi tombol */
    font-size: 14px;
    border-radius: 8px;

    display: block;
    margin: 0 auto;     /* Agar berada di tengah */
}
    .btn-export-raw { background: #3498db; color: white; font-size: 0.85rem; }
    .btn-export-rekap { background: var(--warning-color); color: white; font-size: 0.85rem; }
    .btn-import { background: #8e44ad; color: white; font-size: 0.85rem; }
    .btn-db { background: var(--primary-color); color: white; font-size: 0.85rem; }
    .badge-saved { color: #2e7d32; font-size: 0.8rem; font-weight: 600; }
    .badge-pending { color: #b45309; font-size: 0.8rem; font-weight: 600; }
    .btn:disabled { background: #ccc; cursor: not-allowed; }

    .btn-action { padding: 6px 12px; font-size: 0.8rem; font-weight: 600; border-radius: 4px; border: none; cursor: pointer; color: white; transition: 0.2s; }
    .btn-edit { background: var(--warning-color); margin-right: 4px; }
    .btn-edit:hover { background: #d35400; }
    .btn-delete { background: var(--danger-color); }
    .btn-delete:hover { background: #c0392b; }

    .table-container { overflow-x: auto; margin-top: 20px; }
    table { width: 100%; border-collapse: collapse; background: white; }
    th, td { padding: 14px; border-bottom: 1px solid #eee; text-align: left; }
    th { background: #f8f9fa; color: #666; font-weight: 600; }
    .badge-kode { background: #e8f5e9; color: #2e7d32; padding: 4px 8px; border-radius: 4px; font-weight: bold; }
    .lookup-label { margin-top: 5px; font-size: 0.85rem; color: var(--primary-color); font-style: italic; min-height: 1.2em; }

    .btn-group { display: flex; gap: 10px; flex-wrap: wrap; }

    /* ===========================
   SWEET ALERT MODERN STYLE
=========================== */

        .modern-popup {
            box-shadow: 0 25px 60px rgba(0,0,0,.18) !important;
        }

        .modern-confirm-btn {
            border-radius: 12px !important;
            padding: 12px 24px !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            transition: .25s;
        }

        .modern-confirm-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(231,76,60,.35);
        }

        .modern-cancel-btn {
            border-radius: 12px !important;
            padding: 12px 24px !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            transition: .25s;
        }

        .modern-cancel-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(100,116,139,.25);
        }

        .swal2-icon.swal2-warning {
            border-color: #f39c12 !important;
            color: #f39c12 !important;
        }
</style>
@endpush

@section('content')

<div class="card">
    <h2>Input Data Produksi</h2>
    <form id="prodForm" class="form-grid">
        <div class="form-group full-width">
            <label>Tanggal Produksi</label>
            <input type="date" id="tgl" required>
        </div>

        <div class="form-group">
            <label>Kode Produk</label>
            <input type="text" id="kodeInput" placeholder="Ketik kode..." required autocomplete="off">
            <div id="namaProdukLabel" class="lookup-label"></div>
        </div>
        <div class="form-group">
            <label>Jumlah (Ekor)</label>
            <input type="number" id="ekor" placeholder="0" required>
        </div>
        <div class="form-group full-width">
            <label>Berat Total (Kg) - <small>Ketik 185 untuk 18.5</small></label>
            <input type="text" id="berat" placeholder="0.0" required>
        </div>
        <button type="submit" class="btn btn-save">SIMPAN KE TABEL</button>
    </form>
</div>

<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
        <h3>Laporan Produksi</h3>
        <div class="btn-group">
            <button id="btnSimpanDb" onclick="simpanKeDatabase()" class="btn btn-db" type="button">💾 Simpan ke Database</button>
            <button onclick="document.getElementById('importRawFile').click()" class="btn btn-import" type="button">📂 Import Raw Data (xlsx)</button>
            <input type="file" id="importRawFile" accept=".xlsx,.xls" style="display:none;">
            <button onclick="exportDataTally('raw')" class="btn btn-export-raw" type="button">📥 Export Raw Data (xlsx)</button>
            <button onclick="exportDataTally('rekap')" class="btn btn-export-rekap" type="button">📊 Export Konsolidasi (Rekap)</button>
        </div>
    </div>
    <div class="table-container">
        <table id="reportTable">
            <thead>
                <tr>
                    <th>Tanggal</th>

                    <th>Kode</th>
                    <th>Nama Produk</th>
                    <th>Ekor</th>
                    <th>Berat (kg)</th>
                    <th style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody id="mainTbody"></tbody>
        </table>
    </div>
</div>

<!-- Canvas tersembunyi, dipakai untuk render QR Code sebelum diselipkan ke Excel -->
<canvas id="qrCanvas" style="display:none;"></canvas>

@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.0.3/qrcode.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>
<script>
    // Master produk sekarang dari database (lihat TallyInputController@index),
    // bukan lagi array hardcode. Struktur disamakan: [kode, nama, defaultEkor]
    const productDatabase = @json($products->map(fn ($p) => [$p['code'], $p['name'], $p['default_ekor']]));

    // Identitas pegawai yang sedang login - dipakai di header Excel Konsolidasi
    const namaPegawaiTally = "{{ auth()->guard('tally')->user()->name }}";
    const kodeBarcodePegawai = "{{ auth()->guard('tally')->user()->employee_code }}";

    let temporaryData = [];

    // ------------------------------------------------------------------
    // DRAFT OTOMATIS (localStorage)
    // Disimpan per pegawai supaya tidak tercampur kalau tablet dipakai
    // bergantian. Data dihapus otomatis setelah export berhasil.
    // ------------------------------------------------------------------
    const DRAFT_KEY = 'tally_draft_' + kodeBarcodePegawai;

    function saveDraft() {
        try {
            if (temporaryData.length === 0) {
                localStorage.removeItem(DRAFT_KEY);
            } else {
                localStorage.setItem(DRAFT_KEY, JSON.stringify(temporaryData));
            }
        } catch (err) {
            console.warn("Gagal menyimpan draft:", err);
        }
    }

    function loadDraft() {
        try {
            const raw = localStorage.getItem(DRAFT_KEY);
            if (!raw) return;
            const parsed = JSON.parse(raw);
            if (!Array.isArray(parsed)) return;

            temporaryData = parsed.map(d => ({
                tanggal: String(d.tanggal || ''),
                kode: String(d.kode || ''),
                nama: String(d.nama || ''),
                ekor: parseFloat(d.ekor) || 0,
                berat: parseFloat(d.berat) || 0,
                tersimpan: d.tersimpan === true,
                kirim: d.kirim ? String(d.kirim) : null
            }));
        } catch (err) {
            console.warn("Gagal membaca draft:", err);
        }
    }

    const tglInput = document.getElementById('tgl');
    const kodeInput = document.getElementById('kodeInput');
    const ekorInput = document.getElementById('ekor');
    const beratInput = document.getElementById('berat');
    const namaLabel = document.getElementById('namaProdukLabel');



    // Tanggal lokal perangkat (toISOString() memakai UTC, sebelum jam 07.00 WIB jadi kemarin)
    function tanggalHariIni() {
        const d = new Date();
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }

    tglInput.value = tanggalHariIni();

    // Pulihkan draft (kalau ada) saat halaman dibuka / ter-refresh
    loadDraft();
    renderTableTally();

    function checkProductCode(val) {
        const found = productDatabase.find(p => p[0].toString() === val);
        if (found) {
            namaLabel.textContent = "Produk: " + found[1];
            namaLabel.style.color = "#27ae60";
            return found;
        } else {
            namaLabel.textContent = val ? "Kode tidak ditemukan" : "";
            namaLabel.style.color = "#e74c3c";
            return null;
        }
    }

    kodeInput.addEventListener('input', function() {
        const val = this.value.trim();
        const found = checkProductCode(val);
        if (found) {
            ekorInput.value = found[2] || "";
        }
    });

    beratInput.addEventListener('input', function() {
        let val = this.value.replace(/\D/g, '');
        if (val.length > 0) {
            let num = parseFloat(val) / 10;
            this.value = num.toFixed(1);
        }
    });

    document.getElementById('prodForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const found = productDatabase.find(p => p[0].toString() === kodeInput.value.trim());
        const jumlahEkor = Number(ekorInput.value);
        const jumlahBerat = parseFloat(beratInput.value);

        // Disamakan dengan validasi server
        let salah = '';
        if (!found) salah = 'Kode produk tidak ada di master produk.';
        else if (!Number.isInteger(jumlahEkor) || jumlahEkor < 1) salah = 'Ekor harus bilangan bulat minimal 1.';
        else if (!(jumlahBerat > 0)) salah = 'Berat harus lebih dari 0.';
        if (salah) {
            Swal.fire({ icon: 'warning', title: 'Periksa input', text: salah });
            return;
        }
        const nama = found[1];

        const newData = {
            tanggal: tglInput.value,
            kode: kodeInput.value.trim(),
            nama: nama,
            ekor: jumlahEkor,
            berat: jumlahBerat,
            tersimpan: false,
            kirim: null
        };

        temporaryData.push(newData);
        renderTableTally();

        const currentTgl = tglInput.value;
        this.reset();
        tglInput.value = currentTgl;
        namaLabel.textContent = "";
        kodeInput.focus();
    });

    function renderTableTally() {
        const tbody = document.getElementById('mainTbody');
        let htmlContent = "";
        for (let i = temporaryData.length - 1; i >= 0; i--) {
            const d = temporaryData[i];
            let aksi;
            if (d.tersimpan) {
                aksi = '<span class="badge-saved">✔ Tersimpan</span>';
            } else if (d.kirim) {
                aksi = '<span class="badge-pending">⏳ Belum terkonfirmasi</span>';
            } else {
                aksi = `<button onclick="editDataTally(${i})" class="btn-action btn-edit" type="button">📝 Edit</button>
                        <button onclick="deleteDataTally(${i})" class="btn-action btn-delete" type="button">❌ Hapus</button>`;
            }
            htmlContent += `
                <tr>
                    <td>${escapeHtml(d.tanggal)}</td>
                    <td><span class="badge-kode">${escapeHtml(d.kode)}</span></td>
                    <td>${escapeHtml(d.nama)}</td>
                    <td>${d.ekor}</td>
                    <td>${d.berat.toFixed(1)}</td>
                    <td>${aksi}</td>
                </tr>
            `;
        }
        tbody.innerHTML = htmlContent;

        // Setiap kali tabel berubah (simpan / edit / hapus / reset), draft ikut disimpan
        saveDraft();
    }

    function editDataTally(index) {
        const targetData = temporaryData[index];
        tglInput.value = targetData.tanggal;
        kodeInput.value = targetData.kode;
        ekorInput.value = targetData.ekor;
        beratInput.value = targetData.berat.toFixed(1);

        checkProductCode(targetData.kode);
        temporaryData.splice(index, 1);
        renderTableTally();
        ekorInput.focus();
    }

    function deleteDataTally(index) {
    Swal.fire({
        title: '<span style="font-size:26px;font-weight:700;">Hapus Data?</span>',
        html: `
            <div style="font-size:15px;color:#6b7280;margin-top:8px;">
                Data yang sudah dihapus
                <b style="color:#e74c3c;">tidak dapat dikembalikan</b>.
            </div>
        `,
        icon: 'warning',
        background: '#ffffff',
        color: '#1f2937',
        width: 420,
        padding: '2em',
        borderRadius: '18px',

        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',

        reverseButtons: true,
        focusCancel: true,

        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#64748b',

        buttonsStyling: true,

        showClass: {
            popup: 'animate__animated animate__zoomIn'
        },
        hideClass: {
            popup: 'animate__animated animate__zoomOut'
        },

        customClass: {
            popup: 'modern-popup',
            confirmButton: 'modern-confirm-btn',
            cancelButton: 'modern-cancel-btn'
        }
    }).then((result) => {
        if (result.isConfirmed) {

            temporaryData.splice(index, 1);
            renderTableTally();

            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Data berhasil dihapus.',
                width: 380,
                background: '#ffffff',
                color: '#1f2937',
                timer: 1700,
                showConfirmButton: false,
                borderRadius: '18px',
                showClass: {
                    popup: 'animate__animated animate__zoomIn'
                },
                hideClass: {
                    popup: 'animate__animated animate__zoomOut'
                }
            });
        }
    });
}

    // Generate QR Code dari kode pegawai menggunakan library qrcode-generator.
    // Library ini cuma menghasilkan pola matriks (dark/light per sel), jadi kita
    // gambar sendiri ke canvas lalu convert ke PNG base64 -- lebih terkontrol
    // dan tidak bergantung pada fungsi bawaan yang bisa saja tidak tersedia.
    function generateQRCodeBase64(value) {
        try {
            // qrcode-generator punya bug: typeNumber 0 (auto-detect ukuran) sering
            // gagal untuk panjang data tertentu. Solusinya coba ukuran (typeNumber)
            // secara manual, mulai dari yang terkecil, sampai ketemu yang muat.
            let qr = null;
            for (let typeNumber = 1; typeNumber <= 40; typeNumber++) {
                try {
                    qr = qrcode(typeNumber, 'M');
                    qr.addData(String(value));
                    qr.make();
                    break;
                } catch (innerErr) {
                    qr = null; // ukuran ini belum cukup / tidak cocok, coba ukuran berikutnya
                }
            }

            if (!qr) {
                console.error("Gagal generate QR Code: tidak ada ukuran yang cocok");
                return null;
            }

            const moduleCount = qr.getModuleCount();
            const cellSize = 6;   // px per modul QR
            const margin = 2;     // jumlah modul kosong di pinggir
            const size = (moduleCount + margin * 2) * cellSize;

            const canvas = document.getElementById('qrCanvas');
            canvas.width = size;
            canvas.height = size;
            const ctx = canvas.getContext('2d');

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, size, size);
            ctx.fillStyle = '#000000';

            for (let row = 0; row < moduleCount; row++) {
                for (let col = 0; col < moduleCount; col++) {
                    if (qr.isDark(row, col)) {
                        ctx.fillRect(
                            (col + margin) * cellSize,
                            (row + margin) * cellSize,
                            cellSize,
                            cellSize
                        );
                    }
                }
            }

            return canvas.toDataURL("image/png");
        } catch (err) {
            console.error("Gagal generate QR Code:", err);
            return null;
        }
    }

    async function exportDataTally(type) {
        if (temporaryData.length === 0) return alert("Belum ada data untuk diekspor!");

        try {
            if (type === 'raw') {
                exportRawXlsx();
            } else if (type === 'rekap') {
                await exportRekapXlsxWithBarcode();
            }
        } catch (err) {
            // Export gagal: data & draft JANGAN dihapus
            console.error("Export gagal:", err);
            alert("Export gagal, data tetap tersimpan. Silakan coba lagi.");
            return;
        }

        // Export berhasil: tanya dulu sebelum tabel dikosongkan, karena user
        // bisa saja masih mau export jenis lain (Raw lalu Konsolidasi).
        askResetAfterExport();
    }

    function askResetAfterExport() {
        const belum = temporaryData.filter(d => !d.tersimpan).length;
        const peringatan = belum
            ? `<div style="margin-top:10px;color:#e74c3c;"><b>${belum} baris BELUM disimpan ke database</b> dan akan hilang dari arsip jika dikosongkan.</div>`
            : '';

        Swal.fire({
            title: '<span style="font-size:24px;font-weight:700;">Export berhasil</span>',
            html: `
                <div style="font-size:15px;color:#6b7280;margin-top:8px;">
                    Kosongkan tabel sekarang?<br>
                    <small>Pilih <b>Belum</b> jika masih mau export jenis lain.</small>
                    ${peringatan}
                </div>
            `,
            icon: 'question',
            background: '#ffffff',
            color: '#1f2937',
            width: 420,
            padding: '2em',

            showCancelButton: true,
            confirmButtonText: 'Ya, kosongkan',
            cancelButtonText: 'Belum',

            reverseButtons: true,
            focusCancel: true,
            allowOutsideClick: false,

            confirmButtonColor: '#e74c3c',
            cancelButtonColor: '#64748b',

            customClass: {
                popup: 'modern-popup',
                confirmButton: 'modern-confirm-btn',
                cancelButton: 'modern-cancel-btn'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                resetAfterExport();
            }
        });
    }

    function resetAfterExport() {
        temporaryData = [];
        renderTableTally(); // sekaligus menghapus draft di localStorage

        const currentTgl = tglInput.value;
        document.getElementById('prodForm').reset();
        tglInput.value = currentTgl;
        namaLabel.textContent = "";

        Swal.fire({
            icon: 'success',
            title: 'Tabel dikosongkan',
            text: 'Siap untuk input baru.',
            width: 380,
            timer: 1700,
            showConfirmButton: false
        });
    }

    // ------------------------------------------------------------------
    // SIMPAN KE DATABASE
    // Hanya baris yang belum tersimpan yang dikirim. ID kiriman ditempel di
    // baris (ikut tersimpan di draft), jadi kalau koneksi putus, kirim ulang
    // memakai ID dan isi yang sama sehingga tidak dobel.
    // ------------------------------------------------------------------
    const SIMPAN_URL = "{{ route('tally.input.store') }}";
    const CSRF_TOKEN = "{{ csrf_token() }}";
    let sedangMenyimpan = false;

    // crypto.randomUUID() tidak tersedia di http biasa, jadi dibuat manual
    function buatUuid() {
        const b = crypto.getRandomValues(new Uint8Array(16));
        b[6] = (b[6] & 0x0f) | 0x40;
        b[8] = (b[8] & 0x3f) | 0x80;
        const h = Array.from(b, x => x.toString(16).padStart(2, '0')).join('');
        return `${h.slice(0, 8)}-${h.slice(8, 12)}-${h.slice(12, 16)}-${h.slice(16, 20)}-${h.slice(20)}`;
    }

    async function simpanKeDatabase() {
        if (sedangMenyimpan) return;

        const belum = temporaryData.filter(d => !d.tersimpan);
        if (belum.length === 0) {
            Swal.fire({ icon: 'info', title: 'Tidak ada data baru', text: 'Belum ada baris yang perlu disimpan.' });
            return;
        }

        // Kiriman yang belum terkonfirmasi didahulukan
        const tertunda = belum.find(d => d.kirim);
        const jumlah = tertunda ? belum.filter(d => d.kirim === tertunda.kirim).length : Math.min(belum.length, 2000);

        const konfirmasi = await Swal.fire({
            icon: 'question',
            title: 'Simpan ke database?',
            html: `<b>${jumlah}</b> baris akan disimpan.<br><small>Setelah tersimpan, baris tidak bisa diedit atau dihapus.</small>`,
            showCancelButton: true,
            confirmButtonText: 'Ya, simpan',
            cancelButtonText: 'Batal',
            reverseButtons: true
        });
        if (!konfirmasi.isConfirmed || sedangMenyimpan) return;

        const uuid = tertunda ? tertunda.kirim : buatUuid();
        const baris = tertunda
            ? temporaryData.filter(d => !d.tersimpan && d.kirim === uuid)
            : temporaryData.filter(d => !d.tersimpan).slice(0, 2000);

        sedangMenyimpan = true;
        document.getElementById('btnSimpanDb').disabled = true;
        baris.forEach(d => d.kirim = uuid);
        renderTableTally(); // kunci baris + simpan ID ke draft

        Swal.fire({ title: 'Menyimpan...', allowOutsideClick: false, allowEscapeKey: false, didOpen: () => Swal.showLoading() });

        try {
            const res = await fetch(SIMPAN_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: JSON.stringify({
                    submission_uuid: uuid,
                    entries: baris.map(d => ({ tanggal: d.tanggal, kode: d.kode, ekor: d.ekor, berat: d.berat }))
                })
            });
            const body = await res.json().catch(() => null);

            if (res.ok && body && body.jumlah === baris.length) {
                baris.forEach(d => { d.tersimpan = true; d.kirim = null; });
                renderTableTally();
                Swal.fire({ icon: 'success', title: 'Berhasil disimpan', text: body.message });
                return;
            }

            // Ditolak server sebelum disimpan: baris boleh diperbaiki lagi
            if ([401, 403, 419, 422].includes(res.status)) {
                baris.forEach(d => d.kirim = null);
                renderTableTally();
            }

            let pesan = (body && body.message) || 'Server bermasalah. Coba simpan lagi.';
            if (res.status === 401 || res.status === 419) pesan = 'Sesi habis. Muat ulang halaman, login lagi, lalu simpan. Data di tabel tidak hilang.';
            Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: pesan });
        } catch (err) {
            console.error('Simpan gagal:', err);
            Swal.fire({ icon: 'error', title: 'Koneksi bermasalah', text: 'Data tetap ada di tabel. Tekan Simpan ke Database lagi.' });
        } finally {
            sedangMenyimpan = false;
            document.getElementById('btnSimpanDb').disabled = false;
        }
    }

    // ------------------------------------------------------------------
    // IMPORT RAW DATA (xlsx)
    // Membaca file hasil "Export Raw Data" (kolom: Tanggal, Kode, Nama Produk,
    // Ekor, Berat (kg)) lalu memasukkannya ke tabel. Nama produk selalu
    // diambil dari master produk (database), bukan dari file.
    // ------------------------------------------------------------------
    document.getElementById('importRawFile').addEventListener('change', handleImportRaw);

    function escapeHtml(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function pad2(n) { return String(n).padStart(2, '0'); }

    function isEmptyCell(v) {
        return v === '' || v === null || v === undefined || String(v).trim() === '';
    }

    // Mengembalikan 'YYYY-MM-DD', atau null kalau formatnya tidak dikenali.
    // Sel kosong -> pakai tanggal yang sedang dipilih di form.
    function parseTanggalImport(v) {
        if (isEmptyCell(v)) return tglInput.value;
        if (typeof v === 'number') {
            const p = XLSX.SSF.parse_date_code(v);
            if (!p) return null;
            return `${p.y}-${pad2(p.m)}-${pad2(p.d)}`;
        }
        const s = String(v).trim();
        let m = s.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
        if (m) return `${m[1]}-${pad2(m[2])}-${pad2(m[3])}`;
        m = s.match(/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/);
        if (m) return `${m[3]}-${pad2(m[2])}-${pad2(m[1])}`;
        return null;
    }

    // Menerima angka biasa (18.5) maupun koma desimal (18,5). Selain itu NaN.
    function parseAngkaImport(v) {
        if (typeof v === 'number') return isFinite(v) ? v : NaN;
        const s = String(v).trim().replace(',', '.');
        return /^\d+(\.\d+)?$/.test(s) ? parseFloat(s) : NaN;
    }

    function parseRawRows(rows) {
        const norm = c => String(c).trim().toLowerCase();
        let headerIdx = -1;
        let col = {};

        for (let i = 0; i < Math.min(rows.length, 20); i++) {
            const cells = rows[i].map(norm);
            const kode = cells.findIndex(c => c.startsWith('kode'));
            const ekor = cells.findIndex(c => c.startsWith('ekor') || c.startsWith('jumlah'));
            const berat = cells.findIndex(c => c.startsWith('berat'));
            if (kode !== -1 && ekor !== -1 && berat !== -1) {
                headerIdx = i;
                col = { kode, ekor, berat, tanggal: cells.findIndex(c => c.startsWith('tanggal')) };
                break;
            }
        }
        if (headerIdx === -1) return null;

        const valid = [];
        const skipped = [];

        for (let i = headerIdx + 1; i < rows.length; i++) {
            const r = rows[i];
            const rowNo = i + 1; // nomor baris di Excel

            if (isEmptyCell(r[col.kode]) && isEmptyCell(r[col.ekor]) && isEmptyCell(r[col.berat])) continue;

            const kode = String(r[col.kode]).trim();
            const found = productDatabase.find(p => p[0].toString() === kode);
            if (!found) { skipped.push({ row: rowNo, reason: `kode "${kode}" tidak ada di master produk` }); continue; }

            const ekor = parseAngkaImport(r[col.ekor]);
            if (!Number.isInteger(ekor) || ekor < 1) { skipped.push({ row: rowNo, reason: 'jumlah ekor tidak valid' }); continue; }

            const berat = parseAngkaImport(r[col.berat]);
            if (isNaN(berat) || berat <= 0) { skipped.push({ row: rowNo, reason: 'berat tidak valid' }); continue; }

            const tanggal = parseTanggalImport(col.tanggal === -1 ? '' : r[col.tanggal]);
            if (!tanggal) { skipped.push({ row: rowNo, reason: 'format tanggal tidak dikenali' }); continue; }

            valid.push({ tanggal, kode, nama: found[1], ekor, berat, tersimpan: false, kirim: null });
        }

        return { valid, skipped };
    }

    function buildSkippedHtml(skipped) {
        if (!skipped.length) return '';
        const items = skipped.slice(0, 50).map(s => `<li>Baris ${s.row}: ${escapeHtml(s.reason)}</li>`).join('');
        const more = skipped.length > 50 ? `<li>...dan ${skipped.length - 50} baris lain</li>` : '';
        return `<div style="margin-top:12px;text-align:left;font-size:13px;color:#b45309;">
                    <b>${skipped.length} baris dilewati:</b>
                    <ul style="max-height:160px;overflow:auto;padding-left:18px;margin-top:6px;">${items}${more}</ul>
                </div>`;
    }

    function handleImportRaw(e) {
        const file = e.target.files[0];
        e.target.value = ''; // supaya file yang sama bisa dipilih lagi
        if (!file) return;

        const reader = new FileReader();
        reader.onerror = () => {
            Swal.fire({ icon: 'error', title: 'Gagal membaca file', text: 'Coba pilih file lagi.' });
        };
        reader.onload = (ev) => {
            let result;
            try {
                const wb = XLSX.read(new Uint8Array(ev.target.result), { type: 'array' });
                const ws = wb.Sheets[wb.SheetNames[0]];
                const rows = XLSX.utils.sheet_to_json(ws, { header: 1, defval: '', raw: true });
                result = parseRawRows(rows);
            } catch (err) {
                console.error("Import gagal:", err);
                Swal.fire({ icon: 'error', title: 'File tidak bisa dibaca', text: 'Pastikan file berformat .xlsx hasil Export Raw Data. (' + err.message + ')' });
                return;
            }

            if (!result) {
                Swal.fire({
                    icon: 'error',
                    title: 'Format file tidak dikenali',
                    text: 'Kolom yang dibutuhkan: Tanggal, Kode, Nama Produk, Ekor, Berat (kg).'
                });
                return;
            }

            if (result.valid.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Tidak ada data yang bisa diimport',
                    html: result.skipped.length ? buildSkippedHtml(result.skipped) : 'File tidak berisi baris data.'
                });
                return;
            }

            if (temporaryData.length > 0) {
                Swal.fire({
                    icon: 'question',
                    title: 'Tabel sudah berisi data',
                    html: `Tabel saat ini berisi <b>${temporaryData.length}</b> baris.<br>
                           Tambahkan <b>${result.valid.length}</b> baris dari file ke tabel?`,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, tambahkan',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    focusCancel: true,
                    allowOutsideClick: false
                }).then(r => {
                    if (r.isConfirmed) applyImport(result.valid, result.skipped);
                });
            } else {
                applyImport(result.valid, result.skipped);
            }
        };
        reader.readAsArrayBuffer(file);
    }

    function applyImport(valid, skipped) {
        temporaryData = temporaryData.concat(valid);

        // Tanggal di header Excel Konsolidasi mengikuti tanggal data hasil import
        const tanggalList = [...new Set(valid.map(d => d.tanggal))];
        tglInput.value = valid[0].tanggal;

        renderTableTally(); // sekaligus menyimpan draft

        let catatan = '';
        if (tanggalList.length > 1) {
            catatan = `<div style="margin-top:10px;font-size:13px;color:#6b7280;">
                           File berisi ${tanggalList.length} tanggal berbeda. Header Konsolidasi memakai tanggal
                           <b>${valid[0].tanggal}</b>.
                       </div>`;
        }

        Swal.fire({
            icon: skipped.length ? 'warning' : 'success',
            title: 'Import selesai',
            html: `<b>${valid.length}</b> baris masuk ke tabel.<br><small>Baris import dianggap belum tersimpan. Jangan simpan ulang data yang sudah ada di database.</small>${catatan}${buildSkippedHtml(skipped)}`,
            showConfirmButton: true
        });
    }

    // Export Raw tetap pakai SheetJS (ringan, tidak butuh gambar)
    function exportRawXlsx() {
        const dataToExport = temporaryData.map(d => ({
            "Tanggal": d.tanggal,
            "Kode": d.kode,
            "Nama Produk": d.nama,
            "Ekor": d.ekor,
            "Berat (kg)": d.berat
        }));

        const ws = XLSX.utils.json_to_sheet(dataToExport);
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, "Laporan");
        XLSX.writeFile(wb, `Data_Produksi_Raw_${tglInput.value}.xlsx`);
    }

    // Export Rekap pakai ExcelJS supaya barcode pegawai bisa disisipkan
    // sebagai GAMBAR asli (bisa discan), bukan sekadar teks.
    async function exportRekapXlsxWithBarcode() {
        const rekapObj = {};
        temporaryData.forEach(d => {
            if (!rekapObj[d.kode]) {
                rekapObj[d.kode] = { "Nama Produk": d.nama, "Total Ekor": 0, "Total Berat": 0 };
            }
            rekapObj[d.kode]["Total Ekor"] += d.ekor;
            rekapObj[d.kode]["Total Berat"] += d.berat;
        });

        const rows = [];
        for (let kode in rekapObj) {
            const item = rekapObj[kode];
            rows.push({
                kode,
                nama: item["Nama Produk"],
                totalEkor: item["Total Ekor"],
                totalBerat: parseFloat(item["Total Berat"].toFixed(2)),
                rataRata: item["Total Ekor"] > 0 ? parseFloat((item["Total Berat"] / item["Total Ekor"]).toFixed(2)) : 0
            });
        }

        const workbook = new ExcelJS.Workbook();
        const sheet = workbook.addWorksheet("Laporan");

        // Header info pegawai di pojok atas
        sheet.getCell('A1').value = "Nama Pegawai";
        sheet.getCell('B1').value = namaPegawaiTally;
        sheet.getCell('A2').value = "Kode Barcode Pegawai";
        // Sel B2 sengaja dikosongkan (tanpa teks) -- QR Code akan ditempel di sini
        // Baris 3 sengaja kosong (spasi bawah QR Code)
        sheet.getCell('A4').value = "Tanggal";
        sheet.getCell('B4').value = tglInput.value;
        // Baris 5 sengaja kosong (break) sebelum tabel data dimulai

        // Perbesar tinggi baris 2 supaya QR Code muat di dalam sel B2
        sheet.getRow(2).height = 70;

        // Sisipkan gambar QR Code LANGSUNG di dalam sel B2, menggantikan teks kode
        const qrBase64 = generateQRCodeBase64(kodeBarcodePegawai);
        if (qrBase64) {
            const imageId = workbook.addImage({
                base64: qrBase64,
                extension: 'png'
            });
            sheet.addImage(imageId, {
                tl: { col: 1, row: 1 },   // top-left: kolom B (index 1), baris 2 (index 1)
                ext: { width: 90, height: 90 } 
            });
        }

        // Tabel data mulai baris ke-6 (setelah break kosong di baris 5)
        const headerRow = 6;
        const headers = ["Kode Produk", "Nama Produk", "Total Ekor", "Total Berat (kg)", "Rata-rata (kg/ek)"];
        headers.forEach((h, idx) => {
            const cell = sheet.getRow(headerRow).getCell(idx + 1);
            cell.value = h;
            cell.font = { bold: true };
        });

        rows.forEach((r, i) => {
            const row = sheet.getRow(headerRow + 1 + i);
            row.getCell(1).value = r.kode;
            row.getCell(2).value = r.nama;
            row.getCell(3).value = r.totalEkor;
            row.getCell(4).value = r.totalBerat;
            row.getCell(5).value = r.rataRata;
        });

        // Lebarkan kolom biar rapi
        sheet.columns.forEach(col => { col.width = 20; });

        const buffer = await workbook.xlsx.writeBuffer();
        const blob = new Blob([buffer], { type: "application/octet-stream" });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `Hasil_Konsolidasi_${tglInput.value}.xlsx`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
    }
</script>
@endpush