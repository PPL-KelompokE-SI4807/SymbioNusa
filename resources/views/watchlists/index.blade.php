@extends('layouts.app')

@section('title', 'Daftar Pantau')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
    <span class="mx-2 text-on-surface-muted" aria-hidden="true">/</span>
    <span class="text-on-surface" aria-current="page">Daftar Pantau</span>
@endsection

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

        <x-ui.summary-strip label="Ringkasan daftar pantau" :cols="3" class="mb-4">
            <x-ui.kpi label="Pantauan aktif" :value="\App\Support\Format::number($activeCount)" />
            <x-ui.kpi label="Notifikasi belum dibaca" :value="\App\Support\Format::number($unreadCount)" />
            <x-ui.kpi label="Cocok 7 hari terakhir" :value="\App\Support\Format::number($recentMatchCount)" />
        </x-ui.summary-strip>

        <div class="grid gap-4 xl:grid-cols-3">
            <x-ui.card class="min-w-0 xl:col-span-2">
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
                        @php($criteria = $watchlist->criteria())
                            <tr class="border-t border-outline-variant">
                                <td class="px-3 py-2">
                                    @forelse ($watchlist->categoryIds() as $id)
                                        {{ $categories[$id] ?? 'Kategori tidak tersedia' }}{{ $loop->last ? '' : ',' }}
                                    @empty
                                        Semua kategori
                                    @endforelse
                                </td>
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

            <x-ui.card class="min-w-0 self-start">
                <h2 class="card-title mb-4">Notifikasi Terbaru</h2>
                @if ($alerts === [])
                    <p class="text-body-sm">Belum ada notifikasi pantauan.</p>
                @else
                    <ul class="divide-y divide-outline-variant">
                        @foreach ($alerts as $alert)
                            <li class="space-y-2 py-3">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="min-w-0 break-words text-body-sm font-medium">{{ $alert['title'] }}</p>
                                    <x-ui.badge :variant="$alert['unread'] ? 'success' : 'neutral'">{{ $alert['unread'] ? 'Baru' : 'Dibaca' }}</x-ui.badge>
                                </div>
                                @if ($alert['time'])
                                    <time class="block text-body-sm text-meta" datetime="{{ $alert['time']->toIso8601String() }}">{{ $alert['time']->locale('id')->diffForHumans() }}</time>
                                @endif
                                @if ($alert['canOpen'] || $alert['unread'])
                                    <form method="POST" action="{{ route('watchlists.notifications.read', $alert['id']) }}">
                                        @csrf
                                        <x-ui.button type="submit" variant="text" class="min-h-11">{{ $alert['canOpen'] ? 'Lihat' : 'Tandai dibaca' }}</x-ui.button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>
    </x-app.kaca>
@endsection
