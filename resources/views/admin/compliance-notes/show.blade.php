@use('App\Support\Format')

@extends('layouts.app')

@section('title', 'Detail Catatan Kepatuhan #'.$note->id_compliance_note)

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
    <span class="mx-2 text-meta" aria-hidden="true">/</span>
    <a href="{{ route('admin.compliance-notes.index') }}" class="hover:underline">Pengawasan DLH</a>
    <span class="mx-2 text-meta" aria-hidden="true">/</span>
    <span class="text-ink" aria-current="page">Catatan #{{ $note->id_compliance_note }}</span>
@endsection

@section('content')
    <x-app.kaca>
        <div
            class="space-y-6"
            x-data="{
                confirmDelete: false,
                openConfirm() {
                    this.confirmDelete = true;
                    this.$nextTick(() => this.$refs.cancelBtn?.focus());
                },
                closeConfirm() {
                    this.confirmDelete = false;
                }
            }"
            @keydown.escape.window="if (confirmDelete) closeConfirm()"
        >
            <x-ui.page-header
                :title="'Catatan Kepatuhan #'.$note->id_compliance_note"
                :subtitle="'Pengawasan DLH untuk '.($note->company->nama ?? 'Perusahaan')"
            >
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route('admin.compliance-notes.index')">
                        Kembali ke daftar
                    </x-ui.button>
                </x-slot:actions>
            </x-ui.page-header>

            @if (session('success'))
                <x-ui.alert variant="success">{{ session('success') }}</x-ui.alert>
            @endif

            <div class="dash-grid grid gap-6 xl:grid-cols-12">
                <div class="min-w-0 xl:col-span-8" data-rise style="--i: 1">
                    <x-ui.card title="Rincian Temuan">
                        <dl class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-body-sm text-meta">Perusahaan</dt>
                                <dd class="mt-1 text-body-md font-semibold text-ink">{{ $note->company->nama ?? '–' }}</dd>
                                @if ($note->company?->nib)
                                    <dd class="text-body-sm text-meta tabular-nums">NIB: {{ $note->company->nib }}</dd>
                                @endif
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
                                <dt class="text-body-sm text-meta">Deskripsi lengkap</dt>
                                <dd class="mt-2 rounded-[14px] border border-line bg-field p-4 text-body-md text-ink whitespace-pre-line break-words">{{ $note->deskripsi }}</dd>
                            </div>
                        </dl>
                    </x-ui.card>
                </div>

                <div class="min-w-0 space-y-6 xl:col-span-4" data-rise style="--i: 2">
                    <x-ui.card title="Perbarui Status Tindak Lanjut">
                        <form method="POST" action="{{ route('admin.compliance-notes.update-status', $note) }}" class="space-y-4">
                            @csrf
                            @method('PATCH')

                            <x-ui.field label="Status tindak lanjut" for="status_tindak_lanjut" name="status_tindak_lanjut" required>
                                <x-ui.select id="status_tindak_lanjut" name="status_tindak_lanjut" required dusk="note-status">
                                    @foreach ($statuses as $statusOption)
                                        <option
                                            value="{{ $statusOption->value }}"
                                            @selected(old('status_tindak_lanjut', $note->status_tindak_lanjut->value) === $statusOption->value)
                                        >
                                            {{ $statusOption->label() }}
                                        </option>
                                    @endforeach
                                </x-ui.select>
                            </x-ui.field>

                            <x-ui.button type="submit" variant="primary" class="w-full justify-center">
                                Perbarui status
                            </x-ui.button>
                        </form>
                    </x-ui.card>

                    @can('delete', $note)
                        <x-ui.card title="Hapus Catatan Keliru">
                            <p class="text-body-sm text-meta">
                                Anda tercatat sebagai pembuat catatan ini. Catatan yang keliru dapat dihapus secara permanen.
                            </p>
                            <div class="mt-4">
                                <x-ui.button
                                    type="button"
                                    variant="danger"
                                    class="w-full justify-center"
                                    dusk="note-delete-{{ $note->id_compliance_note }}"
                                    @click="openConfirm()"
                                >
                                    Hapus catatan
                                </x-ui.button>
                            </div>
                        </x-ui.card>
                    @endcan
                </div>
            </div>

            @can('delete', $note)
                <div
                    x-show="confirmDelete"
                    x-cloak
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="confirm-delete-title"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4"
                >
                    <div class="fixed inset-0 bg-[var(--scrim)]" @click="closeConfirm()" aria-hidden="true"></div>
                    <div class="glass-strong relative z-10 w-full max-w-md rounded-[24px] border border-line-strong p-6 shadow-xl">
                        <h2 id="confirm-delete-title" class="card-title text-ink">Hapus catatan #{{ $note->id_compliance_note }}?</h2>
                        <p class="mt-2 text-body-sm text-meta">
                            Tindakan ini akan menghapus catatan kepatuhan untuk {{ $note->company->nama ?? 'perusahaan ini' }} secara permanen.
                        </p>
                        <div class="mt-6 flex flex-wrap justify-end gap-2">
                            <x-ui.button type="button" variant="secondary" x-ref="cancelBtn" @click="closeConfirm()">
                                Batal
                            </x-ui.button>
                            <form method="POST" action="{{ route('admin.compliance-notes.destroy', $note) }}">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="danger">
                                    Ya, hapus catatan
                                </x-ui.button>
                            </form>
                        </div>
                    </div>
                </div>
            @endcan
        </div>
    </x-app.kaca>
@endsection
