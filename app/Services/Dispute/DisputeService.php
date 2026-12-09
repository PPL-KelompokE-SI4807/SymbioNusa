<?php

namespace App\Services\Dispute;

use App\Enums\AdjustmentStatus;
use App\Enums\DisputeStatus;
use App\Enums\DisputeType;
use App\Enums\OrderStatus;
use App\Enums\ToleranceStatus;
use App\Models\Dispute;
use App\Models\GoodsReceipt;
use App\Models\Listing;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Notification\NotificationService;
use App\Services\OrderStateMachine;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Layanan PBI-13 (SYM-17) Sengketa & Klaim Ketidaksesuaian:
 * pembukaan tiket manual, tanggapan pihak lawan di audit_logs, penarikan tiket pelapor,
 * dan putusan Admin beserta transisi OrderStateMachine dan pemulihan stok bila dibatalkan.
 */
class DisputeService
{
    public const DISK = 'local';

    public const DECISION_ADJUSTMENT = 'PENYESUAIAN_HARGA';

    public const DECISION_REPLACEMENT = 'PENGGANTIAN_BARANG';

    public const DECISION_CANCELLATION = 'PEMBATALAN_TRANSAKSI';

    /** @var list<string> */
    public const DECISIONS = [
        self::DECISION_ADJUSTMENT,
        self::DECISION_REPLACEMENT,
        self::DECISION_CANCELLATION,
    ];

    /** @var array<string, string> */
    public const DECISION_LABELS = [
        self::DECISION_ADJUSTMENT => 'Penyesuaian harga',
        self::DECISION_REPLACEMENT => 'Penggantian barang',
        self::DECISION_CANCELLATION => 'Pembatalan transaksi',
    ];

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * Daftar Purchase Order milik perusahaan pengguna yang memenuhi syarat pembukaan tiket sengketa manual.
     *
     * @return Collection<int, PurchaseOrder>
     */
    public function eligibleOrders(User $user): Collection
    {
        $role = $user->activeRole();
        if (! in_array($role, ['BUYER', 'SELLER'], true) || $user->id_company === null) {
            return new Collection;
        }

        $column = $role === 'BUYER' ? 'companies_id_buyer' : 'companies_id_seller';

        $orders = PurchaseOrder::query()
            ->where($column, $user->id_company)
            ->whereDoesntHave('disputes', fn (Builder $q) => $q->whereIn('status', [
                DisputeStatus::DIBUKA->value,
                DisputeStatus::DIPROSES->value,
            ]))
            ->whereIn('status', [
                OrderStatus::DIKONFIRMASI->value,
                OrderStatus::INSPEKSI->value,
                OrderStatus::LOLOS_INSPEKSI->value,
                OrderStatus::GAGAL_INSPEKSI->value,
                OrderStatus::INVOICED->value,
                OrderStatus::DIBAYAR->value,
                OrderStatus::DALAM_PENGIRIMAN->value,
                OrderStatus::DITERIMA->value,
                OrderStatus::SELESAI->value,
            ])
            ->with(['buyer', 'seller', 'rfqContract.listing'])
            ->orderByDesc('id_purchase_order')
            ->get();

        return $orders->filter(fn (PurchaseOrder $order): bool => $this->isOrderEligibleForClaim($order))->values();
    }

    public function isOrderEligibleForClaim(PurchaseOrder $order): bool
    {
        if ($order->disputes()->whereIn('status', [DisputeStatus::DIBUKA->value, DisputeStatus::DIPROSES->value])->exists()) {
            return false;
        }

        $limitDays = (int) config('symbionusa.dispute_report_limit_days', 3);
        $receipt = $this->latestReceipt($order);

        if ($order->status === OrderStatus::SELESAI) {
            return $receipt !== null
                && $receipt->waktu !== null
                && now()->lessThanOrEqualTo($receipt->waktu->copy()->addDays($limitDays));
        }

        if (! OrderStateMachine::canTransition($order->status, OrderStatus::SENGKETA)) {
            return false;
        }

        if ($receipt !== null && $receipt->waktu !== null) {
            return now()->lessThanOrEqualTo($receipt->waktu->copy()->addDays($limitDays));
        }

        return true;
    }

    /**
     * Buka tiket sengketa baru oleh Buyer atau Seller yang terlibat dalam PO.
     *
     * @param  array<string, mixed>  $data
     */
    public function open(User $actor, array $data, ?UploadedFile $evidence = null, ?string $ip = null): Dispute
    {
        return DB::transaction(function () use ($actor, $data, $evidence, $ip): Dispute {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail((int) $data['purchase_orders_id_purchase_order']);

            $this->assertCanOpenForOrder($actor, $order);

            $evidencePath = $evidence !== null
                ? $evidence->store("disputes/{$order->id_purchase_order}", self::DISK)
                : null;

            $dispute = Dispute::create([
                'jenis' => DisputeType::from((string) $data['jenis']),
                'deskripsi' => trim((string) $data['deskripsi']),
                'bukti_url' => $evidencePath ?: null,
                'status' => DisputeStatus::DIBUKA,
                'putusan' => null,
                'purchase_orders_id_purchase_order' => $order->id_purchase_order,
                'companies_id_company' => (int) $actor->id_company,
            ]);

            if ($order->status !== OrderStatus::SELESAI) {
                OrderStateMachine::transition(
                    $order,
                    OrderStatus::SENGKETA,
                    $actor,
                    "Tiket sengketa {$dispute->formattedNumber()} dibuka ({$dispute->jenis->label()})."
                );
            }

            $this->recordAudit('dispute.opened', $dispute, null, [
                'jenis' => $dispute->jenis->value,
                'deskripsi' => $dispute->deskripsi,
                'bukti_url' => $dispute->bukti_url,
                'company_id' => $actor->id_company,
                'company_nama' => $actor->company?->nama,
                'actor_nama' => $actor->nama,
            ], $actor, $ip);

            $counterCompanyId = (int) $actor->id_company === (int) $order->companies_id_buyer
                ? (int) $order->companies_id_seller
                : (int) $order->companies_id_buyer;

            $payload = [
                'id_purchase_order' => $order->id_purchase_order,
                'id_dispute' => $dispute->id_dispute,
                'jenis' => $dispute->jenis->value,
            ];
            $this->notifyCompany($counterCompanyId, 'DISPUTE_OPENED', $payload);
            $this->notifyAdmins('DISPUTE_OPENED', $payload);

            return $dispute->fresh(['purchaseOrder', 'company']) ?? $dispute;
        });
    }

    /**
     * Tanggapan pihak lawan terhadap tiket sengketa aktif; tanggapan pertama memindahkan status ke DIPROSES.
     */
    public function respond(Dispute $dispute, User $actor, string $message, ?UploadedFile $evidence = null, ?string $ip = null): Dispute
    {
        return DB::transaction(function () use ($dispute, $actor, $message, $evidence, $ip): Dispute {
            $locked = Dispute::query()->lockForUpdate()->findOrFail($dispute->id_dispute);
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($locked->purchase_orders_id_purchase_order);

            if (! $locked->isActive()) {
                throw ValidationException::withMessages([
                    'tanggapan' => 'Tiket sengketa sudah ditutup dan tidak dapat ditanggapi lagi.',
                ]);
            }

            if ((int) $actor->id_company === (int) $locked->companies_id_company) {
                throw ValidationException::withMessages([
                    'tanggapan' => 'Hanya pihak lawan dalam transaksi yang dapat mengirim tanggapan.',
                ]);
            }

            $evidencePath = $evidence !== null
                ? $evidence->store("disputes/{$order->id_purchase_order}/responses", self::DISK)
                : null;

            $previousStatus = $locked->status->value;
            if ($locked->status === DisputeStatus::DIBUKA) {
                $locked->update(['status' => DisputeStatus::DIPROSES]);
            }

            $this->recordAudit('dispute.responded', $locked, ['status' => $previousStatus], [
                'status' => $locked->status->value,
                'company_id' => $actor->id_company,
                'company_nama' => $actor->company?->nama,
                'actor_nama' => $actor->nama,
                'role' => $actor->activeRole(),
                'pesan' => trim($message),
                'bukti_url' => $evidencePath ?: null,
                'waktu' => now()->toIso8601String(),
            ], $actor, $ip);

            $payload = [
                'id_purchase_order' => $order->id_purchase_order,
                'id_dispute' => $locked->id_dispute,
            ];
            $this->notifyCompany((int) $locked->companies_id_company, 'DISPUTE_RESPONDED', $payload);
            $this->notifyAdmins('DISPUTE_RESPONDED', $payload);

            return $locked->fresh(['purchaseOrder', 'company']) ?? $locked;
        });
    }

    /**
     * Penarikan tiket oleh pelapor sebelum ditanggapi pihak lawan dan sebelum ada putusan Admin.
     */
    public function withdraw(Dispute $dispute, User $actor, ?string $ip = null): Dispute
    {
        return DB::transaction(function () use ($dispute, $actor, $ip): Dispute {
            $locked = Dispute::query()->lockForUpdate()->findOrFail($dispute->id_dispute);
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($locked->purchase_orders_id_purchase_order);

            if ((int) $actor->id_company !== (int) $locked->companies_id_company) {
                throw ValidationException::withMessages([
                    'dispute' => 'Hanya pelapor yang berhak menarik tiket sengketa ini.',
                ]);
            }

            if ($locked->status !== DisputeStatus::DIBUKA || $locked->putusan !== null || $locked->hasResponse()) {
                throw ValidationException::withMessages([
                    'dispute' => 'Tiket tidak dapat ditarik karena sudah ditanggapi atau diputus.',
                ]);
            }

            $receipt = $this->latestReceipt($order);
            if ($receipt !== null && $receipt->status_toleransi === ToleranceStatus::DI_LUAR) {
                throw ValidationException::withMessages([
                    'dispute' => 'Tiket sengketa otomatis dari penerimaan di luar toleransi hanya dapat ditarik melalui koreksi penerimaan 24 jam atau menunggu putusan Admin.',
                ]);
            }

            $locked->update(['status' => DisputeStatus::DITARIK]);

            if ($order->status === OrderStatus::SENGKETA) {
                OrderStateMachine::transition(
                    $order,
                    OrderStatus::SELESAI,
                    $actor,
                    "Tiket sengketa {$locked->formattedNumber()} ditarik oleh pelapor."
                );
            }

            $this->recordAudit('dispute.withdrawn', $locked, ['status' => DisputeStatus::DIBUKA->value], [
                'status' => DisputeStatus::DITARIK->value,
                'actor_nama' => $actor->nama,
            ], $actor, $ip);

            $counterCompanyId = (int) $locked->companies_id_company === (int) $order->companies_id_buyer
                ? (int) $order->companies_id_seller
                : (int) $order->companies_id_buyer;

            $payload = [
                'id_purchase_order' => $order->id_purchase_order,
                'id_dispute' => $locked->id_dispute,
            ];
            $this->notifyCompany($counterCompanyId, 'DISPUTE_WITHDRAWN', $payload);
            $this->notifyAdmins('DISPUTE_WITHDRAWN', $payload);

            return $locked->fresh(['purchaseOrder', 'company']) ?? $locked;
        });
    }

    /**
     * Penetapan putusan akhir oleh Admin (Penyesuaian harga, Penggantian barang, atau Pembatalan transaksi).
     *
     * @param  array<string, mixed>  $data
     */
    public function resolve(Dispute $dispute, User $actor, array $data, ?string $ip = null): Dispute
    {
        return DB::transaction(function () use ($dispute, $actor, $data, $ip): Dispute {
            $locked = Dispute::query()->lockForUpdate()->findOrFail($dispute->id_dispute);
            $order = PurchaseOrder::query()
                ->with('rfqContract')
                ->lockForUpdate()
                ->findOrFail($locked->purchase_orders_id_purchase_order);

            if ($actor->activeRole() !== 'ADMIN') {
                throw ValidationException::withMessages([
                    'keputusan' => 'Hanya Admin yang dapat menetapkan putusan sengketa.',
                ]);
            }

            if (! $locked->isActive()) {
                throw ValidationException::withMessages([
                    'keputusan' => 'Tiket sengketa ini sudah memiliki status akhir.',
                ]);
            }

            $decision = (string) $data['keputusan'];
            if (! in_array($decision, self::DECISIONS, true)) {
                throw ValidationException::withMessages([
                    'keputusan' => 'Jenis putusan tidak valid.',
                ]);
            }

            if ($decision === self::DECISION_CANCELLATION && $order->status === OrderStatus::SELESAI) {
                throw ValidationException::withMessages([
                    'keputusan' => 'Order yang sudah Selesai tidak dapat dibatalkan; pilih Penyesuaian harga atau Penggantian barang.',
                ]);
            }

            $nominal = isset($data['nilai_penyesuaian_rp']) && $data['nilai_penyesuaian_rp'] !== ''
                ? round((float) $data['nilai_penyesuaian_rp'], 2)
                : null;
            $reason = trim((string) $data['dasar_putusan']);
            $decisionLabel = self::DECISION_LABELS[$decision];
            $amountSuffix = $nominal !== null ? ' ('.Format::rupiah($nominal).')' : '';
            $verdictText = mb_substr("{$decisionLabel}{$amountSuffix}: {$reason}", 0, 512);

            $previousStatus = $locked->status->value;
            $locked->update([
                'status' => DisputeStatus::SELESAI,
                'putusan' => $verdictText,
            ]);

            if ($decision === self::DECISION_CANCELLATION) {
                $listingId = $order->rfqContract?->listings_id_listings;
                if ($listingId) {
                    $listing = Listing::query()->where('id_listings', $listingId)->lockForUpdate()->first();
                    if ($listing) {
                        $listing->stok_kg = round((float) $listing->stok_kg + (float) $order->volume_kg, 2);
                        $listing->save();
                    }
                }

                if ($order->status === OrderStatus::SENGKETA) {
                    OrderStateMachine::transition(
                        $order,
                        OrderStatus::DIBATALKAN,
                        $actor,
                        "Putusan sengketa {$locked->formattedNumber()}: Pembatalan transaksi. Stok ".Format::kg($order->volume_kg).' dikembalikan.'
                    );
                }
            } else {
                if ($order->status === OrderStatus::SENGKETA) {
                    OrderStateMachine::transition(
                        $order,
                        OrderStatus::SELESAI,
                        $actor,
                        "Putusan sengketa {$locked->formattedNumber()}: {$decisionLabel}{$amountSuffix}."
                    );
                }

                $receipt = $this->latestReceipt($order);
                if ($receipt !== null) {
                    $receiptUpdates = ['status_penyesuaian' => AdjustmentStatus::SELESAI];
                    if ($decision === self::DECISION_ADJUSTMENT && $nominal !== null) {
                        $receiptUpdates['nilai_penyesuaian_rp'] = $nominal;
                    }
                    $receipt->update($receiptUpdates);
                }

                // TODO(SYM-17): panggil ImpactCalculator setelah PBI-03 tersedia di staging.
            }

            $this->recordAudit('dispute.resolved', $locked, ['status' => $previousStatus], [
                'status' => DisputeStatus::SELESAI->value,
                'keputusan' => $decision,
                'nilai_penyesuaian_rp' => $nominal,
                'dasar_putusan' => $reason,
                'putusan' => $verdictText,
                'actor_nama' => $actor->nama,
            ], $actor, $ip);

            $payload = [
                'id_purchase_order' => $order->id_purchase_order,
                'id_dispute' => $locked->id_dispute,
                'keputusan' => $decision,
            ];
            $this->notifyCompany((int) $order->companies_id_buyer, 'DISPUTE_RESOLVED', $payload);
            $this->notifyCompany((int) $order->companies_id_seller, 'DISPUTE_RESOLVED', $payload);

            return $locked->fresh(['purchaseOrder', 'company']) ?? $locked;
        });
    }

    /**
     * Daftar tanggapan pihak lawan dari tabel `audit_logs` untuk tiket tertentu.
     *
     * @return list<array{id: int, company_nama: string, actor_nama: string, role: ?string, pesan: string, bukti_url: ?string, bukti_nama: ?string, waktu: string}>
     */
    public function responsesFor(Dispute $dispute): array
    {
        $rows = DB::table('audit_logs')
            ->where('auditable_type', 'disputes')
            ->where('auditable_id', $dispute->id_dispute)
            ->where('aksi', 'dispute.responded')
            ->orderBy('id_audit_log')
            ->get();

        $items = [];
        foreach ($rows as $row) {
            $data = json_decode((string) ($row->nilai_baru ?? '{}'), true);
            if (! is_array($data)) {
                continue;
            }
            $buktiUrl = isset($data['bukti_url']) && is_string($data['bukti_url']) && $data['bukti_url'] !== '' ? $data['bukti_url'] : null;
            $items[] = [
                'id' => (int) $row->id_audit_log,
                'company_nama' => (string) ($data['company_nama'] ?? 'Mitra'),
                'actor_nama' => (string) ($data['actor_nama'] ?? 'Pengguna'),
                'role' => isset($data['role']) ? (string) $data['role'] : null,
                'pesan' => (string) ($data['pesan'] ?? ''),
                'bukti_url' => $buktiUrl,
                'bukti_nama' => $buktiUrl ? basename($buktiUrl) : null,
                'waktu' => (string) ($data['waktu'] ?? (string) $row->waktu),
            ];
        }

        return $items;
    }

    /**
     * Informasi putusan terstruktur terbaru dari `audit_logs` bila ada.
     *
     * @return array{keputusan: ?string, nilai_penyesuaian_rp: ?float, dasar_putusan: ?string, actor_nama: ?string, waktu: ?string}|null
     */
    public function resolutionDetail(Dispute $dispute): ?array
    {
        $row = DB::table('audit_logs')
            ->where('auditable_type', 'disputes')
            ->where('auditable_id', $dispute->id_dispute)
            ->where('aksi', 'dispute.resolved')
            ->orderByDesc('id_audit_log')
            ->first();

        if (! $row) {
            return null;
        }

        $data = json_decode((string) ($row->nilai_baru ?? '{}'), true);
        if (! is_array($data)) {
            return null;
        }

        return [
            'keputusan' => isset($data['keputusan']) ? (string) $data['keputusan'] : null,
            'nilai_penyesuaian_rp' => isset($data['nilai_penyesuaian_rp']) && is_numeric($data['nilai_penyesuaian_rp'])
                ? (float) $data['nilai_penyesuaian_rp']
                : null,
            'dasar_putusan' => isset($data['dasar_putusan']) ? (string) $data['dasar_putusan'] : null,
            'actor_nama' => isset($data['actor_nama']) ? (string) $data['actor_nama'] : null,
            'waktu' => $row->waktu ? (string) $row->waktu : null,
        ];
    }

    /**
     * Ambil path berkas bukti tanggapan dari `audit_logs` untuk diunduh secara terotorisasi.
     *
     * @return array{path: string, name: string}|null
     */
    public function responseAttachment(Dispute $dispute, int $auditLogId): ?array
    {
        $row = DB::table('audit_logs')
            ->where('id_audit_log', $auditLogId)
            ->where('auditable_type', 'disputes')
            ->where('auditable_id', $dispute->id_dispute)
            ->where('aksi', 'dispute.responded')
            ->first();

        if (! $row) {
            return null;
        }

        $data = json_decode((string) ($row->nilai_baru ?? '{}'), true);
        if (! is_array($data) || empty($data['bukti_url']) || ! is_string($data['bukti_url'])) {
            return null;
        }

        return [
            'path' => $data['bukti_url'],
            'name' => basename($data['bukti_url']),
        ];
    }

    public function latestReceipt(PurchaseOrder $order): ?GoodsReceipt
    {
        return GoodsReceipt::query()
            ->whereHas('shipmentManifest', fn (Builder $q) => $q->where('purchase_orders_id_purchase_order', $order->id_purchase_order))
            ->orderByDesc('id_good_receipt')
            ->first();
    }

    private function assertCanOpenForOrder(User $actor, PurchaseOrder $order): void
    {
        $role = $actor->activeRole();
        $isParticipant = match ($role) {
            'BUYER' => (int) $actor->id_company === (int) $order->companies_id_buyer,
            'SELLER' => (int) $actor->id_company === (int) $order->companies_id_seller,
            default => false,
        };

        if (! $isParticipant) {
            throw ValidationException::withMessages([
                'purchase_orders_id_purchase_order' => 'Purchase Order ini bukan milik perusahaan Anda.',
            ]);
        }

        $hasActive = $order->disputes()
            ->whereIn('status', [DisputeStatus::DIBUKA->value, DisputeStatus::DIPROSES->value])
            ->exists();

        if ($hasActive) {
            throw ValidationException::withMessages([
                'purchase_orders_id_purchase_order' => 'Purchase Order ini sudah memiliki tiket sengketa yang masih aktif.',
            ]);
        }

        $limitDays = (int) config('symbionusa.dispute_report_limit_days', 3);
        $receipt = $this->latestReceipt($order);

        if ($order->status === OrderStatus::SELESAI) {
            if ($receipt === null || $receipt->waktu === null) {
                throw ValidationException::withMessages([
                    'purchase_orders_id_purchase_order' => 'Klaim pada order Selesai hanya dapat diajukan setelah penerimaan barang tercatat.',
                ]);
            }

            if (now()->greaterThan($receipt->waktu->copy()->addDays($limitDays))) {
                throw ValidationException::withMessages([
                    'purchase_orders_id_purchase_order' => "Batas waktu pengajuan klaim setelah penerimaan ({$limitDays} hari) telah berakhir.",
                ]);
            }

            return;
        }

        if (! OrderStateMachine::canTransition($order->status, OrderStatus::SENGKETA)) {
            throw ValidationException::withMessages([
                'purchase_orders_id_purchase_order' => 'Status Purchase Order saat ini tidak dapat diajukan sengketa.',
            ]);
        }

        if ($receipt !== null && $receipt->waktu !== null && now()->greaterThan($receipt->waktu->copy()->addDays($limitDays))) {
            throw ValidationException::withMessages([
                'purchase_orders_id_purchase_order' => "Batas waktu pengajuan sengketa setelah penerimaan ({$limitDays} hari) telah berakhir.",
            ]);
        }
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function recordAudit(string $action, Dispute $dispute, ?array $before, ?array $after, ?User $actor, ?string $ip): void
    {
        DB::table('audit_logs')->insert([
            'waktu' => now(),
            'users_id_user' => $actor?->id_user,
            'aksi' => $action,
            'auditable_type' => 'disputes',
            'auditable_id' => $dispute->id_dispute,
            'nilai_lama' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
            'nilai_baru' => $after === null ? null : json_encode($after, JSON_THROW_ON_ERROR),
            'ip_address' => $ip,
        ]);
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
