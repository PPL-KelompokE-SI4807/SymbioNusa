<?php

namespace App\Services\Impact;

use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use App\Models\Category;
use App\Models\ImpactLog;
use App\Models\PurchaseOrder;
use App\Models\ShipmentManifest;
use Brick\Math\BigDecimal;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderImpactRecorder
{
    public function __construct(private readonly ImpactCalculator $calculator) {}

    public function record(PurchaseOrder $purchaseOrder): ?ImpactLog
    {
        return DB::transaction(function () use ($purchaseOrder): ?ImpactLog {
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($purchaseOrder->id_purchase_order);

            if ($order->status !== OrderStatus::SELESAI) {
                return null;
            }

            $existing = $order->impactLogs()->first();

            if ($existing !== null) {
                return $existing;
            }

            $categoryId = $order->rfqContract?->listing?->categories_id_categories;
            $receipt = $this->latestArrivedShipment($order)?->goodsReceipt;

            if ($categoryId === null || $receipt === null || $order->jarak_km === null) {
                return $this->skip($order, 'Kategori, penerimaan, atau jarak pengiriman belum tersedia.');
            }

            // Kunci yang sama dipakai saat aktivasi, sehingga faktor dipilih dalam urutan transaksi yang konsisten.
            $category = Category::query()->lockForUpdate()->find($categoryId);
            $factor = $category?->impactFactors()->where('aktif', true)->orderByDesc('versi')->lockForUpdate()->first();

            if ($factor === null) {
                return $this->skip($order, 'Tidak ada versi faktor aktif untuk kategori ini.');
            }

            try {
                $impact = $this->calculator->calculate($factor, $receipt->berat_diterima_kg, $order->jarak_km, $order->harga_per_kg);
            } catch (DomainException $exception) {
                return $this->skip($order, $exception->getMessage());
            }

            if (! $this->fitsStorage($impact)) {
                return $this->skip($order, 'Hasil dampak melebihi kapasitas kolom penyimpanan.');
            }

            // Pada konflik unik PO, pertahankan semua nilai dari pencatatan pertama.
            ImpactLog::query()->upsert([
                $impact + [
                    'purchase_orders_id_purchase_order' => $order->id_purchase_order,
                    'versi_faktor' => $factor->versi,
                ],
            ], ['purchase_orders_id_purchase_order'], ['purchase_orders_id_purchase_order']);

            return $order->impactLogs()->lockForUpdate()->firstOrFail();
        }, attempts: 3);
    }

    private function latestArrivedShipment(PurchaseOrder $order): ?ShipmentManifest
    {
        return ShipmentManifest::query()
            ->where('purchase_orders_id_purchase_order', $order->id_purchase_order)
            ->where('status', ShipmentStatus::TIBA)
            ->whereHas('goodsReceipt')
            ->with('goodsReceipt')
            ->orderByDesc('id_shipment_manifest')
            ->first();
    }

    /**
     * @param  array<string, string>  $impact
     */
    private function fitsStorage(array $impact): bool
    {
        foreach ($impact as $field => $value) {
            $max = $field === 'tonase_ton' ? '9999999.999' : '9999999999.99';

            if (BigDecimal::of($value)->abs()->isGreaterThan($max)) {
                return false;
            }
        }

        return true;
    }

    private function skip(PurchaseOrder $order, string $reason): null
    {
        Log::notice('Dampak order belum tercatat.', [
            'id_purchase_order' => $order->id_purchase_order,
            'alasan' => $reason,
        ]);

        return null;
    }
}
