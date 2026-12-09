@use('App\Enums\SupplyFrequency')
@use('App\Enums\SupplyScheduleStatus')
@use('App\Support\Format')

@extends('layouts.app')

@section('title', 'Jadwal Pasokan')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
    <span class="mx-2 text-meta" aria-hidden="true">/</span>
    <span class="text-ink" aria-current="page">Jadwal Pasokan</span>
@endsection

@section('content')
    <x-app.kaca>
        <div class="space-y-6">
            <x-ui.page-header
                title="Jadwal Pasokan Berkala"
                subtitle="Atur jadwal pasokan berulang agar pembeli mengetahui perkiraan ketersediaan material."
            >
                <x-slot:actions>
                    <x-ui.button href="{{ route('seller.schedules.create') }}" variant="primary">
                        + Buat Jadwal
                    </x-ui.button>
                </x-slot:actions>
            </x-ui.page-header>

            @if (session('status'))
                <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
            @endif
            @if (session('error'))
                <x-ui.alert variant="danger">{{ session('error') }}</x-ui.alert>
            @endif

            {{-- Ringkasan Metrik --}}
            <x-ui.summary-strip label="Ringkasan jadwal pasokan" :cols="4" data-rise style="--i: 1">
                <x-ui.kpi
                    label="Jadwal aktif"
                    :value="Format::number($summary['aktif_count'])"
                    helper="Pola pasokan berjalan"
                />
                <x-ui.kpi
                    label="Pasokan berikutnya"
                    :value="$summary['next_date'] ? Format::date($summary['next_date']) : 'â€“'"
                    helper="Tanggal terdekat"
                />
                <x-ui.kpi
                    label="Proyeksi 3 bulan"
                    :value="Format::kg($summary['total_three_month_kg'])"
                    helper="Estimasi total terjadwal"
                />
                <x-ui.kpi
                    label="Dihentikan"
                    :value="Format::number($summary['dihentikan_count'])"
                    helper="Jadwal nonaktif"
                />
            </x-ui.summary-strip>

            {{-- Filter Daftar Jadwal --}}
            <x-ui.card data-rise style="--i: 2">
                <form method="GET" action="{{ route('seller.schedules.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 items-end">
                    <input type="hidden" name="bulan" value="{{ $calendar['current_param'] }}">
                    <x-ui.field label="Cari listing / kategori" for="filter-q">
                        <x-ui.input
                            id="filter-q"
                            name="q"
                            placeholder="Contoh: Cacahan PP, Plastik..."
                            :value="request('q')"
                        />
                    </x-ui.field>
                    <x-ui.field label="Frekuensi" for="filter-frekuensi">
                        <x-ui.select id="filter-frekuensi" name="frekuensi">
                            <option value="">Semua Frekuensi</option>
                            @foreach (SupplyFrequency::cases() as $freq)
                                <option value="{{ $freq->value }}" @selected(request('frekuensi') === $freq->value)>
                                    {{ $freq->label() }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>
                    <x-ui.field label="Status" for="filter-status">
                        <x-ui.select id="filter-status" name="status">
                            <option value="">Semua Status</option>
                            @foreach (SupplyScheduleStatus::cases() as $st)
                                <option value="{{ $st->value }}" @selected(request('status') === $st->value)>
                                    {{ $st->label() }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>
                    <div class="flex gap-2">
                        <x-ui.button type="submit" variant="secondary" class="flex-1">
                            Terapkan Filter
                        </x-ui.button>
                        @if (request()->hasAny(['q', 'frekuensi', 'status', 'listing']))
                            <x-ui.button href="{{ route('seller.schedules.index', ['bulan' => $calendar['current_param']]) }}" variant="secondary">
                                Reset
                            </x-ui.button>
                        @endif
                    </div>
                </form>
            </x-ui.card>


            {{-- Tabel Daftar Jadwal --}}
            <x-ui.card title="Daftar jadwal pasokan" :padding="false" data-rise style="--i: 5">
                @if ($schedules->isEmpty())
                    <div class="px-4 py-10 text-center text-body-md text-meta">
                        Belum ada jadwal pasokan berkala yang tercatat.
                    </div>
                @else
                    <x-ui.table label="Daftar jadwal pasokan berkala">
                        <x-slot:head>
                            <th class="px-4">Listing Material</th>
                            <th class="px-4">Frekuensi</th>
                            <th class="px-4 text-right">Volume / Periode</th>
                            <th class="px-4 text-right">Kapasitas Listing</th>
                            <th class="px-4">Rentang Tanggal</th>
                            <th class="px-4">Status</th>
                            <th class="px-4 text-right">Aksi</th>
                        </x-slot:head>

                        @foreach ($schedules as $schedule)
                            <tr class="border-t border-line hover:bg-primary-soft">
                                <td class="px-4 py-3.5">
                                    @if ($schedule->listing)
                                        <a href="{{ route('seller.listings.show', $schedule->listing) }}" class="font-bold text-ink hover:underline">
                                            {{ $schedule->listing->judul }}
                                        </a>
                                        <div class="text-body-sm text-meta">
                                            {{ $schedule->listing->category?->nama ?? 'â€“' }}
                                        </div>
                                    @else
                                        <span class="text-meta">â€“</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-body-md text-ink">
                                    {{ $schedule->frekuensi?->label() ?? 'â€“' }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-semibold tabular-nums text-ink">
                                    {{ Format::kg($schedule->volume_per_periode_kg) }}
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums text-meta">
                                    {{ $schedule->listing ? Format::kg($schedule->listing->volume_kg) : 'â€“' }}
                                </td>
                                <td class="px-4 py-3.5 text-body-sm text-ink">
                                    <span>{{ Format::date($schedule->mulai) }}</span>
                                    <span class="text-meta">â€“</span>
                                    <span>{{ $schedule->selesai ? Format::date($schedule->selesai) : 'Berkelanjutan' }}</span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <x-ui.badge :variant="$schedule->status->badge()">
                                        {{ $schedule->status->label() }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    @if ($schedule->isActive())
                                        <div class="flex items-center justify-end gap-2">
                                            <x-ui.button href="{{ route('seller.schedules.edit', $schedule) }}" variant="secondary" size="sm">
                                                Ubah
                                            </x-ui.button>
                                            <form
                                                method="POST"
                                                action="{{ route('seller.schedules.stop', $schedule) }}"
                                                onsubmit="return confirm('Hentikan jadwal pasokan ini? Jadwal yang sudah dihentikan tidak dapat diaktifkan kembali.')"
                                            >
                                                @csrf
                                                <x-ui.button type="submit" variant="danger" size="sm">
                                                    Hentikan
                                                </x-ui.button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-body-sm text-meta">Dihentikan</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @endif

                @if ($schedules->hasPages())
                    <div class="border-t border-line px-4 py-3 sm:px-6">
                        {{ $schedules->links() }}
                    </div>
                @endif
            </x-ui.card>
        </div>
    </x-app.kaca>
@endsection
