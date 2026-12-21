@php
    use App\Support\Format;

    $emissions = [
        'ef_buang' => ['EF pembuangan awal', 'kg CO₂e/kg', '0.0001', '9999.9999'],
        'ef_virgin' => ['EF bahan primer', 'kg CO₂e/kg', '0.0001', '9999.9999'],
        'ef_proses' => ['EF pemrosesan', 'kg CO₂e/kg', '0.0001', '9999.9999'],
        'ef_trans' => ['EF angkutan', 'kg CO₂e/ton-km', '0.0001', '9999.9999'],
        'substitution_rate' => ['Substitution rate', '0–1', '0.01', '1'],
    ];
    $prices = [
        'harga_virgin_ref' => ['Harga bahan primer pembanding', 'Rp/kg', '0.01', '9999999999.99'],
        'biaya_buang_ref' => ['Biaya buang', 'Rp/kg', '0.01', '9999999999.99'],
    ];
    $samples = [
        'sample_weight' => ['Volume contoh (kg)', '0.01', '9999999999.99'],
        'sample_distance' => ['Jarak pengiriman (km)', '0', '999999.99'],
        'sample_price' => ['Harga kesepakatan contoh (Rp/kg)', '0', '9999999999.99'],
    ];
    $previousCategory = old('categories_id_categories');
    $previousDate = old('berlaku_dari', now('Asia/Jakarta')->toDateString());
@endphp

<div class="grid gap-4 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] xl:items-start">
    <x-ui.card class="min-w-0">
        <form method="POST" action="{{ route('admin.impact-factors.store') }}" class="space-y-5">
            @csrf
            <fieldset class="min-w-0">
                <legend class="text-dash-title mb-3">Kategori & Masa Berlaku</legend>
                @if ($categories->isEmpty())
                    <x-ui.alert variant="warning" class="mb-4">Belum ada kategori material aktif dan non-B3.</x-ui.alert>
                @endif
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field label="Kategori material" for="categories_id_categories" name="categories_id_categories" required>
                        <x-ui.select id="categories_id_categories" name="categories_id_categories" class="min-h-11" required
                                     :aria-describedby="$errors->has('categories_id_categories') ? 'categories_id_categories-error' : null">
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id_categories }}" @selected(is_scalar($previousCategory) && (string) $previousCategory === (string) $category->id_categories)>{{ $category->nama }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>
                    <x-ui.field label="Berlaku mulai" for="berlaku_dari" name="berlaku_dari" required>
                        <x-ui.input id="berlaku_dari" name="berlaku_dari" type="date" min="1000-01-01" max="9999-12-31"
                                    :value="is_string($previousDate) ? $previousDate : ''" required
                                    :aria-describedby="$errors->has('berlaku_dari') ? 'berlaku_dari-error' : null" />
                    </x-ui.field>
                </div>
            </fieldset>

            @foreach (['Faktor Emisi' => $emissions, 'Referensi Biaya' => $prices] as $title => $fields)
                <fieldset class="min-w-0 border-t border-line pt-5" wire:key="impact-{{ array_key_first($fields) }}">
                    <legend class="text-dash-title px-1">{{ $title }}</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($fields as $name => [$label, $unit, $step, $max])
                            <x-ui.field :label="$label.' ('.$unit.')'" :for="$name" :name="$name" required>
                                <x-ui.input :id="$name" :name="$name" type="number" min="0" :max="$max" :step="$step" required
                                            :value="is_scalar($parameters[$name] ?? null) ? $parameters[$name] : ''" wire:model="parameters.{{ $name }}"
                                            :aria-describedby="$errors->has($name) ? $name.'-error' : null" />
                            </x-ui.field>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <div class="flex flex-wrap justify-end gap-2 border-t border-line pt-4">
                <x-ui.button :href="route('admin.impact-factors.index')" variant="secondary" size="lg">Batal</x-ui.button>
                <x-ui.button type="submit" size="lg" :disabled="$categories->isEmpty()" wire:loading.attr="disabled" wire:target="preview">Simpan sebagai Versi Baru</x-ui.button>
            </div>
            <p class="text-body-sm text-on-surface-muted">Versi disimpan Nonaktif. Aktivasi tersedia mulai tanggal berlaku.</p>
        </form>
    </x-ui.card>

    <x-ui.card title="Simulasi Pratinjau Dampak" class="min-w-0 xl:sticky xl:top-6">
        <div class="space-y-3">
            @foreach ($samples as $name => [$label, $min, $max])
                <x-ui.field :label="$label" :for="$name" :name="$name">
                    <x-ui.input :id="$name" type="number" :min="$min" :max="$max" step="0.01"
                                :value="is_scalar($sample[$name] ?? null) ? $sample[$name] : ''" wire:model="sample.{{ $name }}"
                                :invalid="$errors->has($name)" :aria-describedby="$errors->has($name) ? $name.'-error' : null" />
                </x-ui.field>
            @endforeach
            <x-ui.button variant="secondary" size="lg" class="w-full" wire:click="preview" wire:loading.attr="disabled" wire:target="preview">
                <span wire:loading.remove wire:target="preview">Hitung Pratinjau</span>
                <span wire:loading wire:target="preview">Menghitung…</span>
            </x-ui.button>
        </div>

        <div class="mt-4 border-t border-line pt-4">
            <output class="sr-only">
                @if ($estimate !== null)
                    Estimasi tersedia. Emisi bersih ditekan {{ Format::number($estimate['co2e_net_kg'], 2) }} kg CO₂e.
                @elseif ($errors->any())
                    Periksa isian yang ditandai sebelum menghitung pratinjau.
                @endif
            </output>
            @if ($estimate !== null)
                <div wire:dirty.remove>
                    <dl class="divide-y divide-line text-body-sm">
                        @foreach ([
                            'Tonase terdaur ulang' => Format::ton($estimate['tonase_ton'], 3),
                            'Penghematan Seller' => 'Rp '.Format::number($estimate['hemat_seller_rp'], 2),
                            'Penghematan Buyer' => 'Rp '.Format::number($estimate['hemat_buyer_rp'], 2),
                            'Emisi dihindari' => Format::number($estimate['co2e_dihindari_kg'], 2).' kg CO₂e',
                            'Emisi angkutan' => Format::number($estimate['co2e_angkutan_kg'], 2).' kg CO₂e',
                        ] as $label => $value)
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 py-2">
                                <dt class="text-on-surface-muted">{{ $label }}</dt>
                                <dd class="font-medium tabular-nums">{{ $value }}</dd>
                            </div>
                        @endforeach
                        <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 py-3 font-semibold">
                            <dt>Emisi bersih ditekan</dt>
                            <dd class="tabular-nums">{{ Format::number($estimate['co2e_net_kg'], 2) }} kg CO₂e</dd>
                        </div>
                    </dl>
                    <p class="mt-2 text-body-sm text-on-surface-muted">Estimasi berdasarkan parameter dan contoh transaksi.</p>
                </div>
                <p wire:dirty class="text-body-sm text-on-surface-muted">Input berubah. Hitung ulang untuk memperbarui estimasi.</p>
            @elseif ($errors->any())
                <p class="text-body-sm text-on-surface-muted">Periksa isian yang ditandai sebelum menghitung pratinjau.</p>
            @else
                <p class="text-body-sm text-on-surface-muted">Isi faktor emisi dan referensi biaya untuk menghitung estimasi.</p>
            @endif
        </div>
    </x-ui.card>
</div>
