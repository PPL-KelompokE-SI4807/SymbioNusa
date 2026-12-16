@extends('layouts.app')

@php
    $po = $inspection->purchaseOrder;
    $listing = $po?->rfqContract?->listing;
    $category = $listing?->category;
    $reportStatusLabel = $result ? $result->status->label() : \App\Support\StatusMap::label('inspection_results.hasil', '');
    $reportStatusBadge = $result ? $result->status->badge() : 'warning';
    $selectedMainEvidence = old('sumber_bukti', $result?->sumber_bukti?->value ?? ($inspection->mode_verifikasi === \App\Models\Inspection::MODE_LAPANGAN ? 'LAPANGAN' : 'FOTO'));
    $ringkasanValue = old('ringkasan', $result?->summaryText() ?? '');
@endphp

@section('title', 'Laporan Hasil Verifikasi Mutu · Inspeksi #' . $inspection->id_inspection)

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
    <span class="mx-2 text-on-surface-muted" aria-hidden="true">/</span>
    @if (in_array(auth()->user()?->role, ['INSPECTOR', 'ADMIN'], true))
        <a href="{{ route('inspector.reports.index') }}" class="hover:underline">Laporan Mutu</a>
        <span class="mx-2 text-on-surface-muted" aria-hidden="true">/</span>
    @elseif ($po)
        <a href="{{ route('po.show', $po->id_purchase_order) }}" class="hover:underline">PO #{{ $po->id_purchase_order }}</a>
        <span class="mx-2 text-on-surface-muted" aria-hidden="true">/</span>
    @endif
    <span class="text-on-surface" aria-current="page">Inspeksi #{{ $inspection->id_inspection }}</span>
@endsection

@section('content')
    <div class="space-y-6">
        <x-ui.page-header
            title="Laporan Hasil Verifikasi Mutu"
            subtitle="Isi parameter, lampiran, dan sumber bukti."
        />

        @if (session('success'))
            <x-ui.alert variant="success">
                {{ session('success') }}
            </x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert variant="danger">
                <p class="font-semibold">Mohon periksa kembali isian laporan verifikasi mutu:</p>
                <ul class="mt-1 list-inside list-disc space-y-1 text-body-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        {{-- Context Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-md border border-outline bg-surface px-6 py-4">
            <div class="flex items-center gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-container text-label-md font-semibold text-on-primary-container">
                    {{ mb_substr($po?->seller?->nama ?? 'P', 0, 1) }}
                </span>
                <div>
                    <p class="text-body-md font-semibold text-on-surface">
                        {{ $po?->seller?->nama ?? 'Perusahaan' }}
                        <span class="font-normal text-on-surface-muted">
                            · Inspeksi #{{ $inspection->id_inspection }}
                            · PO #{{ $po?->id_purchase_order }}
                            · Mode: {{ \App\Support\StatusMap::label('inspections.mode_verifikasi', $inspection->mode_verifikasi) }}
                        </span>
                    </p>
                    <p class="text-body-sm text-on-surface-muted">
                        Material: {{ $category?->nama ?? 'Umum' }} · Volume: {{ \App\Support\Format::kg($po?->volume_kg) }}
                        @if ($result)
                            · Nomor Laporan: {{ $result->formattedNumber() }}
                        @endif
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge :variant="$reportStatusBadge">
                    {{ $reportStatusLabel }}
                </x-ui.badge>
                @if ($result?->hasil)
                    <x-ui.badge :variant="$result->hasil->badge()">
                        {{ $result->hasil->label() }}
                    </x-ui.badge>
                @endif
            </div>
        </div>

        {{-- Referensi Bukti Digital Seller (Mode Desk / Konteks) --}}
        @if ($listingEvidence->isNotEmpty())
            <x-ui.card title="Bukti Digital Listing dari Seller">
                <div class="flex flex-wrap gap-3">
                    @foreach ($listingEvidence as $attachment)
                        <div class="flex items-center gap-3 rounded-sm border border-outline bg-background px-3 py-2 text-body-sm">
                            <div>
                                <span class="font-medium text-on-surface">{{ str_replace('_', ' ', $attachment->jenis) }}</span>
                                @if ($attachment->tanggal_pengambilan)
                                    <span class="ml-1 text-on-surface-muted">({{ \App\Support\Format::date($attachment->tanggal_pengambilan) }})</span>
                                @endif
                            </div>
                            @if ($attachment->file_url)
                                <a
                                    href="{{ route('inspector.reports.listing-evidence.download', [$inspection, $attachment]) }}"
                                    class="inline-flex items-center gap-1 font-medium text-primary hover:underline"
                                >
                                    <x-ui.icon name="download" class="size-4" />
                                    Unduh
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        @endif

        <form
            @if ($canEdit)
                method="POST"
                action="{{ route('inspector.reports.save', $inspection) }}"
                enctype="multipart/form-data"
            @endif
            class="space-y-6"
        >
            @if ($canEdit)
                @csrf
            @endif

            {{-- Kartu Tabel Parameter Pemeriksaan --}}
            <x-ui.card title="Parameter pemeriksaan">
                <x-ui.table label="Parameter pemeriksaan">
                    <x-slot:head>
                        <th scope="col" class="px-4 py-3">Parameter</th>
                        <th scope="col" class="px-4 py-3">Ambang batas</th>
                        <th scope="col" class="px-4 py-3">Nilai</th>
                        <th scope="col" class="px-4 py-3">Sumber bukti</th>
                        <th scope="col" class="px-4 py-3">Lampiran</th>
                        <th scope="col" class="px-4 py-3 text-right">Penilaian</th>
                    </x-slot:head>

                    @foreach ($parameterRows as $row)
                        @php
                            $fieldName = "nilai[{$row['key']}]";
                            $currentVal = old("nilai.{$row['key']}", $row['nilai'] ?? '');
                            $currentSource = old("sumber_bukti_param.{$row['key']}", $row['sumber_bukti']);
                        @endphp
                        <tr class="border-t border-outline">
                            <td class="px-4 py-4 font-medium text-on-surface">
                                <span>{{ $row['nama'] }}</span>
                                @if ($row['wajib'])
                                    <span class="text-error" aria-hidden="true">*</span>
                                @endif
                                @if ($row['satuan'] !== '')
                                    <span class="block text-body-sm font-normal text-on-surface-muted">Satuan: {{ $row['satuan'] }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-body-sm text-on-surface-muted">
                                {{ $row['ambang_label'] }}
                            </td>
                            <td class="px-4 py-4 min-w-[140px]">
                                @if ($canEdit)
                                    @if ($row['tipe'] === 'select' && $row['pilihan'] !== [])
                                        <x-ui.select name="{{ $fieldName }}" aria-label="Nilai {{ $row['nama'] }}">
                                            <option value="">Pilih...</option>
                                            @foreach ($row['pilihan'] as $option)
                                                <option value="{{ $option }}" @selected($currentVal === $option)>{{ $option }}</option>
                                            @endforeach
                                        </x-ui.select>
                                    @else
                                        <x-ui.input
                                            type="{{ $row['tipe'] === 'number' ? 'number' : 'text' }}"
                                            name="{{ $fieldName }}"
                                            value="{{ $currentVal }}"
                                            step="any"
                                            placeholder="{{ $row['satuan'] !== '' ? 'Isi (' . $row['satuan'] . ')' : 'Isi nilai' }}"
                                            aria-label="Nilai {{ $row['nama'] }}"
                                        />
                                    @endif
                                @else
                                    <span class="font-medium text-on-surface">
                                        {{ $currentVal !== '' ? $currentVal . ($row['satuan'] !== '' ? ' ' . $row['satuan'] : '') : '–' }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-4 min-w-[150px]">
                                @if ($canEdit)
                                    <x-ui.select name="sumber_bukti_param[{{ $row['key'] }}]" aria-label="Sumber bukti {{ $row['nama'] }}">
                                        @foreach ($evidenceSources as $source)
                                            <option value="{{ $source->value }}" @selected($currentSource === $source->value)>
                                                {{ $source->label() }}
                                            </option>
                                        @endforeach
                                    </x-ui.select>
                                @else
                                    <span class="text-body-sm text-on-surface">
                                        {{ \App\Support\StatusMap::label('inspection_results.sumber_bukti', $currentSource) }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-col gap-1.5">
                                    @if ($canEdit)
                                        <input
                                            type="file"
                                            name="lampiran_param[{{ $row['key'] }}]"
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            aria-label="Unggah lampiran {{ $row['nama'] }}"
                                            class="block max-w-[200px] text-body-sm text-on-surface file:mr-2 file:rounded-sm file:border file:border-outline file:bg-surface file:px-2.5 file:py-1 file:text-body-sm file:font-medium file:text-on-surface hover:file:bg-background"
                                        />
                                    @endif
                                    @if ($row['lampiran_url'] && $result)
                                        <a
                                            href="{{ route('inspector.reports.download', [$inspection, 'param' => $row['key']]) }}"
                                            class="inline-flex items-center gap-1 text-body-sm font-medium text-primary hover:underline"
                                        >
                                            <x-ui.icon name="download" class="size-4" />
                                            Unduh berkas
                                        </a>
                                    @elseif (! $canEdit)
                                        <span class="text-body-sm text-on-surface-muted">–</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-4 text-right">
                                <x-ui.badge :variant="$row['status_badge']">
                                    {{ $row['status_label'] }}
                                </x-ui.badge>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                {{-- Sumber Bukti & Lampiran Utama Laporan --}}
                <div class="mt-6 grid grid-cols-1 gap-4 border-t border-outline pt-5 md:grid-cols-2">
                    <x-ui.field label="Sumber bukti utama laporan" name="sumber_bukti" :required="true">
                        @if ($canEdit)
                            <x-ui.select name="sumber_bukti" id="sumber_bukti">
                                @foreach ($evidenceSources as $source)
                                    <option value="{{ $source->value }}" @selected($selectedMainEvidence === $source->value)>
                                        {{ $source->label() }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                        @else
                            <p class="pt-1 text-body-md font-medium text-on-surface">
                                {{ \App\Support\StatusMap::label('inspection_results.sumber_bukti', $selectedMainEvidence) }}
                            </p>
                        @endif
                    </x-ui.field>

                    <x-ui.field label="Lampiran laporan utama (PDF/JPG/PNG, maks 5 MB)" name="lampiran">
                        @if ($canEdit)
                            <input
                                type="file"
                                id="lampiran"
                                name="lampiran"
                                accept=".pdf,.jpg,.jpeg,.png"
                                class="block w-full rounded-sm border border-outline-input bg-surface px-3 py-2 text-body-sm text-on-surface file:mr-3 file:rounded-sm file:border-0 file:bg-primary-container file:px-3 file:py-1 file:text-body-sm file:font-medium file:text-on-primary-container"
                            />
                        @endif
                        @if ($result?->lampiran_url)
                            <div class="mt-2">
                                <a
                                    href="{{ route('inspector.reports.download', $inspection) }}"
                                    class="inline-flex items-center gap-1.5 text-body-sm font-medium text-primary hover:underline"
                                >
                                    <x-ui.icon name="download" class="size-4" />
                                    Unduh lampiran utama ({{ basename($result->lampiran_url) }})
                                </a>
                            </div>
                        @elseif (! $canEdit)
                            <p class="pt-1 text-body-sm text-on-surface-muted">Tidak ada lampiran utama.</p>
                        @endif
                    </x-ui.field>
                </div>
            </x-ui.card>

            {{-- Kartu Bawah: Ringkasan Hasil & Penilaian Otomatis --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <x-ui.card title="Ringkasan hasil">
                        @if ($canEdit)
                            <x-ui.field label="Ringkasan temuan verifikasi mutu" name="ringkasan">
                                <x-ui.textarea
                                    id="ringkasan"
                                    name="ringkasan"
                                    rows="4"
                                    placeholder="Ringkasan temuan pemeriksaan mutu material..."
                                >{{ $ringkasanValue }}</x-ui.textarea>
                            </x-ui.field>
                        @else
                            <p class="text-body-md text-on-surface whitespace-pre-line">
                                {{ $ringkasanValue !== '' ? $ringkasanValue : 'Belum ada ringkasan temuan.' }}
                            </p>
                        @endif
                    </x-ui.card>
                </div>

                <div class="lg:col-span-5">
                    <x-ui.card title="Penilaian otomatis">
                        <div class="space-y-4">
                            <div class="flex items-center gap-3">
                                <x-ui.badge :variant="$assessment['badge']">
                                    {{ $assessment['label'] }}
                                </x-ui.badge>
                                <span class="text-body-sm text-on-surface-muted tabular-nums">
                                    {{ $assessment['passed'] }}/{{ $assessment['total'] }} parameter lolos
                                </span>
                            </div>

                            <p class="text-body-sm text-on-surface-muted">
                                Dihitung oleh <span class="font-medium text-on-surface">InspectionEvaluator</span> dari ambang batas kategori dan toleransi PO.
                                @if ($result?->isFinal())
                                    Laporan telah difinalisasi dan mengubah status order menjadi
                                    <strong class="text-on-surface">{{ $po?->status->label() }}</strong>.
                                @endif
                            </p>

                            @if ($canEdit)
                                <div class="flex flex-wrap items-center gap-3 border-t border-outline pt-4">
                                    <x-ui.button type="submit" name="aksi" value="draf" variant="secondary">
                                        Simpan draf
                                    </x-ui.button>
                                    <x-ui.button type="submit" name="aksi" value="final" variant="primary">
                                        Finalisasi
                                    </x-ui.button>
                                </div>
                            @else
                                @php
                                    $backUrl = in_array(auth()->user()?->role, ['INSPECTOR', 'ADMIN'], true)
                                        ? route('inspector.reports.index')
                                        : ($po ? route('po.show', $po->id_purchase_order) : route('po.index'));
                                @endphp
                                <div class="border-t border-outline pt-4">
                                    <x-ui.button
                                        variant="secondary"
                                        href="{{ $backUrl }}"
                                    >
                                        Kembali
                                    </x-ui.button>
                                </div>
                            @endif
                        </div>
                    </x-ui.card>
                </div>
            </div>
        </form>
    </div>
@endsection
