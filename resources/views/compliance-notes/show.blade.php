@use('App\Support\Format')

@extends('layouts.app')

@section('title', 'Detail Catatan Kepatuhan #'.$note->id_compliance_note)

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
    <span class="mx-2 text-meta" aria-hidden="true">/</span>
    <a href="{{ route('compliance-notes.index') }}" class="hover:underline">Catatan Kepatuhan DLH</a>
    <span class="mx-2 text-meta" aria-hidden="true">/</span>
    <span class="text-ink" aria-current="page">Catatan #{{ $note->id_compliance_note }}</span>
@endsection

@section('content')
    <x-app.kaca>
        <div class="space-y-6">
            <x-ui.page-header
                :title="'Catatan Kepatuhan #'.$note->id_compliance_note"
                :subtitle="'Rincian temuan pengawasan DLH untuk '.($note->company->nama ?? 'perusahaan Anda')"
            >
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route('compliance-notes.index')">
                        Kembali ke daftar
                    </x-ui.button>
                </x-slot:actions>
            </x-ui.page-header>

            <x-ui.card title="Rincian Catatan" data-rise style="--i: 1">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-body-sm text-meta">Perusahaan</dt>
                        <dd class="mt-1 text-body-md font-semibold text-ink">{{ $note->company->nama ?? '–' }}</dd>
                    </div>
                    <div>
                        <dt class="text-body-sm text-meta">Status tindak lanjut</dt>
                        <dd class="mt-1">
                            <x-ui.badge :variant="$note->status_tindak_lanjut->badge()">
                                {{ $note->status_tindak_lanjut->label() }}
                            </x-ui.badge>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-body-sm text-meta">Jenis catatan</dt>
                        <dd class="mt-1">
                            <x-ui.badge :variant="$note->jenis->badge()">
                                {{ $note->jenis->label() }}
                            </x-ui.badge>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-body-sm text-meta">Tenggat tindak lanjut</dt>
                        <dd class="mt-1 text-body-md font-medium text-ink tabular-nums">{{ Format::date($note->tenggat) }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-body-sm text-meta">Dicatat oleh</dt>
                        <dd class="mt-1 text-body-md text-ink">{{ $note->creator->nama ?? '–' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-body-sm text-meta">Deskripsi</dt>
                        <dd class="mt-2 rounded-[14px] border border-line bg-field p-4 text-body-md text-ink whitespace-pre-line break-words">{{ $note->deskripsi }}</dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>
    </x-app.kaca>
@endsection
