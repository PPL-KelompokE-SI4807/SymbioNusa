<?php

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentVerificationStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\Notification\NotificationService;
use App\Services\OrderStateMachine;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use RuntimeException;
use Throwable;

class PaymentService
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Menyimpan unggahan bukti pembayaran baru dari Buyer.
     *
     * @param  array<string, mixed>  $data
     */
    public function createPayment(Invoice $invoice, array $data, UploadedFile $file, ?User $actor = null): Payment
    {
        $disk = Storage::disk('local');
        $path = null;

        $create = function () use ($invoice, $data, $file, $disk, &$path): Payment {
            // Laravel sudah me-rollback percobaan sebelumnya sebelum menjalankan retry.
            if ($path !== null && ! $disk->delete($path)) {
                throw new RuntimeException('Gagal membersihkan bukti transfer dari percobaan sebelumnya.');
            }

            $path = null;

            $lockedInvoice = $this->lockInvoiceForUpload($invoice);

            // Simpan berkas bukti transfer ke disk privat 'local' hanya setelah seluruh pemeriksaan status lolos
            $filename = Str::uuid().'-'.$file->hashName();
            try {
                $stored = $disk->putFileAs('payments', $file, $filename);
            } catch (FilesystemException $exception) {
                report($exception);
                $stored = false;
            }

            if (! $stored) {
                // Bersihkan juga berkas parsial jika penulisan terhenti.
                try {
                    $disk->delete('payments/'.$filename);
                } catch (FilesystemException $exception) {
                    report($exception);
                }

                throw ValidationException::withMessages([
                    'bukti' => 'Bukti transfer gagal disimpan di server. Pilih ulang berkas dan coba lagi. Jika masih gagal, hubungi admin.',
                ]);
            }

            $path = $stored;

            $rekeningAsal = trim(sprintf(
                '%s %s a.n. %s',
                $data['bank_asal'] ?? '',
                $data['nomor_rekening_asal'] ?? '',
                $data['nama_rekening_asal'] ?? ''
            ));

            $payment = Payment::create([
                'bukti_url' => $path,
                'tgl_transfer' => $data['tgl_transfer'],
                'nominal' => $data['nominal'],
                'rekening_asal' => $rekeningAsal,
                'status_verifikasi' => PaymentVerificationStatus::MENUNGGU,
                'alasan_tolak' => null,
                'invoices_id_invoice' => $lockedInvoice->id_invoice,
            ]);

            $this->notifySellerOfUpload($lockedInvoice, $payment);

            return $payment;
        };

        try {
            return DB::transaction($create, attempts: 3);
        } catch (Throwable $exception) {
            if ($path !== null && ! $disk->delete($path)) {
                throw new RuntimeException('Gagal membersihkan bukti transfer setelah transaksi gagal.', previous: $exception);
            }

            throw $exception;
        }
    }

    private function lockInvoiceForUpload(Invoice $invoice): Invoice
    {
        // Kunci dan baca ulang invoice di awal transaksi (urutan invoice -> payment) agar sinkron dengan alur void
        $lockedInvoice = Invoice::query()
            ->lockForUpdate()
            ->findOrFail($invoice->getKey());

        if ($lockedInvoice->status !== 'TERBIT') {
            $message = $lockedInvoice->status === 'VOID'
                ? 'Invoice sudah dibatalkan (VOID) dan tidak dapat menerima bukti pembayaran.'
                : 'Invoice ini tidak berstatus TERBIT sehingga bukti pembayaran tidak dapat diunggah.';

            throw ValidationException::withMessages([
                'invoice' => $message,
            ]);
        }

        // Kunci bukti bayar terkait bila ada dan pastikan belum ada yang terverifikasi VALID
        $existingPayments = $lockedInvoice->payments()
            ->lockForUpdate()
            ->get(['id_payment', 'status_verifikasi']);

        $hasValidPayment = $existingPayments->contains(
            fn (Payment $existing): bool => $existing->status_verifikasi === PaymentVerificationStatus::VALID
        );

        if ($hasValidPayment) {
            throw ValidationException::withMessages([
                'invoice' => 'Invoice ini sudah memiliki bukti pembayaran yang terverifikasi valid.',
            ]);
        }

        return $lockedInvoice;
    }

    private function notifySellerOfUpload(Invoice $lockedInvoice, Payment $payment): void
    {
        // Kirim notifikasi ke Seller (pemilik invoice)
        $sellerCompanyId = $lockedInvoice->purchaseOrder?->companies_id_seller;
        if ($sellerCompanyId) {
            $sellerUser = User::where('id_company', $sellerCompanyId)
                ->where('role', 'SELLER')
                ->first();

            if ($sellerUser) {
                $this->notificationService->send(
                    $sellerUser->id_user,
                    'pembayaran.diunggah',
                    [
                        'pesan' => "Bukti pembayaran untuk Invoice {$lockedInvoice->nomor} telah diunggah oleh Buyer dan menunggu verifikasi.",
                        'id_invoice' => $lockedInvoice->id_invoice,
                        'id_payment' => $payment->id_payment,
                        'nominal' => (float) $payment->nominal,
                    ]
                );
            }
        }
    }

    /**
     * Memverifikasi bukti pembayaran (VALID atau DITOLAK) oleh Seller.
     *
     * @param  string  $status  'VALID' atau 'DITOLAK'
     */
    public function verifyPayment(Payment $payment, string $status, ?string $alasanTolak = null, ?User $actor = null): Payment
    {
        if (! in_array($status, [PaymentVerificationStatus::VALID->value, PaymentVerificationStatus::DITOLAK->value], true)) {
            throw ValidationException::withMessages([
                'status' => 'Status verifikasi pembayaran hanya boleh VALID atau DITOLAK.',
            ]);
        }

        return DB::transaction(function () use ($payment, $status, $alasanTolak, $actor): Payment {
            // Kunci dan baca ulang invoice lebih dulu (urutan invoice -> payment) sebelum mengunci bukti bayar
            $lockedInvoice = Invoice::query()
                ->lockForUpdate()
                ->findOrFail($payment->invoices_id_invoice);

            if ($lockedInvoice->status !== 'TERBIT') {
                $message = $lockedInvoice->status === 'VOID'
                    ? 'Invoice sudah dibatalkan (VOID) dan bukti pembayarannya tidak dapat diverifikasi.'
                    : 'Invoice ini tidak berstatus TERBIT sehingga bukti pembayarannya tidak dapat diverifikasi.';

                throw ValidationException::withMessages([
                    'invoice' => $message,
                ]);
            }

            $lockedPayment = Payment::query()
                ->where('invoices_id_invoice', $lockedInvoice->id_invoice)
                ->lockForUpdate()
                ->findOrFail($payment->getKey());

            if ($lockedPayment->status_verifikasi !== PaymentVerificationStatus::MENUNGGU) {
                throw ValidationException::withMessages([
                    'status' => 'Bukti pembayaran ini sudah diproses sebelumnya dan tidak lagi berstatus MENUNGGU.',
                ]);
            }

            $lockedPayment->status_verifikasi = PaymentVerificationStatus::from($status);
            $lockedPayment->alasan_tolak = ($status === PaymentVerificationStatus::DITOLAK->value) ? $alasanTolak : null;
            $lockedPayment->save();

            $po = $lockedInvoice->purchaseOrder;

            $buyerCompanyId = $po?->companies_id_buyer;
            $buyerUser = $buyerCompanyId ? User::where('id_company', $buyerCompanyId)
                ->where('role', 'BUYER')
                ->first() : null;

            if ($status === PaymentVerificationStatus::VALID->value) {
                $lockedInvoice->status = 'DIBAYAR';
                $lockedInvoice->save();

                if ($po) {
                    if (! OrderStateMachine::canTransition($po->status, OrderStatus::DIBAYAR)) {
                        throw ValidationException::withMessages([
                            'status' => 'Status order saat ini tidak mengizinkan pembayaran diverifikasi.',
                        ]);
                    }

                    // Perubahan status order hanya lewat OrderStateMachine (riwayat ikut tercatat).
                    OrderStateMachine::transition(
                        $po,
                        OrderStatus::DIBAYAR,
                        $actor,
                        'Bukti pembayaran transfer telah diverifikasi valid oleh Seller.'
                    );
                }

                if ($buyerUser) {
                    $this->notificationService->send(
                        $buyerUser->id_user,
                        'pembayaran.diverifikasi',
                        [
                            'pesan' => "Pembayaran untuk Invoice {$lockedInvoice->nomor} telah diverifikasi oleh Seller. Status order kini DIBAYAR.",
                            'id_invoice' => $lockedInvoice->id_invoice,
                            'id_payment' => $lockedPayment->id_payment,
                            'status' => 'VALID',
                        ]
                    );
                }
            } else {
                // Status DITOLAK
                if ($buyerUser) {
                    $this->notificationService->send(
                        $buyerUser->id_user,
                        'pembayaran.ditolak',
                        [
                            'pesan' => "Pembayaran untuk Invoice {$lockedInvoice->nomor} ditolak oleh Seller. Alasan: {$alasanTolak}",
                            'id_invoice' => $lockedInvoice->id_invoice,
                            'id_payment' => $lockedPayment->id_payment,
                            'status' => 'DITOLAK',
                            'alasan_tolak' => $alasanTolak,
                        ]
                    );
                }
            }

            return $lockedPayment;
        }, attempts: 3);
    }

    /**
     * Mendapatkan path absolut berkas bukti pembayaran di storage disk 'local'.
     */
    public function getProofAbsolutePath(Payment $payment): ?string
    {
        if (! $payment->bukti_url) {
            return null;
        }

        if (Storage::disk('local')->exists($payment->bukti_url)) {
            return Storage::disk('local')->path($payment->bukti_url);
        }

        return null;
    }
}
