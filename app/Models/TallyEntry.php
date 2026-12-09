<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TallyEntry extends Model
{
    protected $fillable = [
        'submission_uuid',
        'baris_ke',
        'tanggal',
        'product_id',
        'kode',
        'nama_produk',
        'ekor',
        'berat',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal'  => 'date:Y-m-d',
            'baris_ke' => 'integer',
            'ekor'     => 'integer',
            'berat'    => 'decimal:1',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
