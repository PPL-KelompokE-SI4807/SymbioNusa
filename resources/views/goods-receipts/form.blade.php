@extends('layouts.app')

{{-- SCREENS 25 · Form Penerimaan Barang & Koreksi 24 Jam (PBI-12 / SYM-16), Kaca. --}}

@php
    use App\Enums\OrderStatus;
    use App\Support\Format;

    $isEdit = $receipt !== null;
    $shipmentData = $shipments->mapWithKeys(function ($s) {
        $po = $s->purchaseOrder;
        $maxTotal = round((float) $s->berat_dikirim_kg * (1 + ((float) $po->toleransi_persen / 100)), 2);
        $maxMoisture = $po->kadar_air_maks_persen !== null
            ? round((float) $po->kadar_air_maks_persen + (float) ($po->toleransi_kadar_air_poin ?? 0), 2)
            : null;

        return [$s->id_shipment_manifest => [
            'manifest' => $s->displayNumber(),
            'po' => $po->formattedNumber(),
            'material' => $po->rfqContract?->listing?->judul ?? 'Material',
            'seller' => $po->seller?->nama ?? 'Seller',
            'rute' => $s->rute ?? '–',
            'armada' => trim(($s->armada ?? '').' · '.($s->plat ?? ''), ' ·'),
            'volume' => (float) $po->volume_kg,
            'volumeLabel' => Format::kg($po->volume_kg),
            'shipped' => (float) $s->berat_dikirim_kg,
            'shippedLabel' => Format::kg($s->berat_dikirim_kg),
            'maxTotal' => $maxTotal,
            'maxTotalLabel' => Format::kg($maxTotal),
            'min' => $po->minVolumeKg(),
            'max' => $po->maxVolumeKg(),
            'minLabel' => Format::kg($po->minVolumeKg()),
            'maxLabel' => Format::kg($po->maxVolumeKg()),
            'tolerancePct' => Format::number($po->toleransi_persen, 2).'%',
            'pricePerKg' => (float) $po->harga_per_kg,
            'requiresMoisture' => $maxMoisture !== null,
            'maxMoisture' => $maxMoisture,
            'maxMoistureLabel' => $maxMoisture !== null ? Format::number($maxMoisture, 2).'%' : null,
            'isOrderCompleted' => $po->status === OrderStatus::SELESAI,
        ]];
    });

    $acceptedInit = old('berat_diterima_kg', $receipt?->berat_diterima_kg);
    $rejectedInit = old('berat_ditolak_kg', $receipt?->berat_ditolak_kg ?? '0');
    $moistureInit = old('kadar_air_persen', $receipt?->kadar_air_persen);
    $kondisiOptions = [
        'Sesuai spesifikasi',
        'Sebagian ditolak',
        'Kadar air tinggi',
        'Kontaminasi material',
        'Kemasan rusak',
    ];
    $kondisiCurrent = (string) old('kondisi', $receipt?->kondisi ?? 'Sesuai spesifikasi');
@endphp

@section('title', $isEdit ? 'Koreksi '.$receipt->formattedNumber() : 'Catat Penerimaan Barang')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-on-surface">Dashboard</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('goods-receipts.index') }}" class="hover:text-on-surface">Penerimaan Barang</a>
    <span aria-hidden="true">/</span>
    <span class="text-on-surface" aria-current="page">{{ $isEdit ? 'Koreksi '.$receipt->formattedNumber() : 'Catat' }}</span>
@endsection

@section('content')
<x-app.kaca>
    <x-ui.page-header :title="$isEdit ? 'Koreksi '.$receipt->formattedNumber() : 'Penerimaan Barang'"
        :subtitle="$isEdit ? 'Koreksi diizinkan dalam 24 jam sejak pencatatan awal selama belum ada putusan sengketa.' : 'Catat hasil penimbangan dan konfirmasi kondisi barang yang diterima.'" />

    @if ($shipments->isEmpty())
        <x-ui.card class="max-w-2xl">
            <div class="grid place-items-center rounded-[16px] border border-dashed border-line-strong px-4 py-12 text-center">
                <p class="text-[16px] font-bold">Belum ada pengiriman yang siap diterima</p>
                <p class="mt-1 max-w-md text-[14px] text-meta">Penerimaan barang baru bisa dicatat setelah Seller menandai pengiriman berstatus Tiba.</p>
                <x-ui.button variant="secondary" :href="route('goods-receipts.index')" class="mt-4">Kembali ke Penerimaan Barang</x-ui.button>
            </div>
        </x-ui.card>
    @else
        @if ($errors->any())
            <x-ui.alert variant="danger" class="mb-4" title="Penerimaan belum tersimpan">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <div class="dash-grid grid grid-cols-1 gap-4 lg:grid-cols-12"
             x-data="{
                shipments: @js($shipmentData),
                shipmentId: @js((string) $selectedShipmentId),
                isEdit: @js($isEdit),
                accepted: @js($acceptedInit !== null ? (string) $acceptedInit : ''),
                rejected: @js($rejectedInit !== null ? (string) $rejectedInit : '0'),
                moisture: @js($moistureInit !== null ? (string) $moistureInit : ''),
                get s() { return this.shipments[this.shipmentId] ?? null },
                get accNum() { const v = parseFloat(this.accepted); return isNaN(v) ? 0 : v; },
                get rejNum() { const v = parseFloat(this.rejected); return isNaN(v) ? 0 : v; },
                get totalRecorded() { return Math.round((this.accNum + this.rejNum) * 100) / 100; },
                get overShipped() { return this.s ? this.totalRecorded > this.s.maxTotal : false; },
                get weightOk() { return this.s ? (this.accNum >= this.s.min && this.accNum <= this.s.max) : true; },
                get moistureOk() {
                    if (! this.s || ! this.s.requiresMoisture) return true;
                    const m = parseFloat(this.moisture);
                    return ! isNaN(m) && m <= this.s.maxMoisture;
                },
                get completedOutOfTolerance() {
                    if (! this.isEdit || ! this.s || ! this.s.isOrderCompleted) return false;
                    if (this.accepted === '' || isNaN(parseFloat(this.accepted)) || this.overShipped) return false;
                    if (this.s.requiresMoisture && (this.moisture === '' || isNaN(parseFloat(this.moisture)))) {
                        return ! this.weightOk;
                    }
                    return ! (this.weightOk && this.moistureOk);
                },
                get evalState() {
                    if (! this.s || this.accepted === '' || isNaN(parseFloat(this.accepted))) return 'empty';
                    if (this.overShipped) return 'invalid_total';
                    if (this.completedOutOfTolerance) return 'rejected_completed';
                    if (this.s.requiresMoisture && (this.moisture === '' || isNaN(parseFloat(this.moisture)))) return 'need_moisture';
                    return (this.weightOk && this.moistureOk) ? 'dalam' : 'di_luar';
                },
                get diffPct() {
                    if (! this.s || ! this.s.volume) return 0;
                    return Math.round(((this.accNum - this.s.volume) / this.s.volume) * 10000) / 100;
                },
                get adjRp() {
                    if (! this.s) return 0;
                    return Math.round((this.accNum - this.s.volume) * this.s.pricePerKg);
                },
                formatRp(n) {
                    const sign = n < 0 ? '-' : (n > 0 ? '+' : '');
                    return sign + 'Rp ' + Math.abs(Math.round(n)).toLocaleString('id-ID');
                },
                formatKg(n) {
                    return n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' kg';
                },
             }">
            <x-ui.card title="Formulir Penerimaan" class="lg:col-span-8" data-rise style="--i: 0">
                <form method="POST" action="{{ $isEdit ? route('goods-receipts.update', $receipt) : route('goods-receipts.store') }}" class="space-y-5">
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    @if ($isEdit)
                        <div class="rounded-[16px] border border-line bg-field px-4 py-3">
                            <p class="text-body-sm text-on-surface-muted">Pengiriman & Order</p>
                            <p class="font-bold">
                                <span class="mono">{{ $receipt->shipmentManifest->displayNumber() }}</span> ·
                                {{ $receipt->shipmentManifest->purchaseOrder->formattedNumber() }} ·
                                {{ $shipmentData[$receipt->shipments_manifests_id_shipment_manifest]['material'] }}
                            </p>
                        </div>
                    @else
                        <x-ui.field label="Pengiriman tiba" for="shipments_manifests_id_shipment_manifest" name="shipments_manifests_id_shipment_manifest" helper="Hanya pengiriman berstatus Tiba yang belum dicatat penerimaannya." required>
                            <x-ui.select id="shipments_manifests_id_shipment_manifest" name="shipments_manifests_id_shipment_manifest" x-model="shipmentId" required>
                                @foreach ($shipments as $s)
                                    @php($po = $s->purchaseOrder)
                                    <option value="{{ $s->id_shipment_manifest }}" @selected((int) $selectedShipmentId === $s->id_shipment_manifest)>
                                        {{ $s->displayNumber() }} · {{ $po->formattedNumber() }} · {{ $po->rfqContract?->listing?->judul ?? 'Material' }} ({{ Format::kg($s->berat_dikirim_kg) }})
                                    </option>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>
                    @endif

                    <div class="rounded-[16px] border border-line bg-field px-4 py-3" x-show="s" x-cloak>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-body-sm text-on-surface-muted" x-text="s?.seller + ' · ' + s?.po"></p>
                                <p class="text-[16px] font-bold" x-text="s?.material + ' (' + s?.shippedLabel + ' dikirim)'"></p>
                            </div>
                            <div class="text-right text-body-sm text-on-surface-muted">
                                <p x-text="s?.rute"></p>
                                <p class="mono" x-text="s?.armada"></p>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.field label="Berat diterima (kg)" for="berat_diterima_kg" name="berat_diterima_kg" helper="Berat yang memenuhi spesifikasi kontrak." required>
                            <x-slot:aside>
                                <span class="text-body-sm text-on-surface-muted" x-show="s" x-cloak>Rentang <span class="tabular-nums" x-text="s?.minLabel + ' – ' + s?.maxLabel"></span></span>
                            </x-slot:aside>
                            <x-ui.input id="berat_diterima_kg" name="berat_diterima_kg" type="number" step="0.01" min="0" inputmode="decimal"
                                        :value="$acceptedInit" x-model="accepted" required />
                        </x-ui.field>

                        <x-ui.field label="Berat ditolak (kg)" for="berat_ditolak_kg" name="berat_ditolak_kg" helper="Barang rusak atau tidak sesuai spesifikasi (isi 0 bila tidak ada).">
                            <x-ui.input id="berat_ditolak_kg" name="berat_ditolak_kg" type="number" step="0.01" min="0" inputmode="decimal"
                                        :value="$rejectedInit" x-model="rejected" />
                        </x-ui.field>
                    </div>

                    <div class="grid gap-4 rounded-[16px] border border-line bg-field px-4 py-3 sm:grid-cols-3" x-show="s" x-cloak>
                        <div>
                            <p class="text-body-sm text-on-surface-muted">Berat dikirim (manifes)</p>
                            <p class="mt-0.5 font-bold tabular-nums" x-text="s?.shippedLabel"></p>
                        </div>
                        <div>
                            <p class="text-body-sm text-on-surface-muted">Total dicatat (diterima + ditolak)</p>
                            <p class="mt-0.5 font-bold tabular-nums" x-text="formatKg(totalRecorded)"></p>
                        </div>
                        <div>
                            <p class="text-body-sm text-on-surface-muted">Batas maksimal total</p>
                            <p class="mt-0.5 font-bold tabular-nums" x-text="s?.maxTotalLabel"></p>
                        </div>
                    </div>

                    <div x-show="overShipped" x-cloak>
                        <x-ui.alert variant="danger">Jumlah berat diterima dan ditolak melebihi batas berat dikirim ditambah toleransi (<span x-text="s?.maxTotalLabel"></span>).</x-ui.alert>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-ui.field label="Kadar air terukur (%)" for="kadar_air_persen" name="kadar_air_persen" helper="Wajib diisi bila kategori material mensyaratkan pemeriksaan kadar air.">
                            <x-slot:aside>
                                <span class="text-body-sm text-on-surface-muted" x-show="s?.requiresMoisture" x-cloak>Maks. <span class="tabular-nums" x-text="s?.maxMoistureLabel"></span></span>
                            </x-slot:aside>
                            <x-ui.input id="kadar_air_persen" name="kadar_air_persen" type="number" step="0.01" min="0" max="100" inputmode="decimal"
                                        :value="$moistureInit" x-model="moisture" x-bind:required="s?.requiresMoisture" />
                        </x-ui.field>

                        <x-ui.field label="Kondisi material" for="kondisi" name="kondisi" required>
                            <x-ui.select id="kondisi" name="kondisi" required>
                                @foreach ($kondisiOptions as $opt)
                                    <option value="{{ $opt }}" @selected($kondisiCurrent === $opt)>{{ $opt }}</option>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>
                    </div>

                    <x-ui.field label="Catatan penerimaan & alasan penolakan" for="catatan" name="catatan" helper="Opsional, maks. 255 karakter. Jelaskan kondisi barang atau alasan berat ditolak bila ada.">
                        <x-ui.textarea id="catatan" name="catatan" rows="3" maxlength="255">{{ old('catatan', $receipt?->catatan) }}</x-ui.textarea>
                    </x-ui.field>

                    <div x-show="completedOutOfTolerance" x-cloak>
                        <x-ui.alert variant="danger">Koreksi ditolak — Order sudah berstatus Selesai dan tidak dapat diubah otomatis ke Sengketa lewat koreksi. Ajukan klaim melalui modul Sengketa.</x-ui.alert>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 border-t border-line pt-4">
                        <x-ui.button variant="text" :href="$isEdit ? route('goods-receipts.show', $receipt) : route('goods-receipts.index')">Batal</x-ui.button>
                        <x-ui.button type="submit" x-bind:disabled="overShipped || completedOutOfTolerance">
                            <x-ui.icon name="check" class="size-[18px]" />
                            {{ $isEdit ? 'Simpan koreksi' : 'Konfirmasi penerimaan' }}
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            <div class="space-y-4 lg:col-span-4">
                <x-ui.card title="Evaluasi Toleransi" data-rise style="--i: 1">
                    <div aria-live="polite" class="space-y-4">
                        <template x-if="evalState === 'empty'">
                            <p class="text-body-md text-on-surface-muted">Masukkan berat diterima untuk melihat pratinjau evaluasi toleransi dan nota penyesuaian.</p>
                        </template>

                        <template x-if="evalState === 'need_moisture'">
                            <x-ui.alert variant="warning">Masukkan kadar air terukur untuk melengkapi evaluasi toleransi.</x-ui.alert>
                        </template>

                        <template x-if="evalState === 'invalid_total'">
                            <x-ui.alert variant="danger">Total berat diterima + ditolak melebihi batas pengiriman.</x-ui.alert>
                        </template>

                        <template x-if="evalState === 'rejected_completed'">
                            <x-ui.alert variant="danger">Di luar toleransi — Koreksi ditolak. Order sudah berstatus <strong>Selesai</strong> dan tidak dapat diubah otomatis ke Sengketa lewat koreksi. Ajukan klaim melalui modul Sengketa.</x-ui.alert>
                        </template>

                        <template x-if="evalState === 'dalam'">
                            <x-ui.alert variant="success">
                                <span x-show="isEdit && s?.isOrderCompleted">Dalam toleransi — Order tetap berstatus <strong>Selesai</strong>.</span>
                                <span x-show="! isEdit || ! s?.isOrderCompleted">Dalam toleransi — Order akan otomatis berstatus <strong>Selesai</strong>.</span>
                            </x-ui.alert>
                        </template>

                        <template x-if="evalState === 'di_luar'">
                            <x-ui.alert variant="danger">
                                <span x-show="isEdit && ! s?.isOrderCompleted">Di luar toleransi — Order tetap berstatus <strong>Sengketa</strong> dan tiket sengketa diperbarui.</span>
                                <span x-show="! isEdit">Di luar toleransi — Order masuk ke <strong>Sengketa</strong> dan tiket sengketa dibuka otomatis.</span>
                            </x-ui.alert>
                        </template>

                        <dl class="space-y-2 border-t border-line pt-3 text-body-md" x-show="s" x-cloak>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-on-surface-muted">Volume PO</dt>
                                <dd class="font-semibold tabular-nums" x-text="s?.volumeLabel"></dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-on-surface-muted">Toleransi (<span x-text="s?.tolerancePct"></span>)</dt>
                                <dd class="font-semibold tabular-nums" x-text="s?.minLabel + ' – ' + s?.maxLabel"></dd>
                            </div>
                            <div class="flex items-center justify-between gap-2" x-show="s?.requiresMoisture">
                                <dt class="text-on-surface-muted">Batas kadar air</dt>
                                <dd class="font-semibold tabular-nums" x-text="s?.maxMoistureLabel"></dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-on-surface-muted">Selisih terhadap PO</dt>
                                <dd class="font-semibold tabular-nums" x-text="(diffPct > 0 ? '+' : '') + diffPct.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%'"></dd>
                            </div>
                            <div class="flex items-center justify-between gap-2 border-t border-line pt-2">
                                <dt class="text-on-surface-muted">Estimasi penyesuaian</dt>
                                <dd class="font-bold tabular-nums" x-text="formatRp(adjRp)"></dd>
                            </div>
                        </dl>
                    </div>
                </x-ui.card>

                <x-ui.card title="Ketentuan koreksi" data-rise style="--i: 2">
                    <p class="text-body-md text-on-surface-muted">Koreksi data penerimaan hanya diizinkan dalam <strong>24 jam</strong> sejak pencatatan awal dan selama belum ada putusan sengketa dari Admin. Untuk order berstatus <strong>Selesai</strong>, hasil koreksi harus tetap berada dalam batas toleransi.</p>
                </x-ui.card>
            </div>
        </div>
    @endif
</x-app.kaca>
@endsection
