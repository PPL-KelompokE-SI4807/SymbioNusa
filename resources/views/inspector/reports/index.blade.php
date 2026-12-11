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

        <x-ui.summary-strip label="Ringkasan laporan verifikasi mutu" :cols="4">
            <x-ui.kpi
                label="Belum diisi"
                :value="$summaryCounts['belum_diisi']"
                caption="Menunggu pengisian"
                :tone="$summaryCounts['belum_diisi'] > 0 ? 'warning' : 'plain'"
            />
            <x-ui.kpi
                label="Draf"
                :value="$summaryCounts['draf']"
                caption="Sedang disusun"
            />
            <x-ui.kpi
                label="Final · Lolos"
                :value="$summaryCounts['lulus']"
                caption="Memenuhi ambang mutu"
                tone="success"
            />
            <x-ui.kpi
                label="Final · Tidak lolos"
                :value="$summaryCounts['gagal']"
                caption="Melewati batas toleransi"
                :tone="$summaryCounts['gagal'] > 0 ? 'danger' : 'plain'"
            />
        </x-ui.summary-strip>

        {{-- Filter Status Laporan & Pencarian --}}
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button
                    :variant="$currentStatus === null ? 'primary' : 'secondary'"
                    href="{{ route('inspector.reports.index', array_filter(['search' => $search, 'hasil' => $currentOutcome])) }}"
                >
                    Semua
                </x-ui.button>
                <x-ui.button
                    :variant="$currentStatus === 'BELUM_DIISI' ? 'primary' : 'secondary'"
                    href="{{ route('inspector.reports.index', array_filter(['status' => 'BELUM_DIISI', 'search' => $search])) }}"
                >
                    Belum Diisi
                </x-ui.button>
                <x-ui.button
                    :variant="$currentStatus === 'DRAF' ? 'primary' : 'secondary'"
                    href="{{ route('inspector.reports.index', array_filter(['status' => 'DRAF', 'search' => $search])) }}"
                >
                    Draf
                </x-ui.button>
                <x-ui.button
                    :variant="$currentStatus === 'FINAL' ? 'primary' : 'secondary'"
                    href="{{ route('inspector.reports.index', array_filter(['status' => 'FINAL', 'search' => $search, 'hasil' => $currentOutcome])) }}"
                >
                    Final
                </x-ui.button>
            </div>

            <form method="GET" action="{{ route('inspector.reports.index') }}" class="flex flex-wrap items-center gap-2">
                @if ($currentStatus)
                    <input type="hidden" name="status" value="{{ $currentStatus }}" />
                @endif
                <div class="w-full sm:w-56">
                    <x-ui.input
                        type="search"
                        name="search"
                        value="{{ $search ?? '' }}"
                        placeholder="Cari No. PO, Seller, kategori..."
                        aria-label="Cari laporan mutu"
                    />
                </div>
                <div class="w-full sm:w-40">
                    <x-ui.select name="hasil" aria-label="Filter hasil mutu">
                        <option value="">Semua hasil</option>
                        <option value="LULUS" @selected($currentOutcome === 'LULUS')>Lolos</option>
                        <option value="GAGAL" @selected($currentOutcome === 'GAGAL')>Tidak lolos</option>
                    </x-ui.select>
                </div>
                <x-ui.button type="submit" variant="secondary">
                    Filter
                </x-ui.button>
                @if ($search || $currentOutcome || $currentStatus)
                    <x-ui.button variant="text" href="{{ route('inspector.reports.index') }}">
                        Reset
                    </x-ui.button>
                @endif
            </form>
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
