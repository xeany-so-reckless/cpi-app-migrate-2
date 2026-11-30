<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutboundShipmentCellBag extends Model
{
    /**
     * Detail 1 bag yang keluar dalam 1 shipment_cell. SATU BARIS = SATU BAG,
     * baik bag batch maupun bag "Stock Adjustment".
     *
     * batch_id + nomor_bag NULL kalau bag ini berasal dari stock
     * "Stock Adjustment" (stock tanpa identitas batch asli, dari hasil
     * upload Excel) - kg-nya diinput manual oleh Checker dan keterangan
     * diisi untuk menjaga jejak.
     *
     * produk_id - produk bag ini. Terutama diisi untuk bag Stock
     * Adjustment, supaya nama produknya tetap bisa ditampilkan di Riwayat
     * dan PDF Tally Loading. Untuk bag batch boleh NULL (produknya sudah
     * ada di batch).
     *
     * warna (BARU) - merah|biru|hijau|kuning untuk bag Stock Adjustment.
     * NULL untuk bag batch (warnanya dari tanggal produksi batch) dan untuk
     * bag Stock Adjustment tanpa data warna.
     *
     * PENTING: baris di tabel ini JUGA berfungsi sebagai penanda bag yang
     * sudah keluar:
     * - bag batch: dipakai Cell::daftarBagFisik() untuk exclude bag itu
     *   dari daftar centang Outbound berikutnya;
     * - bag Stock Adjustment: jumlah baris, warna, dan kg-nya dipakai
     *   Cell::saldoGeneric() untuk menghitung sisa stock.
     */
    protected $fillable = [
        'outbound_shipment_cell_id',
        'batch_id',
        'nomor_bag',
        'kg',
        'kode_produksi',
        'produk_id',
        'keterangan',
        'warna',
    ];

    public function shipmentCell(): BelongsTo
    {
        return $this->belongsTo(OutboundShipmentCell::class, 'outbound_shipment_cell_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(SerahTerimaBatch::class, 'batch_id');
    }

    /**
     * Produk yang tersimpan langsung di bag ini (dipakai untuk bag Stock
     * Adjustment yang tidak punya batch).
     */
    public function produk(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'produk_id');
    }

    /**
     * True kalau bag ini asalnya dari batch asli (punya identitas),
     * false kalau dari stock "Stock Adjustment".
     */
    public function isFromBatch(): bool
    {
        return ! is_null($this->batch_id) && ! is_null($this->nomor_bag);
    }
}