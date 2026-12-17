@extends('layouts.app')

@php
    $title = $watchlist->exists ? 'Ubah Pantauan' : 'Tambah Pantauan';
    $criteria = $watchlist->criteria();
    $ids = $watchlist->categoryIds();
    $selected = old('kriteria.kategori', count($ids) > 1 ? 'keep' : ($ids[0] ?? ''));
@endphp

@section('title', $title)

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
    <span class="mx-2 text-on-surface-muted" aria-hidden="true">/</span>
    <a href="{{ route('watchlists.index') }}" class="hover:underline">Daftar Pantau</a>
    <span class="mx-2 text-on-surface-muted" aria-hidden="true">/</span>
    <span class="text-on-surface" aria-current="page">{{ $title }}</span>
@endsection

@section('content')
    <x-app.kaca>
        <x-ui.page-header :title="$title" subtitle="Atur kriteria untuk mendapat peringatan saat ada publikasi yang cocok." />

        <div class="grid gap-4 lg:grid-cols-3">
            <x-ui.card class="min-w-0 lg:col-span-2">
                <h2 class="card-title mb-4">Kriteria Pantauan</h2>
                <form method="POST" action="{{ $watchlist->exists ? route('watchlists.update', $watchlist) : route('watchlists.store') }}" class="space-y-4">
                    @csrf
                    @if ($watchlist->exists)
                        @method('PUT')
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field label="Kategori material" for="kategori" name="kriteria.kategori">
                            <x-ui.select id="kategori" name="kriteria[kategori]" :aria-invalid="$errors->has('kriteria.kategori') ? 'true' : 'false'">
                                <option value="">Semua kategori</option>
                                @if (count($ids) > 1)
                                    <option value="keep" @selected($selected === 'keep')>
                                        {{ implode(', ', array_map(fn ($id) => $categories[$id] ?? 'Kategori tidak tersedia', $ids)) }}
                                    </option>
                                @endif
                                @foreach ($categories as $id => $name)
                                    <option value="{{ $id }}" @selected(is_scalar($selected) && (string) $selected === (string) $id)>{{ $name }}</option>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>

                        <x-ui.field label="Wilayah" for="wilayah" name="kriteria.wilayah">
                            <x-ui.input id="wilayah" name="kriteria[wilayah]" :value="old('kriteria.wilayah', $criteria['wilayah'] ?? '')" maxlength="150" :invalid="$errors->has('kriteria.wilayah')" />
                        </x-ui.field>

                        @foreach (['volume_min' => 'Volume minimum (kg)', 'volume_max' => 'Volume maksimum (kg)', 'harga_min' => 'Harga minimum (Rp/kg)', 'harga_max' => 'Harga maksimum (Rp/kg)'] as $key => $label)
                            <x-ui.field :label="$label" :for="$key" :name="'kriteria.'.$key">
                                <x-ui.input :id="$key" :name="'kriteria['.$key.']'" type="number" min="0" step="any" :value="old('kriteria.'.$key, $criteria[$key] ?? '')" :invalid="$errors->has('kriteria.'.$key)" />
                            </x-ui.field>
                        @endforeach
                    </div>

                    @error('kriteria')
                        <x-ui.alert variant="error">{{ $message }}</x-ui.alert>
                    @enderror

                    <x-ui.field label="Pantauan aktif" for="aktif" name="aktif">
                        <input type="hidden" name="aktif" value="0">
                        <input id="aktif" type="checkbox" name="aktif" value="1" @checked(old('aktif', $watchlist->aktif)) class="size-5 accent-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">
                    </x-ui.field>

                    <div class="flex flex-wrap justify-end gap-2">
                        <x-ui.button :href="route('watchlists.index')" variant="secondary">Batal</x-ui.button>
                        <x-ui.button type="submit">Simpan Pantauan</x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card class="self-start">
                <h2 class="card-title mb-2">Aturan &amp; Info</h2>
                <ul class="list-disc space-y-1 pl-5 text-body-sm">
                    <li>Kosongkan kriteria yang tidak dibatasi.</li>
                    <li>Pantauan nonaktif tidak mengirim notifikasi.</li>
                    <li>Kriteria dapat diubah kapan saja.</li>
                </ul>
            </x-ui.card>
        </div>
    </x-app.kaca>
@endsection
