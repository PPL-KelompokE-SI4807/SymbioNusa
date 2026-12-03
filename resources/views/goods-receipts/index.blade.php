@extends('layouts.app')

{{-- SCREENS 25 · Daftar Penerimaan Barang (PBI-12 / SYM-16), Kaca. --}}

@php
    use App\Enums\ToleranceStatus;
    use App\Support\Format;

    $total = array_sum($counts);
@endphp

@section('title', 'Penerimaan Barang')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-on-surface">Dashboard</a>
    <span aria-hidden="true">/</span>
    <span class="text-on-surface" aria-current="page">Penerimaan Barang</span>
@endsection

@section('content')
<x-app.kaca>
    <x-ui.page-header title="Penerimaan Barang" :subtitle="$canCreate ? 'Catat hasil penimbangan dan kondisi material yang sudah tiba untuk evaluasi toleransi otomatis.' : 'Riwayat penerimaan barang dan hasil evaluasi toleransi order Anda.'">
        @if ($canCreate && $pendingShipments->isNotEmpty())
            <x-slot:actions>
                <x-ui.button :href="route('goods-receipts.create')">
                    <x-ui.icon name="check" class="size-[18px]" />
                    Catat penerimaan
                </x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-4">{{ session('status') }}</x-ui.alert>
    @endif

    <x-ui.summary-strip label="Ringkasan penerimaan" class="mb-4" data-rise style="--i: 0">
        @if ($canCreate)
            <x-ui.kpi label="Menunggu dicatat" :value="Format::number($pendingShipments->count())" caption="Pengiriman berstatus Tiba" />
        @endif
        <x-ui.kpi label="Total tercatat" :value="Format::number($total)" caption="Semua penerimaan" />
        <x-ui.kpi label="Dalam toleransi" :value="Format::number($counts[ToleranceStatus::DALAM->value] ?? 0)" caption="Order selesai" />
        <x-ui.kpi label="Di luar toleransi" :value="Format::number($counts[ToleranceStatus::DI_LUAR->value] ?? 0)" caption="Masuk sengketa" />
    </x-ui.summary-strip>

    <div class="dash-grid grid grid-cols-1 gap-4 lg:grid-cols-12">
        @if ($canCreate && $pendingShipments->isNotEmpty())
            <x-ui.card title="Menunggu pencatatan penerimaan" class="lg:col-span-12" :padding="false" data-rise style="--i: 1">
                <ul class="divide-y divide-line px-[18px] pb-2 sm:px-6">
                    @foreach ($pendingShipments as $s)
                        @php($po = $s->purchaseOrder)
                        @php($listing = $po->rfqContract?->listing)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-[15px] font-bold">
                                    <span class="mono">{{ $s->displayNumber() }}</span> · {{ $listing?->judul ?? 'Material' }}
                                </p>
                                <p class="truncate text-body-sm text-on-surface-muted">
                                    {{ $po->formattedNumber() }} · {{ $po->seller?->nama ?? 'Seller' }} · Dikirim {{ Format::kg($s->berat_dikirim_kg) }}, toleransi {{ Format::kg($po->minVolumeKg()) }}–{{ Format::kg($po->maxVolumeKg()) }}
                                </p>
                            </div>
                            <x-ui.button variant="secondary" :href="route('goods-receipts.create', ['shipment' => $s->id_shipment_manifest])">Catat penerimaan</x-ui.button>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @endif

        <x-ui.card title="Riwayat penerimaan" class="lg:col-span-12" :padding="false" data-rise style="--i: 2">
            <form method="GET" action="{{ route('goods-receipts.index') }}" class="flex flex-wrap items-end gap-3 px-[18px] pb-4 sm:px-6" role="search">
                <div class="min-w-0 flex-1 basis-56">
                    <label for="q" class="sr-only">Cari penerimaan</label>
                    <x-ui.input id="q" name="q" icon="search" :value="$search" placeholder="Cari nomor penerimaan, manifes, PO, atau kondisi" />
                </div>
                <div class="basis-48">
                    <label for="toleransi" class="sr-only">Evaluasi toleransi</label>
                    <x-ui.select id="toleransi" name="toleransi">
                        <option value="">Semua evaluasi ({{ $total }})</option>
                        @foreach (ToleranceStatus::cases() as $case)
                            <option value="{{ $case->value }}" @selected($tolerance === $case)>{{ $case->label() }} ({{ $counts[$case->value] ?? 0 }})</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <x-ui.button type="submit" variant="secondary">Terapkan</x-ui.button>
            </form>

            @if ($receipts->isEmpty())
                <div class="px-[18px] pb-6 sm:px-6">
                    <div class="grid place-items-center rounded-[16px] border border-dashed border-line-strong px-4 py-12 text-center">
                        @if ($search !== '' || $tolerance)
                            <p class="text-[16px] font-bold">Tidak ada penerimaan yang cocok</p>
                            <p class="mt-1 text-[14px] text-meta">Ubah kata kunci atau saringan evaluasi, atau <a href="{{ route('goods-receipts.index') }}" class="font-semibold text-primary underline">lihat semua penerimaan</a>.</p>
                        @else
                            <p class="text-[16px] font-bold">Belum ada catatan penerimaan</p>
                            <p class="mt-1 text-[14px] text-meta">
                                {{ $canCreate ? 'Penerimaan dapat dicatat setelah pengiriman ditandai Tiba oleh Seller.' : 'Catatan penerimaan akan tampil di sini setelah Buyer mengonfirmasi barang tiba.' }}
                            </p>
                        @endif
                    </div>
                </div>
            @else
                <x-ui.table label="Daftar penerimaan barang">
                    <x-slot:head>
                        <th class="px-[18px] sm:px-6">Penerimaan</th>
                        <th class="px-3">Material & {{ $canCreate ? 'Seller' : 'Buyer' }}</th>
                        <th class="px-3 text-right">Diterima</th>
                        <th class="px-3 text-right">Ditolak</th>
                        <th class="px-3 text-right">Selisih</th>
                        <th class="px-3">Evaluasi</th>
                        <th class="px-3">Penyesuaian</th>
                        <th class="px-[18px] text-right sm:px-6"><span class="sr-only">Aksi</span></th>
                    </x-slot:head>

                    @foreach ($receipts as $gr)
                        @php($s = $gr->shipmentManifest)
                        @php($po = $s->purchaseOrder)
                        @php($listing = $po->rfqContract?->listing)
                        <tr class="h-14 border-t border-outline-hairline hover:bg-primary-soft">
                            <td class="whitespace-nowrap px-[18px] py-2 sm:px-6">
                                <a href="{{ route('goods-receipts.show', $gr) }}" class="font-bold text-on-surface hover:underline mono">{{ $gr->formattedNumber() }}</a>
                                <span class="block text-body-sm text-on-surface-muted mono">{{ $s->displayNumber() }} · {{ $po->formattedNumber() }}</span>
                            </td>
                            <td class="px-3 py-2">
                                <span class="block font-semibold">{{ $listing?->judul ?? 'Material' }}</span>
                                <span class="block text-body-sm text-on-surface-muted">{{ ($canCreate ? $po->seller?->nama : $po->buyer?->nama) ?? '–' }}</span>
                            </td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ Format::kg($gr->berat_diterima_kg) }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ Format::kg($gr->berat_ditolak_kg) }}</td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ Format::number($gr->selisih_persen ?? 0, 2) }}%</td>
                            <td class="whitespace-nowrap px-3 py-2">
                                @if ($gr->status_toleransi)
                                    <x-ui.badge :variant="$gr->status_toleransi->badge()">{{ $gr->status_toleransi->label() }}</x-ui.badge>
                                @else
                                    –
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-2">
                                <x-ui.badge :variant="$gr->status_penyesuaian->badge()">{{ $gr->status_penyesuaian->label() }}</x-ui.badge>
                            </td>
                            <td class="px-[18px] py-2 text-right sm:px-6">
                                <x-ui.button variant="text" :href="route('goods-receipts.show', $gr)">Lihat</x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                @if ($receipts->hasPages())
                    <div class="border-t border-line px-[18px] py-3 sm:px-6">{{ $receipts->links() }}</div>
                @endif
            @endif
        </x-ui.card>
    </div>
</x-app.kaca>
@endsection
