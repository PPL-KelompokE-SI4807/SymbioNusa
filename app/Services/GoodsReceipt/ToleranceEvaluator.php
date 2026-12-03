<?php

namespace App\Services\GoodsReceipt;

use App\Enums\AdjustmentStatus;
use App\Enums\DisputeStatus;
use App\Enums\DisputeType;
use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use App\Enums\ToleranceStatus;
use App\Models\Dispute;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\ShipmentManifest;
use App\Models\User;
use App\Services\Notification\NotificationService;
use App\Services\OrderStateMachine;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Evaluasi toleransi tonase dan kadar air pada penerimaan barang (PBI-12 / SYM-16).
 * Perubahan status order melalui OrderStateMachine; pembukaan sengketa otomatis ke tabel `disputes`.
 */
class ToleranceEvaluator
{
    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * Daftar pengiriman berstatus Tiba milik Buyer yang belum memiliki catatan penerimaan.
     *
     * @return Collection<int, ShipmentManifest>
     */
    public function eligibleShipments(User $buyer): Collection
    {
        return ShipmentManifest::query()
            ->where('status', ShipmentStatus::TIBA->value)
            ->doesntHave('goodsReceipt')
            ->whereHas('purchaseOrder', function (Builder $po) use ($buyer): void {
                $po->where('companies_id_buyer', $buyer->id_company)
                    ->whereIn('status', [OrderStatus::DALAM_PENGIRIMAN->value, OrderStatus::DITERIMA->value]);
            })
            ->with(['purchaseOrder.seller', 'purchaseOrder.rfqContract.listing.category'])
            ->orderByDesc('id_shipment_manifest')
            ->get();
    }

    public function maxTotalWeightKg(ShipmentManifest $shipment, PurchaseOrder $order): float
    {
        $shipped = (float) $shipment->berat_dikirim_kg;
        $tol = (float) $order->toleransi_persen;

        return round($shipped * (1 + ($tol / 100)), 2);
    }

    public function maxMoisturePercent(PurchaseOrder $order): ?float
    {
        if ($order->kadar_air_maks_persen === null) {
            return null;
        }

        return round((float) $order->kadar_air_maks_persen + (float) ($order->toleransi_kadar_air_poin ?? 0), 2);
    }

    /**
     * Evaluasi angka penerimaan terhadap parameter toleransi yang disalin pada PO.
     *
     * @return array{
     *   status_toleransi: ToleranceStatus,
     *   status_penyesuaian: AdjustmentStatus,
     *   selisih_persen: float,
     *   nilai_penyesuaian_rp: float,
     *   weight_ok: bool,
     *   moisture_ok: bool,
     *   dispute_type: ?DisputeType
     * }
     */
    public function evaluate(PurchaseOrder $order, float $acceptedKg, ?float $moisturePercent): array
    {
        $acceptedKg = round($acceptedKg, 2);
        $volumeKg = (float) $order->volume_kg;
        $minKg = $order->minVolumeKg();
        $maxKg = $order->maxVolumeKg();

        $weightOk = $acceptedKg >= $minKg && $acceptedKg <= $maxKg;

        $maxMoisture = $this->maxMoisturePercent($order);
        $moistureOk = $maxMoisture === null || ($moisturePercent !== null && round($moisturePercent, 2) <= $maxMoisture);

        $withinTolerance = $weightOk && $moistureOk;

        $rawDiffPct = $volumeKg > 0 ? round((($acceptedKg - $volumeKg) / $volumeKg) * 100, 2) : 0.0;
        $selisihPersen = max(-999.99, min(999.99, $rawDiffPct));

        $adjustmentRp = round(($acceptedKg - $volumeKg) * (float) $order->harga_per_kg, 2);
        if (abs($adjustmentRp) < 0.01) {
            $adjustmentRp = 0.0;
        }

        $statusToleransi = $withinTolerance ? ToleranceStatus::DALAM : ToleranceStatus::DI_LUAR;
        $statusPenyesuaian = match (true) {
            ! $withinTolerance => AdjustmentStatus::MENUNGGU,
            $adjustmentRp === 0.0 => AdjustmentStatus::TIDAK_ADA,
            default => AdjustmentStatus::MENUNGGU,
        };

        $disputeType = match (true) {
            ! $weightOk => DisputeType::SELISIH_TONASE,
            ! $moistureOk => DisputeType::KADAR_AIR,
            default => null,
        };

        return [
            'status_toleransi' => $statusToleransi,
            'status_penyesuaian' => $statusPenyesuaian,
            'selisih_persen' => $selisihPersen,
            'nilai_penyesuaian_rp' => $adjustmentRp,
            'weight_ok' => $weightOk,
            'moisture_ok' => $moistureOk,
            'dispute_type' => $disputeType,
        ];
    }

    /**
     * Catat penerimaan baru dan jalankan evaluasi toleransi serta transisi status order.
     *
     * @param  array<string, mixed>  $data
     */
    public function record(User $buyer, array $data): GoodsReceipt
    {
        return DB::transaction(function () use ($buyer, $data): GoodsReceipt {
            $shipment = ShipmentManifest::query()
                ->lockForUpdate()
                ->findOrFail((int) $data['shipments_manifests_id_shipment_manifest']);

            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($shipment->purchase_orders_id_purchase_order);

            $this->assertEligibleForCreate($shipment, $order, $buyer);

            $acceptedKg = round((float) $data['berat_diterima_kg'], 2);
            $rejectedKg = round((float) ($data['berat_ditolak_kg'] ?? 0), 2);
            $moisture = isset($data['kadar_air_persen']) && $data['kadar_air_persen'] !== ''
                ? round((float) $data['kadar_air_persen'], 2)
                : null;

            $this->assertInputRules($shipment, $order, $acceptedKg, $rejectedKg, $moisture);

            $eval = $this->evaluate($order, $acceptedKg, $moisture);

            $receipt = GoodsReceipt::create([
                'berat_diterima_kg' => $acceptedKg,
                'berat_ditolak_kg' => $rejectedKg,
                'kadar_air_persen' => $moisture,
                'selisih_persen' => $eval['selisih_persen'],
                'status_toleransi' => $eval['status_toleransi'],
                'nilai_penyesuaian_rp' => $eval['nilai_penyesuaian_rp'],
                'kondisi' => trim((string) $data['kondisi']),
                'catatan' => isset($data['catatan']) && trim((string) $data['catatan']) !== '' ? trim((string) $data['catatan']) : null,
                'waktu' => now(),
                'shipments_manifests_id_shipment_manifest' => $shipment->id_shipment_manifest,
                'status_penyesuaian' => $eval['status_penyesuaian'],
            ]);

            if ($eval['status_toleransi'] === ToleranceStatus::DALAM) {
                if ($order->status === OrderStatus::DALAM_PENGIRIMAN) {
                    OrderStateMachine::transition($order, OrderStatus::DITERIMA, $buyer, 'Barang diterima Buyer.');
                }

                OrderStateMachine::transition(
                    $order,
                    OrderStatus::SELESAI,
                    $buyer,
                    $this->completionNote($receipt, $eval)
                );

                // TODO(SYM-16): panggil ImpactCalculator setelah PBI-03 tersedia di staging.
                $this->notifyCompany($order->companies_id_seller, 'GOODS_RECEIPT_COMPLETED', [
                    'id_purchase_order' => $order->id_purchase_order,
                    'id_good_receipt' => $receipt->id_good_receipt,
                    'status_toleransi' => ToleranceStatus::DALAM->value,
                ]);
            } else {
                OrderStateMachine::transition(
                    $order,
                    OrderStatus::SENGKETA,
                    $buyer,
                    $this->disputeHistoryNote($receipt, $eval)
                );

                $dispute = Dispute::create([
                    'jenis' => $eval['dispute_type'] ?? DisputeType::SELISIH_TONASE,
                    'deskripsi' => $this->disputeDescription($shipment, $order, $receipt, $eval),
                    'status' => DisputeStatus::DIBUKA,
                    'purchase_orders_id_purchase_order' => $order->id_purchase_order,
                    'companies_id_company' => $order->companies_id_buyer,
                ]);

                $payload = [
                    'id_purchase_order' => $order->id_purchase_order,
                    'id_good_receipt' => $receipt->id_good_receipt,
                    'id_dispute' => $dispute->id_dispute,
                ];
                $this->notifyCompany($order->companies_id_seller, 'DISPUTE_OPENED', $payload);
                $this->notifyAdmins('DISPUTE_OPENED', $payload);
            }

            return $receipt;
        });
    }

    /**
     * Koreksi data penerimaan dalam jendela 24 jam selama belum ada putusan sengketa.
     *
     * @param  array<string, mixed>  $data
     */
    public function correct(GoodsReceipt $receipt, User $buyer, array $data): GoodsReceipt
    {
        return DB::transaction(function () use ($receipt, $buyer, $data): GoodsReceipt {
            $receipt = GoodsReceipt::query()
                ->lockForUpdate()
                ->findOrFail($receipt->id_good_receipt);

            $shipment = ShipmentManifest::query()
                ->lockForUpdate()
                ->findOrFail($receipt->shipments_manifests_id_shipment_manifest);

            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($shipment->purchase_orders_id_purchase_order);

            $this->assertEligibleForUpdate($receipt, $order, $buyer);

            $acceptedKg = round((float) $data['berat_diterima_kg'], 2);
            $rejectedKg = round((float) ($data['berat_ditolak_kg'] ?? 0), 2);
            $moisture = isset($data['kadar_air_persen']) && $data['kadar_air_persen'] !== ''
                ? round((float) $data['kadar_air_persen'], 2)
                : null;

            $this->assertInputRules($shipment, $order, $acceptedKg, $rejectedKg, $moisture);

            $eval = $this->evaluate($order, $acceptedKg, $moisture);

            if ($order->status === OrderStatus::SELESAI && $eval['status_toleransi'] === ToleranceStatus::DI_LUAR) {
                throw ValidationException::withMessages([
                    'berat_diterima_kg' => 'Order sudah berstatus Selesai dan tidak dapat diubah otomatis ke Sengketa lewat koreksi. Ajukan klaim melalui modul Sengketa.',
                ]);
            }

            $receipt->update([
                'berat_diterima_kg' => $acceptedKg,
                'berat_ditolak_kg' => $rejectedKg,
                'kadar_air_persen' => $moisture,
                'selisih_persen' => $eval['selisih_persen'],
                'status_toleransi' => $eval['status_toleransi'],
                'nilai_penyesuaian_rp' => $eval['nilai_penyesuaian_rp'],
                'kondisi' => trim((string) $data['kondisi']),
                'catatan' => isset($data['catatan']) && trim((string) $data['catatan']) !== '' ? trim((string) $data['catatan']) : null,
                'status_penyesuaian' => $eval['status_penyesuaian'],
            ]);

            if ($order->status === OrderStatus::SENGKETA && $eval['status_toleransi'] === ToleranceStatus::DALAM) {
                OrderStateMachine::transition(
                    $order,
                    OrderStatus::SELESAI,
                    $buyer,
                    'Koreksi penerimaan dalam 24 jam berada dalam toleransi.'
                );

                Dispute::query()
                    ->where('purchase_orders_id_purchase_order', $order->id_purchase_order)
                    ->where('status', DisputeStatus::DIBUKA->value)
                    ->whereNull('putusan')
                    ->update(['status' => DisputeStatus::DITARIK->value]);

                // TODO(SYM-16): panggil ImpactCalculator setelah PBI-03 tersedia di staging.
            } elseif ($order->status === OrderStatus::SENGKETA && $eval['status_toleransi'] === ToleranceStatus::DI_LUAR) {
                Dispute::query()
                    ->where('purchase_orders_id_purchase_order', $order->id_purchase_order)
                    ->where('status', DisputeStatus::DIBUKA->value)
                    ->whereNull('putusan')
                    ->update([
                        'jenis' => ($eval['dispute_type'] ?? DisputeType::SELISIH_TONASE)->value,
                        'deskripsi' => $this->disputeDescription($shipment, $order, $receipt, $eval),
                    ]);
            }

            return $receipt->fresh(['shipmentManifest.purchaseOrder']) ?? $receipt;
        });
    }

    private function assertEligibleForCreate(ShipmentManifest $shipment, PurchaseOrder $order, User $buyer): void
    {
        if ($buyer->activeRole() !== 'BUYER' || (int) $order->companies_id_buyer !== (int) $buyer->id_company) {
            throw ValidationException::withMessages(['shipments_manifests_id_shipment_manifest' => 'Pengiriman ini bukan untuk perusahaan Anda.']);
        }

        if ($shipment->status !== ShipmentStatus::TIBA) {
            throw ValidationException::withMessages(['shipments_manifests_id_shipment_manifest' => 'Penerimaan hanya dapat dicatat setelah pengiriman berstatus Tiba.']);
        }

        if (! in_array($order->status, [OrderStatus::DALAM_PENGIRIMAN, OrderStatus::DITERIMA], true)) {
            throw ValidationException::withMessages(['shipments_manifests_id_shipment_manifest' => 'Status order belum siap untuk pencatatan penerimaan.']);
        }

        if (GoodsReceipt::query()->where('shipments_manifests_id_shipment_manifest', $shipment->id_shipment_manifest)->exists()) {
            throw ValidationException::withMessages(['shipments_manifests_id_shipment_manifest' => 'Penerimaan untuk pengiriman ini sudah pernah dicatat.']);
        }
    }

    private function assertEligibleForUpdate(GoodsReceipt $receipt, PurchaseOrder $order, User $buyer): void
    {
        if ($buyer->activeRole() !== 'BUYER' || (int) $order->companies_id_buyer !== (int) $buyer->id_company) {
            throw ValidationException::withMessages(['berat_diterima_kg' => 'Penerimaan ini bukan milik perusahaan Anda.']);
        }

        if (! $receipt->isWithinCorrectionWindow()) {
            throw ValidationException::withMessages(['berat_diterima_kg' => 'Batas waktu koreksi penerimaan (24 jam) sudah berakhir.']);
        }

        $hasVerdict = Dispute::query()
            ->where('purchase_orders_id_purchase_order', $order->id_purchase_order)
            ->where(function (Builder $q): void {
                $q->whereNotNull('putusan')
                    ->orWhere('status', DisputeStatus::SELESAI->value);
            })
            ->exists();

        if ($hasVerdict) {
            throw ValidationException::withMessages(['berat_diterima_kg' => 'Koreksi tidak diizinkan karena sengketa sudah memiliki putusan Admin.']);
        }
    }

    private function assertInputRules(
        ShipmentManifest $shipment,
        PurchaseOrder $order,
        float $acceptedKg,
        float $rejectedKg,
        ?float $moisture
    ): void {
        if ($acceptedKg + $rejectedKg <= 0) {
            throw ValidationException::withMessages(['berat_diterima_kg' => 'Total berat diterima dan ditolak harus lebih dari 0 kg.']);
        }

        $maxTotal = $this->maxTotalWeightKg($shipment, $order);
        if (round($acceptedKg + $rejectedKg, 2) > $maxTotal) {
            throw ValidationException::withMessages([
                'berat_diterima_kg' => 'Jumlah berat diterima dan ditolak ('.Format::kg($acceptedKg + $rejectedKg).') melebihi batas berat dikirim ditambah toleransi ('.Format::kg($maxTotal).').',
            ]);
        }

        if ($order->kadar_air_maks_persen !== null && $moisture === null) {
            throw ValidationException::withMessages([
                'kadar_air_persen' => 'Kadar air terukur wajib diisi untuk kategori material ini.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $eval
     */
    private function completionNote(GoodsReceipt $receipt, array $eval): string
    {
        $adj = (float) $eval['nilai_penyesuaian_rp'];
        $adjLabel = $adj === 0.0 ? 'tanpa penyesuaian nilai' : 'penyesuaian '.Format::rupiah($adj);

        return 'Penerimaan '.Format::kg($receipt->berat_diterima_kg)." dalam toleransi ({$adjLabel}).";
    }

    /**
     * @param  array<string, mixed>  $eval
     */
    private function disputeHistoryNote(GoodsReceipt $receipt, array $eval): string
    {
        /** @var ?DisputeType $type */
        $type = $eval['dispute_type'];
        $label = $type?->label() ?? 'Ketidaksesuaian penerimaan';

        return "Penerimaan {$receipt->formattedNumber()} di luar toleransi ({$label}); tiket sengketa dibuka otomatis.";
    }

    /**
     * @param  array<string, mixed>  $eval
     */
    private function disputeDescription(
        ShipmentManifest $shipment,
        PurchaseOrder $order,
        GoodsReceipt $receipt,
        array $eval
    ): string {
        $parts = [
            "Sengketa otomatis dari penerimaan {$receipt->formattedNumber()} (manifes {$shipment->displayNumber()}, {$order->formattedNumber()}).",
        ];

        if (! $eval['weight_ok']) {
            $parts[] = 'Berat diterima '.Format::kg($receipt->berat_diterima_kg).' di luar rentang toleransi '.Format::kg($order->minVolumeKg()).'–'.Format::kg($order->maxVolumeKg()).'.';
        }

        if (! $eval['moisture_ok'] && $receipt->kadar_air_persen !== null) {
            $maxMoisture = $this->maxMoisturePercent($order);
            $parts[] = 'Kadar air terukur '.Format::number($receipt->kadar_air_persen, 2).'% melebihi batas toleransi '.Format::number($maxMoisture ?? 0, 2).'%.';
        }

        if ($receipt->catatan) {
            $parts[] = 'Catatan Buyer: '.$receipt->catatan;
        }

        return implode(' ', $parts);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function notifyCompany(int $companyId, string $jenis, array $payload): void
    {
        User::query()
            ->where('id_company', $companyId)
            ->pluck('id_user')
            ->each(fn (int $userId) => $this->notifications->send($userId, $jenis, $payload));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function notifyAdmins(string $jenis, array $payload): void
    {
        User::query()
            ->where('role', 'ADMIN')
            ->pluck('id_user')
            ->each(fn (int $userId) => $this->notifications->send($userId, $jenis, $payload));
    }
}
