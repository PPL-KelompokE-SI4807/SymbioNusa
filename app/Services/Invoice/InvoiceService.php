<?php

namespace App\Services\Invoice;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Notification\NotificationService;
use App\Services\OrderStateMachine;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    private const NUMBER_ATTEMPTS = 5;

    public function __construct(
        private readonly InvoiceNumberGenerator $numbers,
        private readonly NotificationService $notifications,
    ) {}

    public function issue(PurchaseOrder $po, User $seller): Invoice
    {
        for ($attempt = 1; $attempt <= self::NUMBER_ATTEMPTS; $attempt++) {
            try {
                return DB::transaction(function () use ($po, $seller): Invoice {
                    $lockedPo = PurchaseOrder::query()->lockForUpdate()->findOrFail($po->getKey());
                    Gate::forUser($seller)->authorize('create', [Invoice::class, $lockedPo]);

                    if ($lockedPo->invoice()->exists()) {
                        throw ValidationException::withMessages([
                            'purchase_orders_id_purchase_order' => 'Invoice untuk Purchase Order ini sudah diterbitkan.',
                        ]);
                    }

                    if ($lockedPo->status !== OrderStatus::LOLOS_INSPEKSI) {
                        throw ValidationException::withMessages([
                            'purchase_orders_id_purchase_order' => 'Purchase Order belum lolos inspeksi.',
                        ]);
                    }

                    $total = BigDecimal::of($lockedPo->volume_kg)
                        ->multipliedBy($lockedPo->harga_per_kg)
                        ->toScale(2, RoundingMode::HalfUp);

                    if ($total->isGreaterThan('9999999999.99')) {
                        throw ValidationException::withMessages([
                            'purchase_orders_id_purchase_order' => 'Total melebihi batas nominal invoice.',
                        ]);
                    }

                    $issuedAt = now('Asia/Jakarta')->toImmutable();
                    $invoice = $lockedPo->invoice()->create([
                        'nomor' => $this->numbers->next($issuedAt),
                        'total' => (string) $total,
                        'jatuh_tempo' => $issuedAt->addDays(3)->toDateString(),
                        'status' => InvoiceStatus::TERBIT->value,
                    ]);

                    OrderStateMachine::transition($lockedPo, OrderStatus::INVOICED, $seller, 'Invoice diterbitkan');

                    $this->notifyBuyer($lockedPo, $invoice);

                    return $invoice;
                }, attempts: 3);
            } catch (UniqueConstraintViolationException $exception) {
                if (! str_contains((string) ($exception->errorInfo[2] ?? ''), 'nomor_UNIQUE')) {
                    throw $exception;
                }

                // Ambil nomor baru di transaksi baru agar melihat invoice yang menang lebih dulu.
            }
        }

        throw ValidationException::withMessages([
            'purchase_orders_id_purchase_order' => 'Nomor invoice sedang digunakan. Silakan coba lagi.',
        ]);
    }

    private function notifyBuyer(PurchaseOrder $po, Invoice $invoice): void
    {
        $buyers = User::query()
            ->where('id_company', $po->companies_id_buyer)
            ->where('role', 'BUYER')
            ->where('status', 'AKTIF')
            ->get(['id_user']);

        foreach ($buyers as $buyer) {
            $this->notifications->send($buyer->id_user, 'invoice.diterbitkan', [
                'pesan' => "Invoice {$invoice->nomor} telah diterbitkan.",
                'id_invoice' => $invoice->id_invoice,
            ]);
        }
    }
}
