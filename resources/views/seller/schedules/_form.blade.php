@use('App\Enums\SupplyFrequency')
@use('App\Support\Format')

@php
    $isEdit = isset($schedule);
    $defaultFreq = old('frekuensi', $isEdit ? $schedule->frekuensi?->value : SupplyFrequency::MINGGUAN->value);
    $defaultVolume = old('volume_per_periode_kg', $isEdit ? $schedule->volume_per_periode_kg : '');
    $defaultMulai = old('mulai', $isEdit ? $schedule->mulai?->toDateString() : now()->addDay()->toDateString());
    $defaultSelesai = old('selesai', $isEdit ? $schedule->selesai?->toDateString() : '');
    $listingMap = isset($listings)
        ? $listings->mapWithKeys(fn ($item) => [
            (string) $item->id_listings => [
                'judul' => $item->judul,
                'volume_kg' => (float) $item->volume_kg,
                'stok_kg' => (float) $item->stok_kg,
                'kategori' => $item->category?->nama ?? '-',
            ],
        ])->all()
        : [
            (string) $schedule->listings_id_listings => [
                'judul' => $schedule->listing?->judul ?? '-',
                'volume_kg' => (float) ($schedule->listing?->volume_kg ?? 0),
                'stok_kg' => (float) ($schedule->listing?->stok_kg ?? 0),
                'kategori' => $schedule->listing?->category?->nama ?? '-',
            ],
        ];
    $defaultListingId = (string) old(
        'listings_id_listings',
        $isEdit ? $schedule->listings_id_listings : ($selectedListingId ?? '')
    );
@endphp

<div
    class="dash-grid grid gap-6 lg:grid-cols-12"
    x-data="{
        listingId: '{{ $defaultListingId }}',
        frekuensi: '{{ $defaultFreq }}',
        volume: '{{ $defaultVolume }}',
        mulai: '{{ $defaultMulai }}',
        selesai: '{{ $defaultSelesai }}',
        listings: @js($listingMap),
        get selectedListing() {
            return this.listings[this.listingId] ?? null;
        },
        get previewDates() {
            if (!this.mulai || !this.frekuensi) return [];
            const start = new Date(this.mulai + 'T00:00:00');
            if (isNaN(start.getTime())) return [];
            const end = this.selesai ? new Date(this.selesai + 'T00:00:00') : null;
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const effectiveStart = start > today ? start : today;
            const out = [];
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            for (let step = 0; step < 60 && out.length < 4; step++) {
                const cur = new Date(start.getTime());
                if (this.frekuensi === 'MINGGUAN') {
                    cur.setDate(start.getDate() + step * 7);
                } else {
                    const targetMonth = start.getMonth() + step;
                    const temp = new Date(start.getFullYear(), targetMonth, 1);
                    const lastDay = new Date(temp.getFullYear(), temp.getMonth() + 1, 0).getDate();
                    cur.setFullYear(temp.getFullYear(), temp.getMonth(), Math.min(start.getDate(), lastDay));
                }
                if (end && cur > end) break;
                if (cur >= effectiveStart) {
                    out.push(cur.getDate() + ' ' + months[cur.getMonth()] + ' ' + cur.getFullYear());
                }
            }
            return out;
        }
    }"
>
    <x-ui.card title="Konfigurasi Jadwal" class="lg:col-span-8" data-rise style="--i: 1">
        <form method="POST" action="{{ $action }}" class="space-y-5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            @if ($isEdit)
                <div class="rounded-[14px] border border-line bg-field p-4">
                    <p class="text-label-sm text-meta">Listing Material</p>
                    <p class="mt-0.5 text-label-md font-bold text-ink">{{ $schedule->listing?->judul }}</p>
                    <p class="mt-0.5 text-body-sm text-meta">
                        {{ $schedule->listing?->category?->nama ?? '–' }} · Kapasitas diumumkan:
                        <strong class="text-ink">{{ Format::kgDecimal($schedule->listing?->volume_kg) }}</strong>
                    </p>
                </div>
            @else
                <x-ui.field label="Listing material" for="listings_id_listings" name="listings_id_listings" helper="Hanya listing milik perusahaan Anda yang belum diarsipkan." required>
                    <x-ui.select id="listings_id_listings" name="listings_id_listings" x-model="listingId">
                        <option value="">Pilih listing material...</option>
                        @foreach ($listings as $item)
                            <option value="{{ $item->id_listings }}" @selected((string) $defaultListingId === (string) $item->id_listings)>
                                {{ $item->judul }} (Kapasitas {{ Format::kgDecimal($item->volume_kg) }})
                            </option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>
            @endif

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-ui.field label="Frekuensi pasokan" for="frekuensi" name="frekuensi" required>
                    <x-ui.select id="frekuensi" name="frekuensi" x-model="frekuensi">
                        @foreach (SupplyFrequency::cases() as $freq)
                            <option value="{{ $freq->value }}" @selected($defaultFreq === $freq->value)>
                                {{ $freq->label() }}
                            </option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field
                    label="Volume per periode (kg)"
                    for="volume_per_periode_kg"
                    name="volume_per_periode_kg"
                    helper="Tidak boleh melebihi kapasitas listing yang diumumkan."
                    required
                >
                    <x-ui.input
                        id="volume_per_periode_kg"
                        name="volume_per_periode_kg"
                        type="number"
                        step="0.01"
                        min="0.01"
                        placeholder="Contoh: 500"
                        x-model="volume"
                        :value="$defaultVolume"
                    />
                </x-ui.field>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-ui.field
                    label="Tanggal mulai"
                    for="mulai"
                    name="mulai"
                    helper="Menentukan hari/tanggal berulang pada tiap periode."
                    required
                >
                    <x-ui.input
                        id="mulai"
                        name="mulai"
                        type="date"
                        x-model="mulai"
                        :value="$defaultMulai"
                    />
                </x-ui.field>

                <x-ui.field
                    label="Tanggal berakhir (opsional)"
                    for="selesai"
                    name="selesai"
                    helper="Kosongkan jika jadwal berjalan berkelanjutan."
                >
                    <x-ui.input
                        id="selesai"
                        name="selesai"
                        type="date"
                        x-model="selesai"
                        :value="$defaultSelesai"
                    />
                </x-ui.field>
            </div>

            <div class="flex flex-wrap justify-end gap-3 border-t border-line pt-4">
                <x-ui.button href="{{ route('seller.schedules.index') }}" variant="secondary">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="primary">
                    Simpan Jadwal
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <div class="space-y-6 lg:col-span-4">
        <x-ui.card title="Aturan Jadwal" data-rise style="--i: 2">
            <ul class="space-y-2.5 text-body-sm text-meta">
                <li>• Volume per periode maksimal sebesar kapasitas listing yang diumumkan.</li>
                <li>• Jadwal berulang otomatis mengikuti hari atau tanggal dari tanggal mulai.</li>
                <li>• <strong class="text-ink">Perubahan jadwal tidak memengaruhi periode yang sudah dipesan</strong> pada kontrak RFQ maupun Purchase Order.</li>
            </ul>
            <template x-if="selectedListing">
                <div class="mt-4 rounded-[14px] border border-line bg-field p-3 text-body-sm">
                    <p class="text-meta">Kapasitas listing terpilih</p>
                    <p class="mt-0.5 font-bold tabular-nums text-ink" x-text="selectedListing.volume_kg.toLocaleString('id-ID') + ' kg'"></p>
                </div>
            </template>
        </x-ui.card>

        <x-ui.card title="Pratinjau 4 Periode Berikutnya" data-rise style="--i: 3">
            <template x-if="previewDates.length > 0">
                <ul class="space-y-2">
                    <template x-for="(dateLabel, idx) in previewDates" :key="idx">
                        <li class="flex items-center justify-between rounded-[12px] border border-line bg-field px-3 py-2 text-body-sm">
                            <span class="font-semibold text-ink" x-text="dateLabel"></span>
                            <span class="tabular-nums text-meta" x-text="volume ? Number(volume).toLocaleString('id-ID') + ' kg' : '–'"></span>
                        </li>
                    </template>
                </ul>
            </template>
            <template x-if="previewDates.length === 0">
                <p class="text-body-sm text-meta">
                    @if (! empty($previewDates))
                        Menampilkan perkiraan periode berikutnya.
                    @else
                        Pilih tanggal mulai dan frekuensi untuk melihat pratinjau periode.
                    @endif
                </p>
            </template>
        </x-ui.card>
    </div>
</div>
