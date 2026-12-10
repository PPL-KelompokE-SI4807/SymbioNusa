@extends('layouts.app')

@section('title', 'Laporan Verifikasi Mutu')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
    <span class="mx-2 text-on-surface-muted" aria-hidden="true">/</span>
    <span class="text-on-surface" aria-current="page">Laporan Mutu</span>
@endsection

@section('content')
    <div class="space-y-6">
        <x-ui.page-header
            title="Laporan Verifikasi Mutu"
            subtitle="Daftar penugasan inspeksi dan status penyusunan laporan hasil verifikasi mutu."
        />

        @if (session('success'))
            <x-ui.alert variant="success">
                {{ session('success') }}
            </x-ui.alert>
        @endif

        @if (session('error'))
            <x-ui.alert variant="danger">
                {{ session('error') }}
            </x-ui.alert>
        @endif

        {{-- Filter Status Laporan --}}
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button
                :variant="$currentStatus === null ? 'primary' : 'secondary'"
                href="{{ route('inspector.reports.index') }}"
            >
                Semua
            </x-ui.button>
            <x-ui.button
                :variant="$currentStatus === 'BELUM_DIISI' ? 'primary' : 'secondary'"
                href="{{ route('inspector.reports.index', ['status' => 'BELUM_DIISI']) }}"
            >
                Belum Diisi
            </x-ui.button>
            <x-ui.button
                :variant="$currentStatus === 'DRAF' ? 'primary' : 'secondary'"
                href="{{ route('inspector.reports.index', ['status' => 'DRAF']) }}"
            >
                Draf
            </x-ui.button>
            <x-ui.button
                :variant="$currentStatus === 'FINAL' ? 'primary' : 'secondary'"
                href="{{ route('inspector.reports.index', ['status' => 'FINAL']) }}"
            >
                Final
            </x-ui.button>
        </div>

        <x-ui.card :padding="false">
            <x-ui.table label="Daftar Laporan Verifikasi Mutu">
                <x-slot:head>
                    <th scope="col" class="px-6 py-3">No. PO</th>
                    <th scope="col" class="px-6 py-3">Perusahaan Seller</th>
                    <th scope="col" class="px-6 py-3">Kategori Material</th>
                    <th scope="col" class="px-6 py-3">Mode</th>
                    <th scope="col" class="px-6 py-3">Status Laporan</th>
                    <th scope="col" class="px-6 py-3">Hasil Mutu</th>
                    <th scope="col" class="px-6 py-3 text-right">Aksi</th>
                </x-slot:head>

                @forelse ($inspections as $ins)
                    @php
                        $po = $ins->purchaseOrder;
                        $cat = $po?->rfqContract?->listing?->category;
                        $result = $ins->result;
                    @endphp
                    <tr class="border-t border-outline transition-colors hover:bg-background/50">
                        <td class="px-6 py-4 font-medium text-on-surface">
                            PO #{{ $ins->purchase_orders_id_purchase_order }}
                            <span class="block text-body-sm font-normal text-on-surface-muted">Inspeksi #{{ $ins->id_inspection }}</span>
                        </td>
                        <td class="px-6 py-4 text-on-surface">
                            {{ $po?->seller?->nama ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-on-surface-muted">
                            {{ $cat?->nama ?? 'Umum' }}
                        </td>
                        <td class="px-6 py-4">
                            <x-ui.badge :variant="\App\Support\StatusMap::badge('inspections.mode_verifikasi', $ins->mode_verifikasi)">
                                {{ \App\Support\StatusMap::label('inspections.mode_verifikasi', $ins->mode_verifikasi) }}
                            </x-ui.badge>
                        </td>
                        <td class="px-6 py-4">
                            @if ($result)
                                <x-ui.badge :variant="$result->status->badge()">
                                    {{ $result->status->label() }}
                                </x-ui.badge>
                            @else
                                <x-ui.badge variant="warning">Belum diisi</x-ui.badge>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if ($result?->hasil)
                                <x-ui.badge :variant="$result->hasil->badge()">
                                    {{ $result->hasil->label() }}
                                </x-ui.badge>
                            @else
                                <span class="text-body-sm text-on-surface-muted">–</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <x-ui.button
                                :variant="$result?->isFinal() ? 'secondary' : 'primary'"
                                href="{{ route('inspector.reports.show', $ins) }}"
                            >
                                {{ $result?->isFinal() || auth()->user()?->role === 'ADMIN' ? 'Lihat Laporan' : 'Isi Laporan' }}
                            </x-ui.button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-on-surface-muted">
                            <div class="flex flex-col items-center justify-center space-y-2">
                                <x-ui.icon name="flask" class="mx-auto size-8 opacity-40" />
                                <p class="text-body-md font-medium">Belum ada laporan verifikasi mutu.</p>
                                <p class="text-body-sm">Penugasan inspeksi yang tersedia akan muncul di daftar ini.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </x-ui.table>

            @if ($inspections->hasPages())
                <div class="border-t border-outline px-6 py-4">
                    {{ $inspections->links() }}
                </div>
            @endif
        </x-ui.card>
    </div>
@endsection
