@extends('layouts.app')

{{-- SCREENS 26 · Form Buat Tiket Sengketa / Klaim (PBI-13 / SYM-17), Kaca. --}}

@php
    use App\Enums\DisputeType;
    use App\Support\Format;
@endphp

@section('title', 'Buat Tiket Sengketa')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-on-surface">Dashboard</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('disputes.index') }}" class="hover:text-on-surface">Sengketa &amp; Klaim</a>
    <span aria-hidden="true">/</span>
    <span class="text-on-surface" aria-current="page">Buat tiket</span>
@endsection

@section('content')
<x-app.kaca>
    <x-ui.page-header title="Buat Tiket Sengketa" subtitle="Laporkan ketidaksesuaian mutu, tonase, kadar air, atau kendala transaksi dengan bukti pendukung." />

    @if ($orders->isEmpty())
        <x-ui.card class="max-w-2xl" data-rise style="--i: 0">
            <div class="grid place-items-center rounded-[16px] border border-dashed border-line-strong px-4 py-12 text-center">
                <p class="text-[16px] font-bold">Belum ada Purchase Order yang dapat disengketakan</p>
                <p class="mt-1 max-w-md text-body-md text-on-surface-muted">Tiket hanya dapat dibuka untuk PO yang sudah memiliki catatan penerimaan barang (berstatus Diterima atau Selesai) dalam batas 3 hari kalender dan belum memiliki tiket sengketa aktif.</p>
                <x-ui.button variant="secondary" :href="route('disputes.index')" class="mt-4">Kembali ke Sengketa &amp; Klaim</x-ui.button>
            </div>
        </x-ui.card>
    @else
        @if ($errors->any())
            <x-ui.alert variant="danger" class="mb-4" title="Tiket sengketa belum tersimpan">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <div class="dash-grid grid grid-cols-1 gap-4 lg:grid-cols-12">
            <x-ui.card title="Formulir Sengketa & Klaim" class="min-w-0 lg:col-span-8" data-rise style="--i: 0">
                <form method="POST" action="{{ route('disputes.store') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    <x-ui.field label="Purchase Order terkait" for="purchase_orders_id_purchase_order" name="purchase_orders_id_purchase_order" helper="Hanya menampilkan PO milik perusahaan Anda yang sudah memiliki catatan penerimaan dalam 3 hari kalender dan belum memiliki tiket sengketa aktif." required>
                        <x-ui.select id="purchase_orders_id_purchase_order" name="purchase_orders_id_purchase_order" required>
                            @foreach ($orders as $po)
                                @php($material = $po->rfqContract?->listing?->judul ?? 'Material')
                                <option value="{{ $po->id_purchase_order }}" @selected((int) $selectedOrderId === $po->id_purchase_order)>
                                    {{ $po->formattedNumber() }} · {{ $material }} · {{ Format::kg($po->volume_kg) }} ({{ $po->status->label() }})
                                </option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>

                    <x-ui.field label="Jenis sengketa" for="jenis" name="jenis" required>
                        <x-ui.select id="jenis" name="jenis" required>
                            @foreach (DisputeType::cases() as $case)
                                <option value="{{ $case->value }}" @selected(old('jenis') === $case->value)>{{ $case->label() }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>

                    <x-ui.field label="Uraian ketidaksesuaian" for="deskripsi" name="deskripsi" helper="Maksimal 512 karakter. Jelaskan kronologi dan poin ketidaksesuaian secara ringkas." required>
                        <x-ui.textarea id="deskripsi" name="deskripsi" rows="4" maxlength="512" required>{{ old('deskripsi') }}</x-ui.textarea>
                    </x-ui.field>

                    <x-ui.field label="Lampiran bukti (opsional)" for="bukti" name="bukti" helper="PDF, JPG, atau PNG maks. 5 MB.">
                        <input id="bukti" name="bukti" type="file" accept=".pdf,.jpg,.jpeg,.png"
                               class="block w-full rounded-sm border border-outline-control bg-surface px-3 py-2 text-body-md text-on-surface file:mr-3 file:rounded-sm file:border-0 file:bg-primary-soft file:px-3 file:py-1 file:text-label-md file:font-semibold file:text-primary" />
                    </x-ui.field>

                    <div class="flex flex-wrap justify-end gap-2 border-t border-line pt-4">
                        <x-ui.button variant="text" :href="route('disputes.index')">Batal</x-ui.button>
                        <x-ui.button type="submit">
                            <x-ui.icon name="check" class="size-[18px]" />
                            Ajukan tiket sengketa
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            <div class="space-y-4 lg:col-span-4">
                <x-ui.card title="Ketentuan pengajuan" data-rise style="--i: 1">
                    <ul class="list-disc space-y-2 pl-5 text-body-md text-on-surface-muted">
                        <li>Untuk order yang sudah selesai menerima barang, klaim dapat diajukan maksimal <strong>3 hari</strong> sejak pencatatan penerimaan.</li>
                        <li>Satu PO hanya dapat memiliki satu tiket sengketa aktif pada satu waktu.</li>
                        <li>Pelapor dapat menarik tiket selama belum ditanggapi pihak lawan dan belum diputus Admin.</li>
                    </ul>
                </x-ui.card>
            </div>
        </div>
    @endif
</x-app.kaca>
@endsection
