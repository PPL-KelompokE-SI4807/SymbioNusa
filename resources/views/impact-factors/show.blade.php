@extends('layouts.app')

@php
    use App\Support\Format;
    use App\Support\StatusMap;

    $status = $factor->aktif ? '1' : '0';
    $title = $factor->category->nama.' — v'.$factor->versi;
    $parameters = [
        'Faktor Emisi' => [
            'Faktor pembuangan awal' => [$factor->ef_buang, 'kg CO₂e/kg', 4],
            'Faktor bahan primer' => [$factor->ef_virgin, 'kg CO₂e/kg', 4],
            'Faktor pemrosesan' => [$factor->ef_proses, 'kg CO₂e/kg', 4],
            'Faktor angkutan' => [$factor->ef_trans, 'kg CO₂e/ton-km', 4],
            'Substitution rate' => [$factor->substitution_rate, null, 2],
        ],
        'Referensi Biaya' => [
            'Harga bahan primer pembanding' => [$factor->harga_virgin_ref, 'Rp/kg', 2],
            'Biaya buang' => [$factor->biaya_buang_ref, 'Rp/kg', 2],
        ],
    ];
@endphp

@section('title', $title)

@section('breadcrumb')
    <a href="{{ route('admin.impact-factors.index') }}" class="hover:text-on-surface hover:underline">Parameter Dampak</a>
    <span class="mx-2" aria-hidden="true">/</span>
    <span class="text-on-surface" aria-current="page">v{{ $factor->versi }}</span>
@endsection

@section('content')
<x-app.kaca>
    <x-ui.page-header :title="$title" />

    <div class="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] lg:items-start">
        <x-ui.card class="min-w-0 space-y-5">
            <dl class="grid gap-3 border-b border-line pb-4 sm:grid-cols-2">
                <div>
                    <dt class="mb-1 text-body-sm text-on-surface-muted">Status versi</dt>
                    <dd><x-ui.badge :variant="StatusMap::badge('impact_factors.aktif', $status)">{{ StatusMap::label('impact_factors.aktif', $status) }}</x-ui.badge></dd>
                </div>
                <div>
                    <dt class="mb-1 text-body-sm text-on-surface-muted">Berlaku Sejak</dt>
                    <dd class="font-semibold">{{ Format::date($factor->berlaku_dari) }}</dd>
                </div>
            </dl>

            @foreach ($parameters as $group => $values)
                <section>
                    <h2 class="text-dash-title">{{ $group }}</h2>
                    <dl class="mt-2 divide-y divide-line">
                        @foreach ($values as $label => [$value, $unit, $scale])
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 py-2.5">
                                <dt class="text-on-surface-muted">{{ $label }}</dt>
                                <dd class="font-medium tabular-nums">{{ $value === null ? '–' : trim(Format::number($value, $scale).' '.$unit) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
        </x-ui.card>

        <x-ui.card title="Aktivasi Versi" class="min-w-0">
            @if ($factor->aktif)
                <p class="text-body-md">Versi ini aktif untuk kategori {{ $factor->category->nama }}.</p>
            @elseif ($activationError)
                <x-ui.alert variant="warning">{{ $activationError }}</x-ui.alert>
            @else
                <dl class="divide-y divide-line border-b border-line">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1 pb-2">
                        <dt class="text-on-surface-muted">Versi aktif saat ini</dt>
                        <dd class="font-semibold">{{ $active === null ? 'Belum ada' : 'v'.$active->versi }}</dd>
                    </div>
                    <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1 py-2">
                        <dt class="text-on-surface-muted">Versi yang diaktifkan</dt>
                        <dd class="font-semibold">v{{ $factor->versi }}</dd>
                    </div>
                </dl>
                <p class="mt-3 text-body-sm text-on-surface-muted">Aktivasi menonaktifkan versi yang sedang aktif pada kategori ini. Hasil order yang sudah selesai tetap memakai versi yang tercatat.</p>

                <form action="{{ route('admin.impact-factors.activate', $factor) }}" method="POST" class="mt-4">
                    @csrf
                    <x-ui.button type="submit" size="lg">Aktifkan Versi v{{ $factor->versi }}</x-ui.button>
                </form>
            @endif
        </x-ui.card>
    </div>
</x-app.kaca>
@endsection
