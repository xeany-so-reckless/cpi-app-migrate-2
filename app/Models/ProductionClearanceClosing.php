<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Riwayat closing Production Clearance Record. APPEND-ONLY:
 * baris tidak boleh dihapus, dan satu-satunya kolom yang boleh berubah
 * setelah dibuat adalah `dibatalkan_pada` (saat form dibuka kembali).
 * Ini menjaga riwayat tetap bisa dipercaya sebagai catatan audit.
 */
class ProductionClearanceClosing extends Model
{
    public const TAHAP_DIRTY = 'dirty';
    public const TAHAP_CLEAN = 'clean';
    public const TAHAP_SPV = 'spv';

    public const AKSI_CLOSING = 'closing';
    public const AKSI_BUKA_KEMBALI = 'buka_kembali';

    protected $fillable = [
        'production_clearance_id',
        'tahap',
        'aksi',
        'user_id',
        'employee_code',
        'nama',
        'role',
        'alasan',
        'qr_payload',
        'dibatalkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'dibatalkan_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (ProductionClearanceClosing $closing) {
            $berubah = array_diff(array_keys($closing->getDirty()), ['dibatalkan_pada', 'updated_at']);

            if ($berubah !== []) {
                throw new LogicException('Riwayat closing tidak boleh diubah, hanya boleh dibatalkan.');
            }
        });

        static::deleting(function () {
            throw new LogicException('Riwayat closing tidak boleh dihapus.');
        });
    }

    public function clearance(): BelongsTo
    {
        return $this->belongsTo(ProductionClearance::class, 'production_clearance_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Closing yang masih berlaku (bukan pembukaan kembali, belum dibatalkan).
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aksi', self::AKSI_CLOSING)->whereNull('dibatalkan_pada');
    }

    public function getLabelTahapAttribute(): string
    {
        return match ($this->tahap) {
            self::TAHAP_DIRTY => 'Foreman Dirty',
            self::TAHAP_CLEAN => 'Foreman Clean',
            self::TAHAP_SPV   => 'Production SPV',
            default           => (string) $this->tahap,
        };
    }
}
