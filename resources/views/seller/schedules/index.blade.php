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
        <div
            class="space-y-6"
            x-data="{
                stopDialog: {
                    open: false,
                    action: '',
                    listing: '',
                    period: '',
                    volume: '',
                    triggerEl: null,
                },
                openStopDialog(payload, triggerEl) {
                    this.stopDialog = {
                        open: true,
                        action: payload.action,
                        listing: payload.listing,
                        period: payload.period,
                        volume: payload.volume,
                        triggerEl: triggerEl || null,
                    };
                    this.$nextTick(() => this.$refs.cancelStopBtn?.focus());
                },
                closeStopDialog() {
                    const trigger = this.stopDialog.triggerEl;
                    this.stopDialog.open = false;
                    this.$nextTick(() => trigger?.focus());
                },
                handleStopDialogKeydown(event) {
                    if (!this.stopDialog.open) return;
                    if (event.key === 'Escape') {
                        event.preventDefault();
                        this.closeStopDialog();
                        return;
                    }
                    if (event.key === 'Tab') {
                        const first = this.$refs.cancelStopBtn;
                        const last = this.$refs.confirmStopBtn;
                        if (!first || !last) return;
                        if (event.shiftKey && document.activeElement === first) {
                            event.preventDefault();
                            last.focus();
                        } else if (!event.shiftKey && document.activeElement === last) {
                            event.preventDefault();
                            first.focus();
                        }
                    }
                }
            }"
            @keydown.window="handleStopDialogKeydown($event)"
        >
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
                    :value="$summary['next_date'] ? Format::date($summary['next_date']) : '–'"
                    helper="Tanggal terdekat"
                />
                <x-ui.kpi
                    label="Proyeksi 3 bulan"
                    :value="Format::kgDecimal($summary['total_three_month_kg'])"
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

            {{-- Kalender Bulanan & Proyeksi Volume 3 Bulan --}}
            <div class="dash-grid grid gap-6 lg:grid-cols-12">
                <x-ui.card :title="'Kalender Pasokan · ' . $calendar['month_label']" class="lg:col-span-7" data-rise style="--i: 3">
                    <x-slot:actions>
                        <div class="flex items-center gap-2">
                            <x-ui.button
                                href="{{ route('seller.schedules.index', array_merge(request()->query(), ['bulan' => $calendar['prev_param']])) }}"
                                variant="secondary"
                                size="sm"
                                aria-label="Bulan sebelumnya"
                            >
                                ← Sebelumnya
                            </x-ui.button>
                            <x-ui.button
                                href="{{ route('seller.schedules.index', array_merge(request()->query(), ['bulan' => $calendar['next_param']])) }}"
                                variant="secondary"
                                size="sm"
                                aria-label="Bulan berikutnya"
                            >
                                Berikutnya →
                            </x-ui.button>
                        </div>
                    </x-slot:actions>

                    {{-- Tampilan Agenda Ringkas untuk Layar Sempit (< 640 px) --}}
                    @php
                        $agendaDays = collect($calendar['weeks'])
                            ->flatten(1)
                            ->filter(fn ($d) => $d['in_month'] && $d['events'] !== []);
                    @endphp
                    <div class="space-y-2 sm:hidden">
                        @forelse ($agendaDays as $day)
                            <div class="rounded-[14px] border border-line bg-field p-3">
                                <p class="text-label-sm font-bold text-ink">
                                    Tanggal {{ $day['day'] }} {{ $calendar['month_label'] }}
                                    @if ($day['is_today'])
                                        <span class="ml-1 text-primary">(Hari ini)</span>
                                    @endif
                                </p>
                                <ul class="mt-2 space-y-1.5">
                                    @foreach ($day['events'] as $ev)
                                        <li class="flex items-center justify-between gap-2 text-body-sm">
                                            <span class="truncate font-medium text-ink">{{ $ev['judul'] }}</span>
                                            <span class="shrink-0 tabular-nums text-meta">{{ Format::kgDecimal($ev['volume_kg']) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @empty
                            <p class="py-6 text-center text-body-sm text-meta">
                                Belum ada jadwal pasokan aktif pada bulan {{ $calendar['month_label'] }}.
                            </p>
                        @endforelse
                    </div>

                    {{-- Tampilan Kisi Kalender Desktop / Tablet (>= 640 px) --}}
                    <div class="hidden sm:block">
                        <div class="grid grid-cols-7 gap-px overflow-hidden rounded-[14px] border border-line bg-line">
                            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayName)
                                <div class="bg-field px-2 py-2 text-center text-label-sm font-semibold text-meta">
                                    {{ $dayName }}
                                </div>
                            @endforeach
                            @foreach ($calendar['weeks'] as $week)
                                @foreach ($week as $day)
                                    <div @class([
                                        'min-h-[84px] p-2 transition-colors',
                                        'bg-surface' => $day['in_month'] && ! $day['is_today'],
                                        'bg-primary-soft' => $day['is_today'],
                                        'bg-field opacity-60' => ! $day['in_month'],
                                    ])>
                                        <div class="flex items-center justify-between">
                                            <span @class([
                                                'text-label-sm tabular-nums',
                                                'font-bold text-primary' => $day['is_today'],
                                                'font-semibold text-ink' => $day['in_month'] && ! $day['is_today'],
                                                'text-meta' => ! $day['in_month'],
                                            ])>
                                                {{ $day['day'] }}
                                            </span>
                                        </div>
                                        @if ($day['events'] !== [])
                                            <div class="mt-1.5 space-y-1">
                                                @foreach (array_slice($day['events'], 0, 2) as $ev)
                                                    <div
                                                        class="truncate rounded-[6px] border border-line-strong bg-primary-soft px-1.5 py-0.5 text-[12px] font-medium text-primary"
                                                        title="{{ $ev['judul'] }} · {{ Format::kgDecimal($ev['volume_kg']) }} ({{ $ev['frekuensi'] }})"
                                                    >
                                                        {{ Format::kgDecimal($ev['volume_kg']) }} · {{ $ev['judul'] }}
                                                    </div>
                                                @endforeach
                                                @if (count($day['events']) > 2)
                                                    <div class="text-[12px] font-medium text-meta">
                                                        +{{ count($day['events']) - 2 }} lainnya
                                                    </div>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                </x-ui.card>

                <x-ui.card title="Proyeksi volume 3 bulan" class="lg:col-span-5" data-rise style="--i: 4">
                    <p class="mb-4 text-body-sm text-meta">
                        Estimasi total volume dari seluruh jadwal berstatus Aktif pada periode mendatang.
                    </p>
                    <div class="space-y-4">
                        @foreach ($projection as $row)
                            <div class="rounded-[14px] border border-line bg-field p-3.5">
                                <div class="flex items-baseline justify-between gap-2">
                                    <div>
                                        <p class="text-label-md font-bold text-ink">{{ $row['label'] }}</p>
                                        <p class="text-body-sm text-meta">{{ Format::number($row['occurrences']) }} kali pasokan</p>
                                    </div>
                                    <p class="text-label-md font-bold tabular-nums text-primary">
                                        {{ Format::kgDecimal($row['total_kg']) }}
                                    </p>
                                </div>
                                <div class="mt-2.5 h-2.5 w-full overflow-hidden rounded-full bg-track" role="progressbar" aria-valuenow="{{ $row['pct'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Proyeksi {{ $row['label'] }}">
                                    <div class="h-full rounded-full bg-primary transition-[width] duration-700" style="width: {{ $row['pct'] }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-5 rounded-[14px] border border-line bg-field p-3.5 text-body-sm text-meta">
                        <strong class="text-ink">Catatan:</strong> Jadwal pasokan membantu pembeli melihat perkiraan kontinuitas material. Perubahan jadwal tidak memengaruhi kontrak RFQ atau Purchase Order yang sudah dipesan sebelumnya.
                    </div>
                </x-ui.card>
            </div>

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
                                            {{ $schedule->listing->category?->nama ?? '–' }}
                                        </div>
                                    @else
                                        <span class="text-meta">–</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-body-md text-ink">
                                    {{ $schedule->frekuensi?->label() ?? '–' }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-semibold tabular-nums text-ink">
                                    {{ Format::kgDecimal($schedule->volume_per_periode_kg) }}
                                </td>
                                <td class="px-4 py-3.5 text-right tabular-nums text-meta">
                                    {{ $schedule->listing ? Format::kgDecimal($schedule->listing->volume_kg) : '–' }}
                                </td>
                                <td class="px-4 py-3.5 text-body-sm text-ink">
                                    <span>{{ Format::date($schedule->mulai) }}</span>
                                    <span class="text-meta">–</span>
                                    <span>{{ $schedule->selesai ? Format::date($schedule->selesai) : 'Berkelanjutan' }}</span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <x-ui.badge :variant="$schedule->status->badge()">
                                        {{ $schedule->status->label() }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    @if ($schedule->isActive())
                                        @php
                                            $stopPayload = [
                                                'action' => route('seller.schedules.stop', $schedule),
                                                'listing' => $schedule->listing?->judul ?? 'Listing Material',
                                                'period' => ($schedule->frekuensi?->label() ?? 'Jadwal').' · '.Format::date($schedule->mulai).' – '.($schedule->selesai ? Format::date($schedule->selesai) : 'Berkelanjutan'),
                                                'volume' => Format::kgDecimal($schedule->volume_per_periode_kg).' / periode',
                                            ];
                                        @endphp
                                        <div class="flex items-center justify-end gap-2">
                                            <x-ui.button href="{{ route('seller.schedules.edit', $schedule) }}" variant="secondary" size="sm">
                                                Ubah
                                            </x-ui.button>
                                            <x-ui.button
                                                type="button"
                                                variant="danger"
                                                size="sm"
                                                data-stop-payload="{{ json_encode($stopPayload, JSON_THROW_ON_ERROR) }}"
                                                x-on:click="openStopDialog(JSON.parse($el.dataset.stopPayload), $el)"
                                            >
                                                Hentikan
                                            </x-ui.button>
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

            {{-- Dialog Konfirmasi Kaca Penghentian Jadwal --}}
            <div
                x-show="stopDialog.open"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                role="dialog"
                aria-modal="true"
                aria-labelledby="stop-schedule-title"
                aria-describedby="stop-schedule-desc"
            >
                <div
                    class="fixed inset-0 bg-ink/40 backdrop-blur-sm"
                    aria-hidden="true"
                    @click="closeStopDialog()"
                ></div>

                <div class="relative z-10 w-full max-w-md rounded-[20px] border border-line bg-surface p-6 shadow-xl">
                    <h2 id="stop-schedule-title" class="text-title-md font-bold text-ink">
                        Hentikan jadwal pasokan?
                    </h2>
                    <p id="stop-schedule-desc" class="mt-2 text-body-sm text-meta">
                        Jadwal yang sudah dihentikan <strong class="text-ink">tidak dapat diaktifkan kembali</strong> dan tidak akan muncul sebagai pasokan aktif bagi pembeli.
                    </p>

                    <div class="mt-4 rounded-[14px] border border-line bg-field p-3.5 text-body-sm space-y-1">
                        <p class="font-bold text-ink" x-text="stopDialog.listing"></p>
                        <p class="text-meta" x-text="stopDialog.period"></p>
                        <p class="font-semibold tabular-nums text-ink" x-text="stopDialog.volume"></p>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-end gap-2">
                        <x-ui.button
                            type="button"
                            variant="secondary"
                            x-ref="cancelStopBtn"
                            @click="closeStopDialog()"
                        >
                            Batal
                        </x-ui.button>

                        <form method="POST" :action="stopDialog.action">
                            @csrf
                            <x-ui.button
                                type="submit"
                                variant="danger"
                                x-ref="confirmStopBtn"
                            >
                                Hentikan
                            </x-ui.button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </x-app.kaca>
@endsection
