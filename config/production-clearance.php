<?php

/**
 * Production Clearance Record (FM-PROD-017).
 *
 * ATURAN PEMETAAN: hanya produk yang jelas masuk ke satu baris form yang
 * ditarik otomatis. Produk yang tidak punya baris di form, atau tidak
 * jelas masuk baris mana, SENGAJA tidak dipetakan - barisnya dibiarkan
 * kosong dan diketik manual.
 *
 * Angka di bawah adalah KODE PRODUK (products.code). Kalau ada produk
 * baru atau ada kode yang salah tempat, cukup ubah daftar di sini -
 * tidak perlu menyentuh controller.
 */
return [

    // ---------- Identitas dokumen (kop form) ----------
    'nomor_dokumen'   => 'FM-PROD-017',
    'tanggal_efektif' => '01 Maret 2024',
    'revisi'          => '02',
    'tanggal_revisi'  => '16 Februari 2026',

    // ---------- Siapa boleh closing ----------
    // Role yang diterima untuk tiap aksi (cukup salah satu).
    'role_closing' => [
        'dirty'        => ['foreman'],
        'clean'        => ['foreman'],
        'spv'          => ['supervisor'],
        'buka_kembali' => ['supervisor'],
    ],

    // ---------- Halaman CLEAN: Production Detail ----------
    'clean' => [

        // Sumber: Tally Pro (tally_entries), per tanggal.
        'kw1'             => array_merge(range(1, 17), range(85, 91)),
        'kw2'             => range(18, 35),
        'griller_mix'     => [36],
        'bahan_boneless'  => [71, 96, 97],

        // Sumber: Produksi Fresh (produksi_fresh). Hanya qty (kg) yang
        // tercatat - jumlah ekor diketik manual.
        'griller_fresh'       => [72, 73, 78],

        // Bahan Parting: HANYA dari Tally Pro (ekor dan kg).
        // 37-45 Griller BB, 46 Griller BB Others Parting.
        'bahan_parting_thawing' => range(37, 46),

        // Sengaja kosong: Bahan Parting tidak lagi diambil dari Produksi
        // Fresh. Kunci ini masih dibaca controller, jadi jangan dihapus
        // sebelum controller diperbarui.
        'bahan_parting_fresh' => [],

        // "Hasil Marinasi" tidak punya produk di database -> selalu manual.
    ],

    // ---------- Halaman DIRTY: Yield by-product ----------
    // Dihitung terhadap Berat Bersih (kg netto LB pada tanggal yang sama).
    // Fresh dan Serah Terima dijumlahkan, lalu dirinci per sumber.
    'dirty_yield' => [
        'usus' => [
            'fresh'        => [77],
            'serah_terima' => [],
        ],
        'hati_jantung_ampela' => [
            'fresh'        => [74],
            'serah_terima' => [61, 63, 65, 66, 67, 68, 70, 79, 80, 81, 82],
        ],
        'kepala_leher' => [
            'fresh'        => [75],
            'serah_terima' => [64],
        ],
        'ceker' => [
            'fresh'        => [76],
            'serah_terima' => [62],
        ],
    ],

    // ---------- Dicatat saja: sengaja TIDAK dipetakan ----------
    // 59     YM Tunggir 1 Kg FZ (by-product tanpa baris di form)
    // 60     Maras 1 Kg FZ (by-product tanpa baris di form)
    // 47-58, 69, 83, 84  Parting jadi (bukan Bahan Parting)
    // 92-95  Bahan Parting Fresh (form hanya mengambil dari Tally Pro)
];