@use('App\Support\Format')

@extends('layouts.app')

@section('title', 'Catatan Kepatuhan DLH')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
    <span class="mx-2 text-meta" aria-hidden="true">/</span>
    <span class="text-ink" aria-current="page">Catatan Kepatuhan DLH</span>
@endsection

@section('content')
    <x-app.kaca>
        <div class="space-y-6">
            <x-ui.page-header
                title="Catatan Kepatuhan DLH"
                :subtitle="'Riwayat temuan dan peringatan pengawasan DLH untuk '.($company?->nama ?? 'perusahaan Anda').'.'"
            />

            <x-ui.summary-strip label="Ringkasan catatan kepatuhan perusahaan" :cols="4" data-rise style="--i: 1">
                <x-ui.kpi label="Total catatan" :value="Format::number($summary['total'])" />
                <x-ui.kpi label="Temuan & Peringatan" :value="Format::number($summary['temuan'] + $summary['peringatan'])" />
                <x-ui.kpi label="Ditindaklanjuti" :value="Format::number($summary['ditindaklanjuti'])" />
                <x-ui.kpi label="Selesai" :value="Format::number($summary['selesai'])" />
            </x-ui.summary-strip>

            <x-ui.card data-rise style="--i: 2">
                <form method="GET" action="{{ route('compliance-notes.index') }}" class="flex flex-wrap items-end gap-3">
                    <div class="w-full sm:w-64">
                        <x-ui.field label="Status tindak lanjut" for="company-filter-status">
                            <x-ui.select id="company-filter-status" name="status">
                                <option value="">Semua status</option>
                                @foreach ($statuses as $statusOption)
                                    <option value="{{ $statusOption->value }}" @selected($currentStatus === $statusOption->value)>
                                        {{ $statusOption->label() }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>
                    </div>
                    <x-ui.button type="submit" variant="primary">Terapkan</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('compliance-notes.index')">Reset</x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card title="Daftar Catatan Perusahaan" :padding="false" data-rise style="--i: 3">
                @if ($notes->isEmpty())
                    <div class="px-6 py-12 text-center">
                        <p class="text-body-md font-semibold text-ink">Tidak ada catatan pengawasan DLH.</p>
                        <p class="mt-1 text-body-sm text-meta">Perusahaan Anda belum memiliki temuan atau peringatan yang tercatat.</p>
                    </div>
                @else
                    <div class="hidden lg:block">
                        <x-ui.table label="Daftar catatan kepatuhan perusahaan">
                            <x-slot:head>
                                <th scope="col" class="px-4 py-3">ID</th>
                                <th scope="col" class="px-4 py-3">Jenis</th>
                                <th scope="col" class="px-4 py-3">Deskripsi</th>
                                <th scope="col" class="px-4 py-3">Tenggat</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                            </x-slot:head>

                            @foreach ($notes as $note)
                                <tr class="border-t border-line align-top">
                                    <td class="px-4 py-3.5 font-semibold text-ink tabular-nums">#{{ $note->id_compliance_note }}</td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <x-ui.badge :variant="$note->jenis->badge()">{{ $note->jenis->label() }}</x-ui.badge>
                                    </td>
                                    <td class="max-w-md px-4 py-3.5 text-body-sm text-ink">
                                        <p class="line-clamp-2 break-words">{{ $note->deskripsi }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap tabular-nums text-body-sm text-ink">{{ Format::date($note->tenggat) }}</td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <x-ui.badge :variant="$note->status_tindak_lanjut->badge()">{{ $note->status_tindak_lanjut->label() }}</x-ui.badge>
                                    </td>
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                        <x-ui.button variant="secondary" :href="route('compliance-notes.show', $note)">Detail</x-ui.button>
                                    </td>
                                </tr>
                            @endforeach
                        </x-ui.table>
                    </div>

                    <div class="space-y-3 p-4 lg:hidden">
                        @foreach ($notes as $note)
                            <article class="glass-row space-y-2.5 rounded-[16px] border border-line bg-field p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-semibold text-ink tabular-nums">Catatan #{{ $note->id_compliance_note }}</span>
                                    <x-ui.badge :variant="$note->status_tindak_lanjut->badge()">{{ $note->status_tindak_lanjut->label() }}</x-ui.badge>
                                </div>
                                <p class="text-body-sm text-ink break-words">{{ $note->deskripsi }}</p>
                                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2 text-body-sm">
                                    <span class="text-meta tabular-nums">{{ $note->jenis->label() }} · Tenggat {{ Format::date($note->tenggat) }}</span>
                                    <x-ui.button variant="secondary" :href="route('compliance-notes.show', $note)">Detail</x-ui.button>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if ($notes->hasPages())
                        <div class="border-t border-line px-6 py-4">
                            {{ $notes->links() }}
                        </div>
                    @endif
                @endif
            </x-ui.card>
        </div>
    </x-app.kaca>
@endsection
