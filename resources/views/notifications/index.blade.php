@extends('layouts.app')
@use('Illuminate\Support\Carbon')

@section('title', 'Notifikasi')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
    <span class="mx-2" aria-hidden="true">/</span>
    <span aria-current="page">Notifikasi</span>
@endsection

@section('content')
    <div class="max-w-4xl">
        <x-ui.page-header title="Notifikasi" />

        <div class="overflow-hidden rounded-lg border border-line bg-surface">
            <ul class="divide-y divide-line">
                @forelse ($notifications as $notification)
                    @php
                        $payload = json_decode($notification->payload ?? '', true);
                        $title = match ($notification->jenis) {
                            'rfq.diajukan' => 'RFQ baru',
                            'invoice.diterbitkan' => 'Invoice diterbitkan',
                            'pembayaran.diunggah' => 'Bukti pembayaran diunggah',
                            'pembayaran.diverifikasi' => 'Pembayaran terverifikasi',
                            'pembayaran.ditolak' => 'Pembayaran ditolak',
                            'INSPEKSI_DITUGASKAN' => 'Penugasan inspeksi',
                            'INSPEKSI_LOLOS' => 'Inspeksi lulus',
                            'INSPEKSI_GAGAL' => 'Inspeksi gagal',
                            'GOODS_RECEIPT_COMPLETED' => 'Barang diterima',
                            'SENGKETA_BARU', 'DISPUTE_OPENED' => 'Sengketa dibuka',
                            'DISPUTE_RESPONDED' => 'Tanggapan sengketa',
                            'DISPUTE_WITHDRAWN' => 'Sengketa ditarik',
                            'DISPUTE_RESOLVED' => 'Putusan sengketa',
                            'LISTING_COCOK', 'watchlist.listing_cocok' => 'Listing cocok dengan pantauan',
                            'watchlist.kebutuhan_cocok' => 'Kebutuhan cocok dengan pantauan',
                            'PO_BARU' => 'Purchase Order baru',
                            'ULASAN_BARU' => 'Ulasan baru',
                            default => 'Pemberitahuan',
                        };
                        $message = $payload['pesan'] ?? $payload['judul'] ?? $payload['kategori'] ?? null;
                        $date = $notification->created_at === null ? null : Carbon::parse($notification->created_at);
                    @endphp

                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6">
                        <div class="min-w-0 flex-1 basis-52">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <h2 class="text-sm font-semibold text-on-surface">{{ $title }}</h2>
                                @if ($notification->read_at === null)
                                    <span class="text-xs font-semibold text-primary">Belum dibaca</span>
                                @endif
                            </div>

                            @if (is_string($message) && $message !== '')
                                <p class="mt-1 break-words text-sm text-on-surface-muted">{{ $message }}</p>
                            @elseif (is_numeric($payload['id_purchase_order'] ?? null))
                                <p class="mt-1 text-sm text-on-surface-muted">PO #{{ $payload['id_purchase_order'] }}</p>
                            @endif

                            @if ($date)
                                <time class="mt-1 block text-xs text-on-surface-muted" datetime="{{ $date->toIso8601String() }}">
                                    {{ $date->locale('id')->translatedFormat('j M Y, H:i') }} WIB
                                </time>
                            @endif
                        </div>

                        @if ($notification->read_at === null)
                            <form method="POST" action="{{ route('notifications.read', ['notification' => $notification->id_notification, 'page' => $notifications->currentPage()]) }}">
                                @csrf
                                <x-ui.button type="submit" variant="secondary" size="lg" :aria-label="'Tandai dibaca: '.$title">
                                    Tandai dibaca
                                </x-ui.button>
                            </form>
                        @endif
                    </li>
                @empty
                    <li class="px-4 py-8 text-sm text-on-surface-muted sm:px-6">Belum ada notifikasi.</li>
                @endforelse
            </ul>

            @if ($notifications->hasPages())
                <div class="border-t border-line px-4 py-3 sm:px-6">{{ $notifications->links() }}</div>
            @endif
        </div>
    </div>
@endsection
