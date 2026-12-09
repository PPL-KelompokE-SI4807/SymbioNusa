@extends('layouts.app')

@php
    use App\Enums\InvoiceStatus;
    use App\Enums\PaymentVerificationStatus;
    use App\Support\Format;
@endphp

@section('title', 'Invoice & Pembayaran')

@section('breadcrumb')
    <span class="text-ink" aria-current="page">Invoice & Pembayaran</span>
@endsection

@section('content')
    <x-app.kaca>
        <x-ui.page-header title="Invoice & Pembayaran" subtitle="Lihat tagihan Seller dan status pembayaran Anda.">
            @if ($canOpenPayments)
                <x-slot:actions>
                    <x-ui.button :href="route('buyer.invoices.index')" variant="secondary">Riwayat Pembayaran</x-ui.button>
                </x-slot:actions>
            @endif
        </x-ui.page-header>

        <x-ui.card title="Daftar Invoice">
            @if ($invoices->isEmpty())
                <div class="rounded-md border border-line bg-field p-4">
                    <p class="font-semibold">Belum ada invoice.</p>
                    <p class="text-body-sm text-meta">Tagihan akan muncul setelah Seller menerbitkan invoice atas PO Anda.</p>
                </div>
            @else
                <ul class="divide-y divide-line" aria-label="Daftar invoice Buyer">
                    @foreach ($invoices as $invoice)
                        @php
                            $po = $invoice->purchaseOrder;
                            $status = $invoice->invoiceStatus();
                            $paymentStatus = $invoice->latestPayment?->status_verifikasi;
                            $paymentAction = match ($paymentStatus) {
                                PaymentVerificationStatus::MENUNGGU => 'Ganti Bukti',
                                PaymentVerificationStatus::DITOLAK => 'Unggah Ulang',
                                default => 'Unggah Bukti',
                            };
                        @endphp
                        <li class="grid items-start gap-3 py-4 sm:grid-cols-2 xl:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1fr)_auto]"
                            wire:key="buyer-invoice-{{ $invoice->id_invoice }}">
                            <div class="min-w-0 break-words">
                                <p class="font-semibold text-ink">{{ $invoice->nomor }}</p>
                                <p class="text-body-sm text-meta">{{ $po?->formattedNumber() }} · {{ $po?->seller?->nama ?? '–' }}</p>
                            </div>
                            <div class="min-w-0 break-words">
                                <p class="font-semibold tabular-nums text-ink">Rp {{ Format::number($invoice->total, 2) }}</p>
                                <p class="text-body-sm text-meta">
                                    {{ $invoice->jatuh_tempo ? 'Jatuh tempo '.Format::date($invoice->jatuh_tempo) : 'Tanpa jatuh tempo' }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.badge :variant="$status->badge()">{{ $status->label() }}</x-ui.badge>
                                @if ($paymentStatus !== null)
                                    <x-ui.badge :variant="$paymentStatus->badge()">{{ $paymentStatus->label() }}</x-ui.badge>
                                @endif
                                @if ($invoice->isOverdue($today))
                                    <span class="kaca-flag text-body-sm text-danger">Lewat jatuh tempo</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 xl:justify-end">
                                <x-ui.button :href="route('invoices.show', $invoice)" variant="text" :aria-label="'Lihat invoice '.$invoice->nomor">Lihat</x-ui.button>
                                @include('invoices.download-link')
                                @if ($canOpenPayments && $status === InvoiceStatus::TERBIT && ! $invoice->has_valid_payment)
                                    <x-ui.button :href="route('buyer.invoices.pay', $invoice)" variant="secondary">{{ $paymentAction }}</x-ui.button>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-4">{{ $invoices->links() }}</div>
            @endif
        </x-ui.card>
    </x-app.kaca>
@endsection
