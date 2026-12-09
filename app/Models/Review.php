<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $purchase_orders_id_purchase_order
 * @property int $companies_id_company
 * @property CarbonImmutable|null $dibuat_pada
 * @property CarbonImmutable|null $diubah_pada
 */
class Review extends Model
{
    /** @use HasFactory<ReviewFactory> */
    use HasFactory;

    protected $table = 'reviews';

    protected $primaryKey = 'id_review';

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'rating',
        'rating_mutu',
        'rating_ketepatan',
        'rating_komunikasi',
        'komentar',
        'dibuat_pada',
        'diubah_pada',
        'purchase_orders_id_purchase_order',
        'companies_id_company',
        'companies_id_target_company',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'rating_mutu' => 'integer',
            'rating_ketepatan' => 'integer',
            'rating_komunikasi' => 'integer',
            'dibuat_pada' => 'immutable_datetime',
            'diubah_pada' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<PurchaseOrder, $this> */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_orders_id_purchase_order', 'id_purchase_order');
    }

    /** @return BelongsTo<Company, $this> */
    public function authorCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'companies_id_company', 'id_company');
    }

    /** @return BelongsTo<Company, $this> */
    public function targetCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'companies_id_target_company', 'id_company');
    }
}
