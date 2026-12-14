@extends('layouts.app')

@section('title', 'Ulasan & Rating')
@section('breadcrumb')
    <span aria-current="page">Ulasan</span>
@endsection

@section('content')
    <x-app.kaca class="min-w-0 space-y-4">
        <x-ui.page-header title="Ulasan & Rating" subtitle="Satu ulasan per PO selesai, dapat disunting dalam tujuh hari." />

        @if (session('review_notice'))
            <x-ui.alert variant="error">{{ session('review_notice') }}</x-ui.alert>
        @endif

        <div class="grid min-w-0 gap-4 xl:grid-cols-2 xl:items-start">
            <x-ui.card class="min-w-0 space-y-3">
                <h2 class="card-title">Purchase Order Selesai</h2>
                <ul class="divide-y divide-line">
                    @forelse ($orders as $order)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                            <div class="min-w-0 break-words">
                                <p class="font-semibold">{{ $order->formattedNumber() }}</p>
                                <p class="text-body-sm text-meta">{{ ($isBuyer ? $order->seller : $order->buyer)?->nama ?? 'Mitra' }}</p>
                            </div>
                            <x-ui.button :href="route('reviews.create', $order)" variant="secondary">Buka ulasan</x-ui.button>
                        </li>
                    @empty
                        <li class="py-3 text-body-sm text-meta">Belum ada PO selesai.</li>
                    @endforelse
                </ul>
                {{ $orders->links() }}
            </x-ui.card>

            @include('reviews._history')
        </div>
    </x-app.kaca>
@endsection
