<?php

namespace App\Models;

use App\Enums\DisputeStatus;
use App\Enums\DisputeType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Sengketa & Klaim Ketidaksesuaian (PBI-12 / PBI-13). Kolom sesuai DDL tabel `disputes`.
 *
 * @property int $id_dispute
 * @property DisputeType $jenis
 * @property string|null $deskripsi
 * @property string|null $bukti_url
 * @property DisputeStatus $status
 * @property string|null $putusan
 * @property int $purchase_orders_id_purchase_order
 * @property int $companies_id_company
 * @property-read PurchaseOrder $purchaseOrder
 * @property-read Company $company
 */
class Dispute extends Model
{
    use HasFactory;

    protected $table = 'disputes';

    protected $primaryKey = 'id_dispute';

    public $timestamps = false;

    protected $fillable = [
        'id_dispute',
        'jenis',
        'deskripsi',
        'bukti_url',
        'status',
        'putusan',
        'purchase_orders_id_purchase_order',
        'companies_id_company',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => DisputeType::class,
            'status' => DisputeStatus::class,
            'purchase_orders_id_purchase_order' => 'integer',
            'companies_id_company' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PurchaseOrder, $this>
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_orders_id_purchase_order', 'id_purchase_order');
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'companies_id_company', 'id_company');
    }

    public function formattedNumber(): string
    {
        return 'DSP-'.str_pad((string) $this->id_dispute, 4, '0', STR_PAD_LEFT);
    }

    public function isActive(): bool
    {
        return in_array($this->status, [DisputeStatus::DIBUKA, DisputeStatus::DIPROSES], true);
    }

    public function evidenceFileName(): string
    {
        return $this->bukti_url ? basename($this->bukti_url) : 'bukti-sengketa';
    }

    /** Menandakan apakah pihak lawan sudah mengirim tanggapan atas tiket ini. */
    public function hasResponse(): bool
    {
        return DB::table('audit_logs')
            ->where('auditable_type', 'disputes')
            ->where('auditable_id', $this->id_dispute)
            ->where('aksi', 'dispute.responded')
            ->exists();
    }

    /**
     * Isolasi data per peran: Admin melihat semua; Buyer/Seller melihat sengketa order perusahaannya.
     *
     * @param  Builder<Dispute>  $query
     * @return Builder<Dispute>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->activeRole()) {
            'ADMIN' => $query,
            'BUYER' => $query->whereHas('purchaseOrder', fn (Builder $po) => $po->where('companies_id_buyer', $user->id_company)),
            'SELLER' => $query->whereHas('purchaseOrder', fn (Builder $po) => $po->where('companies_id_seller', $user->id_company)),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
