<?php

namespace App\Services\Invoice;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentVerificationStatus;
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

    public function void(Invoice $invoice, User $seller, string $reason): Invoice
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan void wajib diisi.']);
        }

        return DB::transaction(function () use ($invoice, $seller, $reason): Invoice {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->getKey());
            Gate::forUser($seller)->authorize('void', $lockedInvoice);

            if ($lockedInvoice->invoiceStatus() !== InvoiceStatus::TERBIT) {
                throw ValidationException::withMessages(['invoice' => 'Hanya invoice belum dibayar yang dapat di-void.']);
            }

            $blockingPayment = $lockedInvoice->payments()
                ->whereIn('status_verifikasi', [
                    PaymentVerificationStatus::MENUNGGU->value,
                    PaymentVerificationStatus::VALID->value,
                ])
                ->lockForUpdate()
                ->first(['id_payment']);

            if ($blockingPayment !== null) {
                throw ValidationException::withMessages(['invoice' => 'Invoice memiliki bukti pembayaran yang menunggu verifikasi atau sudah valid.']);
            }

            $lockedInvoice->status = InvoiceStatus::VOID->value;
            $lockedInvoice->save();

            DB::table('audit_logs')->insert([
                'waktu' => now(),
                'users_id_user' => $seller->id_user,
                'aksi' => 'invoice.void',
                'auditable_type' => 'invoices',
                'auditable_id' => $lockedInvoice->id_invoice,
                'nilai_lama' => json_encode(['status' => InvoiceStatus::TERBIT->value], JSON_THROW_ON_ERROR),
                'nilai_baru' => json_encode([
                    'status' => InvoiceStatus::VOID->value,
                    'alasan' => $reason,
                ], JSON_THROW_ON_ERROR),
            ]);

            return $lockedInvoice;
        }, attempts: 3);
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
