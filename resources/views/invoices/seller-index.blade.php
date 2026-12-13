@extends('layouts.app')

@php
    use App\Enums\InvoiceStatus;
    use App\Support\Format;
@endphp

@section('title', 'Invoice')

@section('breadcrumb')
    <span class="text-ink" aria-current="page">Invoice</span>
@endsection

@section('content')
    <x-app.kaca>
        <x-ui.page-header title="Invoice" subtitle="Kelola tagihan atas PO yang telah lolos inspeksi.">
            <x-slot:actions>
                @if ($canOpenPaymentQueue)
                    <x-ui.button :href="route('seller.invoices.index')" variant="secondary">Verifikasi Pembayaran</x-ui.button>
                @endif
                <x-ui.button :href="route('seller.invoices.create')">+ Terbitkan Invoice</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        <h2 class="card-title mb-2">Rekap Umur Tagihan</h2>
        <p class="mb-3 text-body-sm text-ink">
            Total belum dibayar · Rp {{ Format::number($aging['unpaid']['total'], 2) }} · {{ Format::number($aging['unpaid']['count']) }} invoice
        </p>
        <x-ui.summary-strip label="Rekap umur tagihan" class="mb-4">
            @foreach (['upcoming' => 'Belum jatuh tempo', 'late_short' => 'Lewat 1–3 hari', 'late_long' => 'Lewat lebih dari 3 hari', 'paid' => 'Lunas'] as $bucket => $label)
                @php
                    $amount = $aging[$bucket]['total'];
                    $exact = 'Rp '.Format::number($amount, 2);
                    $compact = $amount >= 1000000;
                    [$value, $unit] = $compact ? Format::rupiahParts($amount) : [$exact, null];
                    $count = Format::number($aging[$bucket]['count']).' invoice';
                @endphp
                <x-ui.kpi :label="$label" :value="$value" :unit="$unit" :exact="$compact ? $exact : null"
                          :caption="$compact ? $exact.' · '.$count : $count"
                          class="[overflow-wrap:anywhere] [&_.text-dash-metric]:text-title-lg" />
            @endforeach
        </x-ui.summary-strip>

        <x-ui.card title="Daftar Invoice" x-data="{ voidAction: '', voidNumber: '' }">
            <form method="GET" action="{{ route('seller.invoices.manage') }}" role="search"
                  class="mb-5 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <x-ui.field for="invoice-search" label="Cari invoice atau PO" name="q">
                    <x-ui.input id="invoice-search" name="q" :value="$query" maxlength="100" placeholder="Nomor invoice / PO" />
                </x-ui.field>
                <x-ui.field for="invoice-status" label="Status" name="status">
                    <x-ui.select id="invoice-status" name="status">
                        <option value="">Semua status</option>
                        @foreach (InvoiceStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>
                <x-ui.field for="invoice-buyer" label="Buyer" name="buyer">
                    <x-ui.select id="invoice-buyer" name="buyer">
                        <option value="">Semua Buyer</option>
                        @foreach ($buyers as $buyer)
                            <option value="{{ $buyer->id_company }}" @selected($buyerFilter === $buyer->id_company)>{{ $buyer->nama }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>
                <x-ui.field for="invoice-period" label="Periode terbit" name="period">
                    <x-ui.input id="invoice-period" type="month" name="period" :value="$periodFilter" />
                </x-ui.field>
                <div class="flex flex-wrap gap-2 xl:col-span-5">
                    <x-ui.button type="submit" variant="secondary">Terapkan</x-ui.button>
                    <x-ui.button :href="route('seller.invoices.manage')" variant="text">Reset</x-ui.button>
                </div>
            </form>

            @if ($invoices->isEmpty())
                <div class="rounded-md border border-line bg-field p-4">
                    @if ($query !== '' || $statusFilter || $buyerFilter || $periodFilter)
                        <p class="font-semibold">Tidak ada invoice yang cocok.</p>
                        <p class="text-body-sm text-meta">Ubah pencarian atau reset filter untuk melihat semua invoice.</p>
                    @else
                        <p class="font-semibold">Belum ada invoice.</p>
                        <p class="text-body-sm text-meta">Terbitkan invoice dari PO yang telah lolos inspeksi.</p>
                    @endif
                </div>
            @else
                <x-ui.table label="Daftar invoice Seller" class="hidden xl:block">
                    <x-slot:head>
                        <th scope="col" class="px-3">No. Invoice</th>
                        <th scope="col" class="px-3">No. PO</th>
                        <th scope="col" class="px-3">Buyer</th>
                        <th scope="col" class="px-3">Tanggal terbit</th>
                        <th scope="col" class="px-3">Jatuh tempo</th>
                        <th scope="col" class="px-3 text-right">Total</th>
                        <th scope="col" class="px-3">Status</th>
                        <th scope="col" class="px-3">Aksi</th>
                    </x-slot:head>

                    @foreach ($invoices as $invoice)
                        @php
                            $po = $invoice->purchaseOrder;
                            $issuedAt = $po?->invoiceIssuance?->waktu?->avoidMutation()->setTimezone('Asia/Jakarta');
                            $status = $invoice->invoiceStatus();
                        @endphp
                        <tr class="h-14 border-t border-line" wire:key="invoice-{{ $invoice->id_invoice }}">
                            <th scope="row" class="whitespace-nowrap px-3 font-semibold">{{ $invoice->nomor }}</th>
                            <td class="whitespace-nowrap px-3">{{ $po?->formattedNumber() }}</td>
                            <td class="px-3">{{ $po?->buyer?->nama ?? '–' }}</td>
                            <td class="px-3">{{ $issuedAt ? Format::date($issuedAt) : 'Tanggal terbit tidak tersedia' }}</td>
                            <td class="px-3">{{ $invoice->jatuh_tempo ? Format::date($invoice->jatuh_tempo) : 'Tanpa jatuh tempo' }}</td>
                            <td class="whitespace-nowrap px-3 text-right tabular-nums">Rp {{ Format::number($invoice->total, 2) }}</td>
                            <td class="px-3">
                                <x-ui.badge :variant="$status->badge()">{{ $status->label() }}</x-ui.badge>
                                @if ($invoice->isOverdue($today))
                                    <p class="kaca-flag mt-1 text-body-sm text-danger">Lewat jatuh tempo</p>
                                @endif
                            </td>
                            <td class="px-3">
                                @include('invoices.seller-actions')
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <ul class="divide-y divide-line xl:hidden" aria-label="Daftar invoice Seller">
                    @foreach ($invoices as $invoice)
                        @php
                            $po = $invoice->purchaseOrder;
                            $issuedAt = $po?->invoiceIssuance?->waktu?->avoidMutation()->setTimezone('Asia/Jakarta');
                            $status = $invoice->invoiceStatus();
                        @endphp
                        <li class="space-y-2 py-3" wire:key="invoice-mobile-{{ $invoice->id_invoice }}">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0 break-words">
                                    <p class="font-semibold">{{ $invoice->nomor }}</p>
                                    <p class="text-body-sm text-meta">{{ $po?->formattedNumber() }} · {{ $po?->buyer?->nama ?? '–' }}</p>
                                </div>
                                <div>
                                    <x-ui.badge :variant="$status->badge()">{{ $status->label() }}</x-ui.badge>
                                    @if ($invoice->isOverdue($today))
                                        <p class="kaca-flag mt-1 text-body-sm text-danger">Lewat jatuh tempo</p>
                                    @endif
                                </div>
                            </div>
                            <dl class="grid grid-cols-2 gap-2 text-body-sm">
                                <div>
                                    <dt class="text-meta">Tanggal terbit</dt>
                                    <dd>{{ $issuedAt ? Format::date($issuedAt) : 'Tanggal terbit tidak tersedia' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-meta">Jatuh tempo</dt>
                                    <dd>{{ $invoice->jatuh_tempo ? Format::date($invoice->jatuh_tempo) : 'Tanpa jatuh tempo' }}</dd>
                                </div>
                            </dl>
                            <div class="flex flex-wrap justify-between gap-2">
                                <span class="font-semibold tabular-nums">Rp {{ Format::number($invoice->total, 2) }}</span>
                                @include('invoices.seller-actions')
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-4">{{ $invoices->links() }}</div>
            @endif
            @if (config('invoices.void_enabled'))
                <dialog x-ref="voidDialog" aria-labelledby="invoice-void-title" aria-describedby="invoice-void-warning"
                        class="glass-strong fixed inset-0 m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-auto rounded-lg p-5 text-ink backdrop:bg-ink/60">
                    <form method="POST" x-ref="voidForm" x-bind:action="voidAction" class="space-y-4">
                        @csrf
                        <h3 id="invoice-void-title" class="card-title">Void invoice <span x-text="voidNumber"></span>?</h3>
                        <div id="invoice-void-warning">
                            <x-ui.alert variant="warning">Invoice tetap tersimpan untuk audit. Aksi ini tidak dapat dibatalkan.</x-ui.alert>
                        </div>
                        <x-ui.field for="invoice-void-reason" label="Alasan void" name="alasan" required>
                            <x-ui.textarea id="invoice-void-reason" name="alasan" maxlength="500" required />
                        </x-ui.field>
                        <div class="flex flex-wrap justify-end gap-2">
                            <x-ui.button variant="secondary" size="lg" autofocus @click="$refs.voidDialog.close()">Batal</x-ui.button>
                            <x-ui.button variant="danger" size="lg" type="submit">Void Invoice</x-ui.button>
                        </div>
                    </form>
                </dialog>
            @endif
        </x-ui.card>
    </x-app.kaca>
@endsection
