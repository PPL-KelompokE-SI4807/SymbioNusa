@extends('layouts.app')

{{-- SCREENS 25 · Detail Penerimaan Barang & Nota Penyesuaian (PBI-12 / SYM-16), Kaca. --}}

@php
    use App\Enums\ToleranceStatus;
    use App\Support\Format;

    $listing = $order->rfqContract?->listing;
    $user = auth()->user();
    $canCorrect = $user->can('update', $receipt);
    $deadline = $receipt->correctionDeadline();
    $openDispute = $order->disputes->sortByDesc('id_dispute')->first();
@endphp

@section('title', $receipt->formattedNumber().' · Penerimaan Barang')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-on-surface">Dashboard</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('goods-receipts.index') }}" class="hover:text-on-surface">Penerimaan Barang</a>
    <span aria-hidden="true">/</span>
    <span class="text-on-surface" aria-current="page">{{ $receipt->formattedNumber() }}</span>
@endsection

@section('content')
<x-app.kaca>
    <x-ui.page-header :title="$receipt->formattedNumber()" :subtitle="$shipment->displayNumber().' · '.$order->formattedNumber().' · '.($listing?->judul ?? 'Material')">
        <x-slot:actions>
            @if ($receipt->status_toleransi)
                <x-ui.badge :variant="$receipt->status_toleransi->badge()">{{ $receipt->status_toleransi->label() }}</x-ui.badge>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-4">{{ session('status') }}</x-ui.alert>
    @endif

    <div class="dash-grid grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="space-y-4 lg:col-span-8">
            <x-ui.card title="Realisasi penimbangan" data-rise style="--i: 0">
                <dl class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-body-sm text-on-surface-muted">Berat diterima</dt>
                        <dd class="mt-1 text-[22px] font-black tabular-nums">{{ Format::kg($receipt->berat_diterima_kg) }}</dd>
                    </div>
                    <div>
                        <dt class="text-body-sm text-on-surface-muted">Berat ditolak</dt>
                        <dd class="mt-1 text-[22px] font-black tabular-nums">{{ Format::kg($receipt->berat_ditolak_kg) }}</dd>
                    </div>
                    <div>
                        <dt class="text-body-sm text-on-surface-muted">Selisih terhadap PO</dt>
                        <dd class="mt-1 text-[22px] font-black tabular-nums">{{ Format::number($receipt->selisih_persen ?? 0, 2) }}%</dd>
                    </div>
                </dl>

                <dl class="mt-4 grid gap-x-6 border-t border-line pt-2 sm:grid-cols-2">
                    @foreach ([
                        'Volume nominal PO' => Format::kg($order->volume_kg),
                        'Rentang toleransi ('.Format::number($order->toleransi_persen, 2).'%)' => Format::number($order->minVolumeKg()).'–'.Format::kg($order->maxVolumeKg()),
                        'Berat dikirim (manifes)' => Format::kg($shipment->berat_dikirim_kg).' (maks. total '.Format::kg($maxTotalWeight).')',
                        'Kadar air terukur' => $receipt->kadar_air_persen !== null ? Format::number($receipt->kadar_air_persen, 2).'%' : 'Tidak diukur',
                        'Batas kadar air' => $maxMoisture !== null ? Format::number($maxMoisture, 2).'%' : 'Tidak disyaratkan',
                        'Waktu pencatatan' => $receipt->waktu ? Format::datetime($receipt->waktu) : '–',
                    ] as $label => $value)
                        <div class="border-b border-line py-3">
                            <dt class="text-body-sm text-on-surface-muted">{{ $label }}</dt>
                            <dd class="mt-0.5 font-semibold tabular-nums">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.card>

            <x-ui.card title="Kondisi & nota penyesuaian" data-rise style="--i: 1">
                <dl class="grid gap-x-6 sm:grid-cols-2">
                    <div class="border-b border-line py-3">
                        <dt class="text-body-sm text-on-surface-muted">Kondisi material</dt>
                        <dd class="mt-0.5 font-semibold">{{ $receipt->kondisi ?? '–' }}</dd>
                    </div>
                    <div class="border-b border-line py-3">
                        <dt class="text-body-sm text-on-surface-muted">Status penyesuaian</dt>
                        <dd class="mt-1">
                            <x-ui.badge :variant="$receipt->status_penyesuaian->badge()">{{ $receipt->status_penyesuaian->label() }}</x-ui.badge>
                        </dd>
                    </div>
                    <div class="border-b border-line py-3">
                        <dt class="text-body-sm text-on-surface-muted">Nilai penyesuaian</dt>
                        <dd class="mt-0.5 font-bold tabular-nums">
                            @php($adj = (float) ($receipt->nilai_penyesuaian_rp ?? 0))
                            {{ $adj < 0 ? '-' : ($adj > 0 ? '+' : '') }}{{ Format::rupiah(abs($adj)) }}
                        </dd>
                    </div>
                    <div class="border-b border-line py-3">
                        <dt class="text-body-sm text-on-surface-muted">Status order saat ini</dt>
                        <dd class="mt-1">
                            <x-ui.badge :variant="$order->status->badge()">{{ $order->status->label() }}</x-ui.badge>
                        </dd>
                    </div>
                </dl>

                @if ($receipt->catatan)
                    <div class="mt-3">
                        <p class="text-body-sm text-on-surface-muted">Catatan penerimaan</p>
                        <p class="mt-1 text-body-md">{{ $receipt->catatan }}</p>
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-4 lg:col-span-4">
            <x-ui.card title="Hasil evaluasi & tindakan" data-rise style="--i: 2">
                <div class="space-y-3">
                    @if ($receipt->status_toleransi === ToleranceStatus::DALAM)
                        <x-ui.alert variant="success">Penerimaan berada dalam batas toleransi PO.</x-ui.alert>
                    @else
                        <x-ui.alert variant="danger">
                            Penerimaan di luar toleransi.
                            @if ($openDispute)
                                Tiket sengketa #{{ $openDispute->id_dispute }} ({{ $openDispute->jenis->label() }}) berstatus {{ $openDispute->status->label() }}.
                            @endif
                        </x-ui.alert>
                    @endif

                    @if ($canCorrect)
                        <x-ui.button class="w-full" :href="route('goods-receipts.edit', $receipt)">
                            Koreksi penerimaan
                        </x-ui.button>
                        @if ($deadline)
                            <p class="text-body-sm text-on-surface-muted">Batas koreksi hingga {{ Format::datetime($deadline) }}.</p>
                        @endif
                    @endif

                    <x-ui.button variant="secondary" class="w-full" :href="route('shipments.show', $shipment)">
                        Lihat detail pengiriman
                    </x-ui.button>
                    <x-ui.button variant="text" class="w-full" :href="route('po.show', $order)">
                        Lihat Purchase Order
                    </x-ui.button>
                </div>
            </x-ui.card>

            <x-ui.card title="Para pihak" data-rise style="--i: 3">
                <dl class="space-y-3 text-body-md">
                    <div>
                        <dt class="text-body-sm text-on-surface-muted">Seller</dt>
                        <dd class="font-semibold">{{ $order->seller?->nama ?? '–' }}</dd>
                    </div>
                    <div>
                        <dt class="text-body-sm text-on-surface-muted">Buyer</dt>
                        <dd class="font-semibold">{{ $order->buyer?->nama ?? '–' }}</dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>
    </div>
</x-app.kaca>
@endsection
