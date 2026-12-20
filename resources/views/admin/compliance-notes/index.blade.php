@use('App\Support\Format')

@extends('layouts.app')

@section('title', 'Pengawasan DLH')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
    <span class="mx-2 text-meta" aria-hidden="true">/</span>
    <span class="text-ink" aria-current="page">Pengawasan DLH</span>
@endsection

@section('content')
    <x-app.kaca>
        <div
            class="space-y-6"
            x-data="{
                deleteDialog: {
                    action: '',
                    noteId: '',
                    company: '',
                    triggerEl: null,
                },
                openDeleteDialog(payload, triggerEl) {
                    this.deleteDialog = {
                        action: payload.action,
                        noteId: payload.noteId,
                        company: payload.company,
                        triggerEl: triggerEl || document.activeElement,
                    };
                    const dialog = this.$refs.deleteDialog;
                    if (dialog && !dialog.open) {
                        dialog.showModal();
                    }
                    this.$nextTick(() => this.$refs.cancelDeleteBtn?.focus());
                },
                closeDeleteDialog() {
                    const dialog = this.$refs.deleteDialog;
                    if (dialog && dialog.open) {
                        dialog.close();
                    }
                },
                handleDialogClose() {
                    const trigger = this.deleteDialog.triggerEl;
                    this.deleteDialog.triggerEl = null;
                    this.$nextTick(() => trigger?.focus());
                }
            }"
        >
            <x-ui.page-header
                title="Pengawasan DLH"
                subtitle="Catat dan pantau temuan kepatuhan per perusahaan."
            >
                <x-slot:actions>
                    <x-ui.button
                        variant="primary"
                        :href="route('admin.compliance-notes.export', array_filter($filters, fn ($v) => $v !== null && $v !== ''))"
                        dusk="note-export"
                    >
                        Ekspor Excel
                    </x-ui.button>
                </x-slot:actions>
            </x-ui.page-header>

            @if (session('success'))
                <x-ui.alert variant="success">{{ session('success') }}</x-ui.alert>
            @endif

            @if (session('error'))
                <x-ui.alert variant="danger">{{ session('error') }}</x-ui.alert>
            @endif

            <x-ui.summary-strip label="Ringkasan pengawasan DLH" :cols="4" data-rise style="--i: 1">
                <x-ui.kpi
                    label="Total catatan"
                    :value="Format::number($summary['total'])"
                    helper="Seluruh temuan dan peringatan"
                />
                <x-ui.kpi
                    label="Temuan & Peringatan"
                    :value="Format::number($summary['temuan'] + $summary['peringatan'])"
                    helper="Perlu tindak lanjut perusahaan"
                />
                <x-ui.kpi
                    label="Ditindaklanjuti"
                    :value="Format::number($summary['ditindaklanjuti'])"
                    helper="Sedang dalam proses perbaikan"
                />
                <x-ui.kpi
                    label="Selesai"
                    :value="Format::number($summary['selesai'])"
                    helper="Kepatuhan telah terpenuhi"
                />
            </x-ui.summary-strip>

            {{-- Bilah pencarian dan filter --}}
            <x-ui.card data-rise style="--i: 2">
                <form method="GET" action="{{ route('admin.compliance-notes.index') }}" class="grid gap-3 md:grid-cols-12 md:items-end">
                    <div class="md:col-span-4">
                        <x-ui.field label="Cari perusahaan atau deskripsi" for="filter-search">
                            <x-ui.input
                                id="filter-search"
                                name="search"
                                :value="$filters['search'] ?? ''"
                                placeholder="Cari nama perusahaan, NIB, atau uraian..."
                            />
                        </x-ui.field>
                    </div>

                    <div class="md:col-span-3">
                        <x-ui.field label="Perusahaan" for="filter-company">
                            <x-ui.select id="filter-company" name="company_id">
                                <option value="">Semua perusahaan</option>
                                @foreach ($companies as $company)
                                    <option value="{{ $company->id_company }}" @selected((int) ($filters['company_id'] ?? 0) === (int) $company->id_company)>
                                        {{ $company->nama }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>
                    </div>

                    <div class="md:col-span-3">
                        <x-ui.field label="Status tindak lanjut" for="filter-status">
                            <x-ui.select id="filter-status" name="status">
                                <option value="">Semua status</option>
                                @foreach ($statuses as $statusOption)
                                    <option value="{{ $statusOption->value }}" @selected(($filters['status'] ?? null) === $statusOption->value)>
                                        {{ $statusOption->label() }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>
                    </div>

                    <div class="flex flex-wrap gap-2 md:col-span-2 md:justify-end">
                        <x-ui.button type="submit" variant="primary">Terapkan</x-ui.button>
                        <x-ui.button variant="secondary" :href="route('admin.compliance-notes.index')">Reset</x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            {{-- Halaman terbagi: kiri tabel temuan, kanan formulir catat temuan baru --}}
            <div class="dash-grid grid gap-6 xl:grid-cols-12">
                <div class="min-w-0 xl:col-span-8" data-rise style="--i: 3">
                    <x-ui.card title="Daftar Temuan & Peringatan" :padding="false">
                        <x-slot:actions>
                            <span class="text-body-sm text-meta tabular-nums">
                                @if ($notes->total() > 0)
                                    Menampilkan {{ $notes->firstItem() }}–{{ $notes->lastItem() }} dari {{ Format::number($notes->total()) }} catatan
                                @else
                                    0 catatan
                                @endif
                            </span>
                        </x-slot:actions>

                        @if ($notes->isEmpty())
                            <div class="px-6 py-12 text-center">
                                <p class="text-body-md font-semibold text-ink">Belum ada catatan pengawasan DLH.</p>
                                <p class="mt-1 text-body-sm text-meta">
                                    @if (array_filter($filters, fn ($v) => $v !== null && $v !== ''))
                                        Tidak ada catatan yang cocok dengan filter aktif. Atur ulang filter untuk melihat seluruh data.
                                    @else
                                        Gunakan formulir di samping untuk mencatat temuan atau peringatan pertama.
                                    @endif
                                </p>
                            </div>
                        @else
                            {{-- Tampilan tabel desktop (>= 1024px) --}}
                            <div class="hidden lg:block">
                                <x-ui.table label="Daftar temuan dan peringatan DLH">
                                    <x-slot:head>
                                        <th scope="col" class="px-4 py-3">Perusahaan</th>
                                        <th scope="col" class="px-4 py-3">Jenis</th>
                                        <th scope="col" class="px-4 py-3">Deskripsi</th>
                                        <th scope="col" class="px-4 py-3">Tenggat</th>
                                        <th scope="col" class="px-4 py-3">Status</th>
                                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                                    </x-slot:head>

                                    @foreach ($notes as $note)
                                        <tr class="border-t border-line align-top" dusk="note-row-{{ $note->id_compliance_note }}">
                                            <td class="px-4 py-3.5">
                                                <div class="font-semibold text-ink">{{ $note->company->nama ?? '–' }}</div>
                                                <div class="text-body-sm text-meta">Oleh {{ $note->creator->nama ?? '–' }}</div>
                                            </td>
                                            <td class="px-4 py-3.5 whitespace-nowrap">
                                                <x-ui.badge :variant="$note->jenis->badge()">
                                                    {{ $note->jenis->label() }}
                                                </x-ui.badge>
                                            </td>
                                            <td class="max-w-xs px-4 py-3.5 text-body-sm text-ink">
                                                <p class="line-clamp-2 break-words">{{ $note->deskripsi }}</p>
                                            </td>
                                            <td class="px-4 py-3.5 whitespace-nowrap tabular-nums text-body-sm text-ink">
                                                {{ Format::date($note->tenggat) }}
                                            </td>
                                            <td class="px-4 py-3.5 whitespace-nowrap">
                                                <x-ui.badge :variant="$note->status_tindak_lanjut->badge()">
                                                    {{ $note->status_tindak_lanjut->label() }}
                                                </x-ui.badge>
                                            </td>
                                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-2">
                                                    <x-ui.button variant="secondary" :href="route('admin.compliance-notes.show', $note)">
                                                        Ubah
                                                    </x-ui.button>
                                                    @can('delete', $note)
                                                        <x-ui.button
                                                            type="button"
                                                            variant="danger"
                                                            dusk="note-delete-{{ $note->id_compliance_note }}"
                                                            @click="openDeleteDialog({
                                                                action: @js(route('admin.compliance-notes.destroy', $note)),
                                                                noteId: @js('#'.$note->id_compliance_note),
                                                                company: @js($note->company->nama ?? 'Perusahaan')
                                                            }, $el)"
                                                        >
                                                            Hapus
                                                        </x-ui.button>
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </x-ui.table>
                            </div>

                            {{-- Tampilan baris ledger mobile/tablet (< 1024px), tanpa scroll horizontal --}}
                            <div class="space-y-3 p-4 lg:hidden">
                                @foreach ($notes as $note)
                                    <article class="glass-row space-y-3 rounded-[16px] border border-line bg-field p-4">
                                        <div class="flex flex-wrap items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <h3 class="text-body-md font-semibold text-ink break-words">{{ $note->company->nama ?? '–' }}</h3>
                                                <p class="text-body-sm text-meta">Catatan #{{ $note->id_compliance_note }} · {{ $note->creator->nama ?? '–' }}</p>
                                            </div>
                                            <x-ui.badge :variant="$note->status_tindak_lanjut->badge()">
                                                {{ $note->status_tindak_lanjut->label() }}
                                            </x-ui.badge>
                                        </div>

                                        <p class="text-body-sm text-ink break-words">{{ $note->deskripsi }}</p>

                                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5 text-body-sm">
                                            <div class="flex flex-wrap items-center gap-3">
                                                <x-ui.badge :variant="$note->jenis->badge()">
                                                    {{ $note->jenis->label() }}
                                                </x-ui.badge>
                                                <span class="text-meta tabular-nums">Tenggat: {{ Format::date($note->tenggat) }}</span>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <x-ui.button variant="secondary" :href="route('admin.compliance-notes.show', $note)">
                                                    Ubah
                                                </x-ui.button>
                                                @can('delete', $note)
                                                    <x-ui.button
                                                        type="button"
                                                        variant="danger"
                                                        @click="openDeleteDialog({
                                                            action: @js(route('admin.compliance-notes.destroy', $note)),
                                                            noteId: @js('#'.$note->id_compliance_note),
                                                            company: @js($note->company->nama ?? 'Perusahaan')
                                                        }, $el)"
                                                    >
                                                        Hapus
                                                    </x-ui.button>
                                                @endcan
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>

                            @if ($notes->hasPages())
                                <div class="border-t border-line px-6 py-4">
                                    {{ $notes->links() }}
                                </div>
                            @endif
                        @endif
                    </x-ui.card>
                </div>

                {{-- Formulir kanan: Catat Temuan Baru --}}
                <div class="min-w-0 xl:col-span-4" data-rise style="--i: 4">
                    <x-ui.card title="Catat Temuan Baru">
                        <form method="POST" action="{{ route('admin.compliance-notes.store') }}" class="space-y-4">
                            @csrf

                            <x-ui.field label="Perusahaan" for="companies_id_company" name="companies_id_company" required>
                                <x-ui.select id="companies_id_company" name="companies_id_company" required dusk="note-company">
                                    <option value="">Pilih perusahaan</option>
                                    @foreach ($companies as $company)
                                        <option value="{{ $company->id_company }}" @selected((int) old('companies_id_company') === (int) $company->id_company)>
                                            {{ $company->nama }}
                                        </option>
                                    @endforeach
                                </x-ui.select>
                            </x-ui.field>

                            <x-ui.field label="Jenis catatan" for="jenis" name="jenis" required>
                                <x-ui.select id="jenis" name="jenis" required dusk="note-kind">
                                    <option value="">Pilih jenis</option>
                                    @foreach ($kinds as $kind)
                                        <option value="{{ $kind->value }}" @selected(old('jenis') === $kind->value)>
                                            {{ $kind->label() }}
                                        </option>
                                    @endforeach
                                </x-ui.select>
                            </x-ui.field>

                            <x-ui.field
                                label="Deskripsi temuan"
                                for="deskripsi"
                                name="deskripsi"
                                helper="Uraikan temuan atau peringatan kepatuhan secara jelas."
                                required
                            >
                                <x-ui.textarea
                                    id="deskripsi"
                                    name="deskripsi"
                                    rows="4"
                                    placeholder="Uraian temuan kepatuhan..."
                                    required
                                    dusk="note-description"
                                >{{ old('deskripsi') }}</x-ui.textarea>
                            </x-ui.field>

                            <x-ui.field
                                label="Tenggat tindak lanjut"
                                for="tenggat"
                                name="tenggat"
                                helper="Batas waktu perbaikan perusahaan (WIB)."
                                required
                            >
                                <x-ui.input
                                    id="tenggat"
                                    name="tenggat"
                                    type="date"
                                    :value="old('tenggat', now('Asia/Jakarta')->addDays(14)->toDateString())"
                                    required
                                    dusk="note-due"
                                />
                            </x-ui.field>

                            <div class="pt-1">
                                <x-ui.button type="submit" variant="primary" class="w-full justify-center">
                                    Simpan catatan
                                </x-ui.button>
                            </div>
                        </form>
                    </x-ui.card>
                </div>
            </div>

            {{-- Dialog konfirmasi hapus catatan bergaya Kaca menggunakan native <dialog> + showModal() --}}
            <dialog
                x-ref="deleteDialog"
                aria-labelledby="delete-note-dialog-title"
                aria-describedby="delete-note-dialog-desc"
                @close="handleDialogClose()"
                @click="if ($event.target === $el) closeDeleteDialog()"
                class="glass-strong fixed inset-0 m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-md overflow-auto rounded-[24px] border border-line-strong p-0 text-ink shadow-xl backdrop:bg-ink/60"
            >
                <div class="p-6">
                    <h2 id="delete-note-dialog-title" class="card-title text-ink">Hapus catatan kepatuhan?</h2>
                    <p id="delete-note-dialog-desc" class="mt-2 text-body-sm text-meta">
                        Catatan <span class="font-semibold text-ink" x-text="deleteDialog.noteId"></span> untuk
                        <span class="font-semibold text-ink" x-text="deleteDialog.company"></span> akan dihapus secara permanen.
                    </p>
                    <div class="mt-6 flex flex-wrap justify-end gap-2">
                        <x-ui.button type="button" variant="secondary" x-ref="cancelDeleteBtn" @click="closeDeleteDialog()">
                            Batal
                        </x-ui.button>
                        <form method="POST" :action="deleteDialog.action">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="danger">
                                Ya, hapus catatan
                            </x-ui.button>
                        </form>
                    </div>
                </div>
            </dialog>
        </div>
    </x-app.kaca>
@endsection
