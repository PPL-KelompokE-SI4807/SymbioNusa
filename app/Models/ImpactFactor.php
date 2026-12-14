<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ImpactFactorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id_impact_factor
 * @property int $categories_id_categories
 * @property string|null $ef_buang
 * @property string|null $ef_virgin
 * @property string|null $ef_proses
 * @property string|null $ef_trans
 * @property string|null $substitution_rate
 * @property string|null $harga_virgin_ref
 * @property string|null $biaya_buang_ref
 * @property int $versi
 * @property CarbonInterface|null $berlaku_dari
 * @property bool $aktif
 */
class ImpactFactor extends Model
{
    /** @use HasFactory<ImpactFactorFactory> */
    use HasFactory;

    protected $table = 'impact_factors';

    protected $primaryKey = 'id_impact_factor';

    public $timestamps = false;

    protected $fillable = [
        'id_impact_factor',
        'ef_buang',
        'ef_virgin',
        'ef_proses',
        'ef_trans',
        'substitution_rate',
        'harga_virgin_ref',
        'biaya_buang_ref',
        'versi',
        'berlaku_dari',
        'aktif',
        'categories_id_categories',
    ];

    protected function casts(): array
    {
        return [
            'ef_buang' => 'decimal:4',
            'ef_virgin' => 'decimal:4',
            'ef_proses' => 'decimal:4',
            'ef_trans' => 'decimal:4',
            'substitution_rate' => 'decimal:2',
            'harga_virgin_ref' => 'decimal:2',
            'biaya_buang_ref' => 'decimal:2',
            'versi' => 'integer',
            'berlaku_dari' => 'date',
            'aktif' => 'boolean',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'categories_id_categories', 'id_categories');
    }
}
