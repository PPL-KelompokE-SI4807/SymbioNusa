@extends('layouts.app')

@section('title', 'Ubah Jadwal Pasokan')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
    <span class="mx-2 text-meta" aria-hidden="true">/</span>
    <a href="{{ route('seller.schedules.index') }}" class="hover:underline">Jadwal Pasokan</a>
    <span class="mx-2 text-meta" aria-hidden="true">/</span>
    <span class="text-ink" aria-current="page">Ubah Jadwal</span>
@endsection

@section('content')
    <x-app.kaca>
        <div class="space-y-6">
            <x-ui.page-header
                title="Ubah Jadwal Pasokan"
                subtitle="Perbarui frekuensi, volume per periode, atau rentang tanggal pasokan berkala."
            />

            @include('seller.schedules._form', [
                'action' => route('seller.schedules.update', $schedule),
                'schedule' => $schedule,
                'previewDates' => $previewDates,
            ])
        </div>
    </x-app.kaca>
@endsection
