@extends('layouts.app')

@php
    use App\Support\Format;
    use App\Support\StatusMap;

    $statusKey = 'impact_factors.aktif';
    $hasFilters = $selectedCategory !== null || $selectedStatus !== null;
    $parameters = [
        'ef_buang' => ['EF Buang', 'kg CO₂e/kg', 4],
        'ef_virgin' => ['EF Bahan Primer', 'kg CO₂e/kg', 4],
        'ef_proses' => ['EF Proses', 'kg CO₂e/kg', 4],
        'ef_trans' => ['EF Angkut', 'kg CO₂e/ton-km', 4],
        'substitution_rate' => ['Substitution rate', null, 2],
        'harga_virgin_ref' => ['Harga Referensi', 'Rp/kg', 2],
        'biaya_buang_ref' => ['Biaya Buang', 'Rp/kg', 2],
    ];
@endphp

@section('title', 'Parameter Dampak & Faktor Emisi')

@section('breadcrumb')
    <span>Master Data</span>
    <span class="mx-2" aria-hidden="true">/</span>
    <span class="text-on-surface" aria-current="page">Parameter Dampak</span>
@endsection

@section('content')
<x-app.kaca>
    <x-ui.page-header title="Parameter Dampak & Faktor Emisi" subtitle="Riwayat versi faktor emisi dan referensi biaya per kategori material.">
        <x-slot:actions>
            <x-ui.button :href="route('admin.impact-factors.create')" size="lg">Versi Baru</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card :padding="false">
        <form method="GET" action="{{ route('admin.impact-factors.index') }}" class="grid gap-3 px-4 pt-4 pb-5 sm:flex sm:flex-wrap sm:items-end sm:px-5" aria-label="Filter versi faktor emisi">
            <x-ui.field label="Kategori material" for="impact-category" class="min-w-0 sm:w-56">
                <x-ui.select id="impact-category" name="kategori" class="min-h-11 lg:min-h-10">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id_categories }}" @selected($selectedCategory === $category->id_categories)>{{ $category->nama }}</option>
                    @endforeach
                </x-ui.select>
            </x-ui.field>
            <x-ui.field label="Status versi" for="impact-status" class="sm:w-40">
                <x-ui.select id="impact-status" name="status" class="min-h-11 lg:min-h-10">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected($selectedStatus === 'aktif')>{{ StatusMap::label($statusKey, '1') }}</option>
                    <option value="nonaktif" @selected($selectedStatus === 'nonaktif')>{{ StatusMap::label($statusKey, '0') }}</option>
                </x-ui.select>
            </x-ui.field>
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit" variant="secondary" class="min-h-11 lg:min-h-10">Terapkan</x-ui.button>
                @if ($hasFilters)
                    <x-ui.button :href="route('admin.impact-factors.index')" variant="text" class="min-h-11 px-3 lg:min-h-10">Reset filter</x-ui.button>
                @endif
            </div>
        </form>

        @if ($factors->isEmpty())
            <div class="border-t border-line px-4 py-10 text-center sm:px-5">
                @if ($factors->total() > 0)
                    <p class="font-semibold">Tidak ada versi di halaman ini</p>
                    <x-ui.button :href="$factors->url(1)" variant="text" class="mt-2 min-h-11 px-2">Kembali ke halaman pertama</x-ui.button>
                @elseif ($hasFilters)
                    <p class="font-semibold">Tidak ada versi yang cocok</p>
                    <p class="mt-1 text-body-sm text-on-surface-muted">Ubah kategori atau status untuk melihat versi lain.</p>
                @else
                    <p class="font-semibold">Belum ada versi faktor emisi</p>
                @endif
            </div>
        @else
            <x-ui.table label="Daftar versi faktor emisi" class="hidden border-t border-line xl:block">
                <x-slot:head>
                    <th scope="col" class="px-4 sm:pl-5">Kategori</th>
                    <th scope="col" class="px-2">Versi</th>
                    @foreach ($parameters as $column => [$label, $unit])
                        <th scope="col" class="px-2 py-2 text-right">
                            @switch($column)
                                @case('ef_virgin') EF Primer @break
                                @case('substitution_rate') <abbr title="Substitution rate">SR</abbr> @break
                                @default {{ $label }}
                            @endswitch
                            @if ($unit)
                                <span class="block text-body-sm text-on-surface-muted">{{ $unit }}</span>
                            @endif
                        </th>
                    @endforeach
                    <th scope="col" class="px-2">Berlaku Sejak</th>
                    <th scope="col" class="px-2">Status</th>
                    <th scope="col" class="pr-5 pl-2">Aksi</th>
                </x-slot:head>
                @foreach ($factors as $factor)
                    @php($active = $factor->aktif ? '1' : '0')
                    <tr class="h-14 border-t border-line">
                        <th scope="row" class="min-w-36 max-w-52 px-4 py-3 text-left font-semibold break-words sm:pl-5">{{ $factor->category->nama }}</th>
                        <td class="px-2 py-3 tabular-nums">v{{ $factor->versi }}</td>
                        @foreach ($parameters as $column => [$_label, $_unit, $scale])
                            @php($value = $factor->getAttribute($column))
                            <td class="px-2 py-3 text-right whitespace-nowrap tabular-nums">{{ $value === null ? '–' : Format::number($value, $scale) }}</td>
                        @endforeach
                        <td class="px-2 py-3 whitespace-nowrap">{{ Format::date($factor->berlaku_dari) }}</td>
                        <td class="px-2 py-3"><x-ui.badge :variant="StatusMap::badge($statusKey, $active)">{{ StatusMap::label($statusKey, $active) }}</x-ui.badge></td>
                        <td class="pr-5 pl-2">
                            <x-ui.button variant="text" class="min-h-9 px-2" :href="route('admin.impact-factors.show', $factor)"
                                         :aria-label="'Lihat versi v'.$factor->versi.' '.$factor->category->nama">Lihat</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <ul class="divide-y divide-line border-t border-line px-4 sm:px-5 xl:hidden" aria-label="Daftar versi faktor emisi">
                @foreach ($factors as $factor)
                    @php($active = $factor->aktif ? '1' : '0')
                    <li>
                        <details class="group">
                            <summary class="grid min-h-14 cursor-pointer list-none grid-cols-[minmax(0,1fr)_auto] items-center gap-3 rounded-sm py-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring [&::-webkit-details-marker]:hidden">
                                <span class="min-w-0">
                                    <span class="block font-semibold break-words">{{ $factor->category->nama }}</span>
                                    <span class="mt-1 block text-body-sm text-on-surface-muted">v{{ $factor->versi }} / {{ Format::date($factor->berlaku_dari) }}</span>
                                </span>
                                <span class="flex items-center gap-2">
                                    <x-ui.badge :variant="StatusMap::badge($statusKey, $active)">{{ StatusMap::label($statusKey, $active) }}</x-ui.badge>
                                    <x-ui.icon name="chevron-down" class="size-4 shrink-0 text-on-surface-muted group-open:rotate-180" />
                                </span>
                            </summary>
                            <dl class="divide-y divide-line pb-3 text-body-sm">
                                @foreach ($parameters as $column => [$label, $unit, $scale])
                                    @php($value = $factor->getAttribute($column))
                                    <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 py-2">
                                        <dt class="text-on-surface-muted">{{ $label }}</dt>
                                        <dd class="font-medium tabular-nums">{{ $value === null ? '–' : trim(Format::number($value, $scale).' '.$unit) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                            <x-ui.button variant="text" class="mb-2 min-h-11 px-2" :href="route('admin.impact-factors.show', $factor)"
                                         :aria-label="'Lihat versi v'.$factor->versi.' '.$factor->category->nama">Lihat versi</x-ui.button>
                        </details>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="space-y-3 border-t border-line px-4 py-4 sm:px-5">
            <p class="text-body-sm text-on-surface-muted">Satu versi aktif per kategori. Hasil historis tetap memakai versi saat order selesai.</p>
            @if ($factors->hasPages())
                {{ $factors->links() }}
            @endif
        </div>
    </x-ui.card>
</x-app.kaca>
@endsection
