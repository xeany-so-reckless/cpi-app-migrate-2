<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $system_phase = "Phase: 2026 Production Digitalization";
        $plant_name   = "PRODUCTION DEPARTMENT CPI - PLANT JOMBANG";
        $version      = "v1.5";

        $production_docs = [
            [
                "name" => "Laporan Produksi Harian",
                "icon" => "add_to_drive",
                "info" => "Upload Laporan harian Hasil Produksi Bersih Griller & Bahan Baku ke database",
                "url"  => "https://drive.google.com/drive/folders/1vSTNp6m7q3P13NRXWXVOvpjzNBsC2uF-",
            ],
            [
                "name" => "Tally Pro 2026",
                "icon" => "Docs",
                "info" => "Sistem input data tally harian otomatis berbasis web dan Excel VBA",
                "url"  => route('tally.login'),
            ],
            [
                "name" => "E-GMP",
                "icon" => "shield_lock",
                "info" => "Web GMP Patrol: Digitalisasi audit, pantau kepatuhan real-time, dan pelaporan instan",
                "url"  => "http://10.71.3.27/gmp-patrol/",
            ],
            // [
            //     "name" => "Man Power Produksi",
            //     "icon" => "Groups",
            //     "info" => "Data Absensi, borongan Harian & Bulanan tim Produksi",
            //     "url"  => "#",
            // ],
            [
                "name" => "Serah Terima Hasil Produksi",
                "icon" => "File_Copy",
                "info" => "Sistem web input Serah Terima Hasil Produksi dengan Tim Warehouse",
                "url"  => route('serahterima.login'),
            ],
            [
                "name" => "Dashboard Produksi Bulanan",
                "icon" => "monitoring",
                "info" => "Rekap Grafik Performa Produksi",
                "url"  => route('produksi-dashboard.index'),
            ],
            [
                "name" => "Production Insight",
                "icon" => "insights",
                "info" => "Alur end-to-end per PO ...",
                "url"  => route('insight.index'),
            ],
            // [
            //     "name" => "OEE",
            //     "icon" => "Add_Chart",
            //     "info" => "(Overall Equipment Effectiveness) Monitoring efektivitas Proses Produksi ",
            //     "url"  => null,
            // ],
            [
                "name" => "Report Harian Bahan Baku Live Birds",
                "icon" => "Assignment_Add",
                "info" => "Laporan Harian Kedatangan LB dari Berat Bersih, Counter LB, Ayam Mati, Susut Berat Bersih to DTA ",
                "url"  => route('lbreport.dashboard'),
            ],
            [
                "name" => "Riwayat Log Aktivitas",
                "icon" => "manage_history",
                "info" => "Log aktivitas seluruh sistem - Khusus Akses IT",
                "url"  => route('it.login'),
            ],
            [
                "name" => "Uniformity Live Birds",
                "icon" => "table_chart",
                "info" => "Sistem input Uniformity Harian, dan pelaporan data Hasil Uniformity tiap Bulan",
                "url"  => route('uniformity.index'),
            ],
                        [
                "name" => "PPIC",
                "icon" => "precision_manufacturing",
                "info" => "Sistem perencanaan, pengendalian, dan pelaporan produksi",
                "url"  => route('ppic.login'),
            ],
                        [
                "name" => "Produk Fresh",
                "icon" => "restaurant",
                "info" => "Sistem pengelolaan dan produksi produk fresh",
                "url"  => route('produksifresh.login'),
            ],

                        [
                "name" => "Warehouse",
                "icon" => "inventory_2",
                "info" => "Sistem pengelolaan stok dan aktivitas keluar masuk barang",
                "url"  => "http://10.60.22.31/warehouse",
            ],
                        [
                "name" => "WEB BACKUP",
                "icon" => "history",
                "info" => "Akses ke sistem web versi sebelumnya untuk kebutuhan backup dan referensi",
                "url"  => "http://10.60.22.31/web/",
            ],

            [
                "name" => "PGA",
                "icon" => "health_and_safety",
                "info" => "Dashboard PGA, inspeksi APAR, dan Buku Tamu",
                "url"  => route('pga.login'),
            ],

            [
                "name" => "Traceability",
                "icon" => "account_tree",
                "info" => "Lacak produk dari pengiriman sampai asal bahan baku",
                "url"  => route('traceability.index'),
            ],

            [
                "name" => "BPJ Online",
                "icon" => "assignment_turned_in",
                "info" => "Akses sistem BPJ Online",
                "url"  => "https://script.google.com/macros/s/AKfycbwGE3fQGuxMqvUP9jAmwuZTGR_iPyz6tgoj6cYAmd_AlrlA9bOAe7NCFKhF79xphwk-/exec",
            ],

        ];

        // Kalau url null berarti belum aktif -> jadi "#"
        foreach ($production_docs as &$doc) {
            if (empty($doc['url'])) {
                $doc['url'] = '#';
            }
        }

        return view('dashboard', compact('system_phase', 'plant_name', 'version', 'production_docs'));
    }
}