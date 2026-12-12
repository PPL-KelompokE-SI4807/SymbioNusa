@extends('layouts.app')

@section('title', 'Versi Faktor Baru')

@section('breadcrumb')
    <a href="{{ route('admin.impact-factors.index') }}" class="hover:text-on-surface hover:underline">Parameter Dampak</a>
    <span class="mx-2" aria-hidden="true">/</span>
    <span class="text-on-surface" aria-current="page">Versi Faktor Baru</span>
@endsection

@section('content')
<x-app.kaca>
    <x-ui.page-header title="Versi Faktor Baru" subtitle="Parameter emisi dan referensi biaya untuk satu kategori material." />
    <livewire:impact-factor-version-form />
</x-app.kaca>
@endsection
