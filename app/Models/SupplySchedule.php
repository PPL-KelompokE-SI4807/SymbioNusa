<?php

namespace App\Models;

use App\Enums\SupplyFrequency;
use App\Enums\SupplyScheduleStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Model jadwal pasokan berkala per listing (PBI-10 / SYM-14).
 *
 * @property int $id_supply_schedule
 * @property SupplyFrequency|null $frekuensi
 * @property float|null $volume_per_periode_kg
 * @property Carbon|null $mulai
 * @property Carbon|null $selesai
 * @property int $listings_id_listings
 * @property SupplyScheduleStatus $status
 * @property-read Listing|null $listing
 */
class SupplySchedule extends Model
{
    use HasFactory;

    protected $table = 'supply_schedules';

    protected $primaryKey = 'id_supply_schedule';

    public $timestamps = false;

    protected $fillable = [
        'frekuensi',
        'volume_per_periode_kg',
        'mulai',
        'selesai',
        'listings_id_listings',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'frekuensi' => SupplyFrequency::class,
            'volume_per_periode_kg' => 'decimal:2',
            'mulai' => 'date',
            'selesai' => 'date',
            'listings_id_listings' => 'integer',
            'status' => SupplyScheduleStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Listing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listings_id_listings', 'id_listings');
    }

    public function isActive(): bool
    {
        return $this->status === SupplyScheduleStatus::AKTIF;
    }

    public function canBeModified(): bool
    {
        return $this->isActive() && $this->listing !== null && $this->listing->status !== 'DIARSIPKAN';
    }

    /**
     * @param  Builder<SupplySchedule>  $query
     * @return Builder<SupplySchedule>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', SupplyScheduleStatus::AKTIF->value);
    }

    /**
     * Jadwal berstatus AKTIF yang belum melewati tanggal selesai (zona Asia/Jakarta).
     *
     * @param  Builder<SupplySchedule>  $query
     * @return Builder<SupplySchedule>
     */
    public function scopeActiveNotExpired(Builder $query, ?Carbon $referenceDate = null): Builder
    {
        $today = ($referenceDate ?? Carbon::today('Asia/Jakarta'))->toDateString();

        return $query->active()
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('selesai')->orWhereDate('selesai', '>=', $today);
            });
    }

    /**
     * @param  Builder<SupplySchedule>  $query
     * @return Builder<SupplySchedule>
     */
    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->whereHas('listing', fn (Builder $q) => $q->where('companies_id_company', $companyId));
    }
}
