@extends('layouts.app')

@section('title', 'Daftar Pantau')

@section('content')
    <x-app.kaca>
        <x-ui.page-header title="Daftar Pantau" subtitle="Pantau listing dan kebutuhan berdasarkan kriteria pilihan Anda.">
            <x-slot:actions>
                <x-ui.button :href="route('watchlists.create')">Tambah Pantauan</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        @if (session('success'))
            <x-ui.alert variant="success" class="mb-4">{{ session('success') }}</x-ui.alert>
        @endif

        <x-ui.card class="mb-4">
            <p class="text-body-sm">Pantauan aktif</p>
            <p class="text-title-lg font-semibold">{{ \App\Support\Format::number($activeCount) }}</p>
        </x-ui.card>

        <x-ui.card class="min-w-0">
            <h2 class="card-title mb-4">Pantauan Saya</h2>

            @if ($watchlists->isEmpty())
                <p class="text-body-sm">Belum ada pantauan. Tambahkan pantauan untuk menyimpan kriteria Anda.</p>
            @else
                <x-ui.table label="Pantauan Saya">
                    <x-slot:head>
                        <th scope="col" class="px-3">Kategori</th>
                        <th scope="col" class="px-3">Wilayah</th>
                        <th scope="col" class="px-3">Volume</th>
                        <th scope="col" class="px-3">Harga</th>
                        <th scope="col" class="px-3">Status</th>
                        <th scope="col" class="px-3">Aksi</th>
                    </x-slot:head>

                    @foreach ($watchlists as $watchlist)
                        @php($criteria = $watchlist->kriteria ?? [])
                        <tr class="border-t border-outline-variant">
                            <td class="px-3 py-2">{{ isset($criteria['kategori']) ? ($categories[$criteria['kategori']] ?? 'Kategori tidak tersedia') : 'Semua kategori' }}</td>
                            <td class="px-3 py-2">{{ $criteria['wilayah'] ?? 'Semua wilayah' }}</td>
                            <td class="px-3 py-2">
                                @if (isset($criteria['volume_min']))
                                    Min. {{ \App\Support\Format::kg($criteria['volume_min'], 2) }}
                                @endif
                                @if (isset($criteria['volume_max']))
                                    Maks. {{ \App\Support\Format::kg($criteria['volume_max'], 2) }}
                                @endif
                                @if (! isset($criteria['volume_min']) && ! isset($criteria['volume_max']))
                                    Semua volume
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                @if (isset($criteria['harga_min']))
                                    Min. {{ \App\Support\Format::rupiah($criteria['harga_min']) }}/kg
                                @endif
                                @if (isset($criteria['harga_max']))
                                    Maks. {{ \App\Support\Format::rupiah($criteria['harga_max']) }}/kg
                                @endif
                                @if (! isset($criteria['harga_min']) && ! isset($criteria['harga_max']))
                                    Semua harga
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                <x-ui.badge :variant="$watchlist->aktif ? 'success' : 'neutral'">{{ $watchlist->aktif ? 'Aktif' : 'Nonaktif' }}</x-ui.badge>
                            </td>
                            <td class="px-3 py-2">
                                <div class="flex gap-2">
                                    <x-ui.button variant="secondary" :href="route('watchlists.edit', $watchlist)">Ubah</x-ui.button>
                                    <form method="POST" action="{{ route('watchlists.destroy', $watchlist) }}" x-on:submit="if (! confirm('Hapus pantauan ini?')) $event.preventDefault()">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="danger">Hapus</x-ui.button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <div class="mt-4">{{ $watchlists->links() }}</div>
            @endif
        </x-ui.card>
    </x-app.kaca>
@endsection
