@extends('layouts.app')

@section('title', 'Buat Jadwal Pasokan')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
    <span class="mx-2 text-meta" aria-hidden="true">/</span>
    <a href="{{ route('seller.schedules.index') }}" class="hover:underline">Jadwal Pasokan</a>
    <span class="mx-2 text-meta" aria-hidden="true">/</span>
    <span class="text-ink" aria-current="page">Buat Jadwal</span>
@endsection

@section('content')
    <x-app.kaca>
        <div class="space-y-6">
            <x-ui.page-header
                title="Buat Jadwal Pasokan"
                subtitle="Tentukan listing material, pola berulang, volume per periode, dan tanggal mulai pasokan."
            />

            @if ($listings->isEmpty())
                <x-ui.alert variant="warning">
                    Anda belum memiliki listing aktif atau draf untuk dijadwalkan.
                    <a href="{{ route('seller.listings.create') }}" class="font-semibold underline">Buat listing terlebih dahulu</a>.
                </x-ui.alert>
            @endif

            @include('seller.schedules._form', [
                'action' => route('seller.schedules.store'),
                'listings' => $listings,
                'selectedListingId' => $selectedListingId,
            ])
        </div>
    </x-app.kaca>
@endsection
