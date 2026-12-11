<?php

namespace App\Services\Review;

use App\Models\Review;
use Illuminate\Support\Facades\DB;

class ReviewSubmissionGuard
{
    public const DUPLICATE_MESSAGE = 'Perusahaan Anda sudah mengirim ulasan untuk pesanan ini.';

    public function hasSubmitted(int $orderId, int $companyId): bool
    {
        $reviews = Review::query()
            ->where('purchase_orders_id_purchase_order', $orderId)
            ->where('companies_id_company', $companyId);

        return $reviews->exists() || DB::table('audit_logs')
            ->where('aksi', ReviewModerationService::ACTION_DELETE)
            ->where('auditable_type', $reviews->getModel()->getTable())
            ->where('nilai_lama->purchase_orders_id_purchase_order', (string) $orderId)
            ->where('nilai_lama->companies_id_company', (string) $companyId)
            ->exists();
    }
}
