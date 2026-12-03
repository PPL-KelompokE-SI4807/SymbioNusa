<?php

namespace App\Models;

use App\Enums\AdjustmentStatus;
use App\Enums\ToleranceStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penerimaan barang & evaluasi toleransi (PBI-12 / SYM-16). Kolom sesuai DDL tabel `goods_receipts`.
 *
 * @property int $id_good_receipt
 * @property string $berat_diterima_kg
 * @property string $berat_ditolak_kg
 * @property string|null $kadar_air_persen
 * @property string|null $selisih_persen
 * @property ToleranceStatus|null $status_toleransi
 * @property string|null $nilai_penyesuaian_rp
 * @property string|null $kondisi
 * @property string|null $catatan
 * @property CarbonInterface|null $waktu
 * @property int $shipments_manifests_id_shipment_manifest
 * @property AdjustmentStatus $status_penyesuaian
 * @property-read ShipmentManifest $shipmentManifest
 */
class GoodsReceipt extends Model
{
    use HasFactory;

    protected $table = 'goods_receipts';

    protected $primaryKey = 'id_good_receipt';

    public $timestamps = false;

    protected $fillable = [
        'berat_diterima_kg',
        'berat_ditolak_kg',
        'kadar_air_persen',
        'selisih_persen',
        'status_toleransi',
        'nilai_penyesuaian_rp',
        'kondisi',
        'catatan',
        'waktu',
        'shipments_manifests_id_shipment_manifest',
        'status_penyesuaian',
    ];

    protected function casts(): array
    {
        return [
            'berat_diterima_kg' => 'decimal:2',
            'berat_ditolak_kg' => 'decimal:2',
            'kadar_air_persen' => 'decimal:2',
            'selisih_persen' => 'decimal:2',
            'nilai_penyesuaian_rp' => 'decimal:2',
            'status_toleransi' => ToleranceStatus::class,
            'status_penyesuaian' => AdjustmentStatus::class,
            'waktu' => 'datetime',
            'shipments_manifests_id_shipment_manifest' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ShipmentManifest, $this>
     */
    public function shipmentManifest(): BelongsTo
    {
        return $this->belongsTo(ShipmentManifest::class, 'shipments_manifests_id_shipment_manifest', 'id_shipment_manifest');
    }

    public function formattedNumber(): string
    {
        return 'GR-'.str_pad((string) $this->id_good_receipt, 4, '0', STR_PAD_LEFT);
    }

    /** Koreksi hanya diizinkan dalam jendela 24 jam sejak pencatatan awal. */
    public function isWithinCorrectionWindow(): bool
    {
        if ($this->waktu === null) {
            return false;
        }

        $hours = (int) config('symbionusa.receipt_correction_window_hours', 24);

        return now()->lessThanOrEqualTo($this->waktu->copy()->addHours($hours));
    }

    public function correctionDeadline(): ?CarbonInterface
    {
        if ($this->waktu === null) {
            return null;
        }

        $hours = (int) config('symbionusa.receipt_correction_window_hours', 24);

        return $this->waktu->copy()->addHours($hours);
    }

    /**
     * Isolasi data per peran: Admin melihat semua; Buyer/Seller melihat penerimaan order perusahaannya.
     *
     * @param  Builder<GoodsReceipt>  $query
     * @return Builder<GoodsReceipt>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->activeRole()) {
            'ADMIN' => $query,
            'BUYER' => $query->whereHas('shipmentManifest.purchaseOrder', fn (Builder $po) => $po->where('companies_id_buyer', $user->id_company)),
            'SELLER' => $query->whereHas('shipmentManifest.purchaseOrder', fn (Builder $po) => $po->where('companies_id_seller', $user->id_company)),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
