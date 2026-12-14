@extends('layouts.app')

@php
    use App\Support\Format;

    $status = $invoice->invoiceStatus();
    $issuedAt = $po->invoiceIssuance?->waktu?->avoidMutation()->setTimezone('Asia/Jakarta');
    $details = [
        'Seller' => $po->seller?->nama,
        'Buyer' => $po->buyer?->nama,
        'Material' => $po->rfqContract?->listing?->judul,
        'Volume nominal' => Format::number($po->volume_kg, 2).' kg',
        'Harga per kg' => 'Rp '.Format::number($po->harga_per_kg, 2),
        'Tanggal terbit' => $issuedAt ? Format::date($issuedAt) : 'Tanggal terbit tidak tersedia',
        'Jatuh tempo' => $invoice->jatuh_tempo ? Format::date($invoice->jatuh_tempo) : 'Tanpa jatuh tempo',
    ];
@endphp

@section('title', $invoice->nomor.' · Invoice')

@section('breadcrumb')
    <a href="{{ route('po.show', $po) }}" class="hover:underline">{{ $po->formattedNumber() }}</a>
    <span class="mx-2" aria-hidden="true">/</span>
    <span class="text-ink" aria-current="page">{{ $invoice->nomor }}</span>
@endsection

@section('content')
    <x-app.kaca>
        <x-ui.page-header :title="$invoice->nomor" :subtitle="$po->formattedNumber()">
            <x-slot:actions>
                <x-ui.badge :variant="$status->badge()">{{ $status->label() }}</x-ui.badge>
                @include('invoices.download-link')
            </x-slot:actions>
        </x-ui.page-header>

        <x-ui.card title="Rincian Tagihan">
            <dl class="grid gap-3 sm:grid-cols-2">
                @foreach ($details as $label => $value)
                    <div class="min-w-0 rounded-md border border-line bg-field p-3">
                        <dt class="text-body-sm text-meta">{{ $label }}</dt>
                        <dd class="mt-1 break-words font-semibold text-ink">{{ $value ?? '–' }}</dd>
                    </div>
                @endforeach
                <div class="min-w-0 rounded-md border border-line bg-field p-3">
                    <dt class="text-body-sm text-meta">Total tagihan</dt>
                    <dd class="mt-1 break-words text-title-lg font-semibold tabular-nums text-ink">
                        Rp {{ Format::number($invoice->total, 2) }}
                    </dd>
                </div>
            </dl>
        </x-ui.card>
    </x-app.kaca>
@endsection
