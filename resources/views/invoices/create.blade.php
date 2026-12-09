@extends('layouts.app')

@section('title', 'Terbitkan Invoice')

@section('breadcrumb')
    <a href="{{ route('seller.invoices.manage') }}" class="hover:underline">Invoice</a>
    <span class="mx-2" aria-hidden="true">/</span>
    <span class="text-ink" aria-current="page">Terbitkan Invoice</span>
@endsection

@section('content')
    <x-app.kaca>
        <x-ui.page-header title="Terbitkan Invoice" subtitle="Terbitkan tagihan atas PO yang telah lolos inspeksi." />

        @if ($orders === [])
            <x-ui.alert title="Tidak ada PO yang siap ditagih">
                PO yang sudah lolos inspeksi dan belum memiliki invoice akan muncul di sini.
                <a href="{{ route('po.index') }}" class="font-semibold underline">Lihat Purchase Order</a>
            </x-ui.alert>
        @elseif ($preview === null)
            <x-ui.alert variant="warning" title="Nomor invoice tahun ini sudah habis" />
        @else
            @php
                $choice = old('purchase_orders_id_purchase_order', $selectedOrder);
                $selected = is_scalar($choice) && isset($orders[(string) $choice]) ? (string) $choice : '';
                $selectedDetails = $orders[$selected] ?? [];
            @endphp

            <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                <x-ui.card title="Purchase Order">
                    <form method="POST" action="{{ route('seller.invoices.store') }}" class="space-y-6"
                          x-data="{ selected: {{ \Illuminate\Support\Js::from($selected) }}, orders: {{ \Illuminate\Support\Js::from($orders) }} }">
                        @csrf

                        <x-ui.field name="purchase_orders_id_purchase_order" for="invoice-po" label="Purchase Order (Lolos Inspeksi)" required>
                            <x-ui.select id="invoice-po" name="purchase_orders_id_purchase_order" x-model="selected" required
                                         :aria-describedby="$errors->has('purchase_orders_id_purchase_order') ? 'invoice-po-error' : null">
                                <option value="">Pilih PO</option>
                                @foreach ($orders as $id => $order)
                                    <option value="{{ $id }}" @selected($selected === (string) $id)>
                                        {{ $order['number'] }} · {{ $order['buyer'] }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>

                        <div class="space-y-5" aria-live="polite" aria-atomic="true">
                            <dl class="grid gap-3 sm:grid-cols-2">
                                @foreach (['buyer' => 'Buyer', 'material' => 'Material'] as $key => $label)
                                    <div class="min-w-0 rounded-md border border-line bg-field p-3">
                                        <dt class="text-body-sm text-meta">{{ $label }}</dt>
                                        <dd class="break-words font-semibold text-ink" x-text="orders[selected]?.['{{ $key }}'] ?? '–'">{{ $selectedDetails[$key] ?? '–' }}</dd>
                                    </div>
                                @endforeach
                            </dl>

                            <section class="space-y-3" aria-labelledby="invoice-summary-title">
                                <h2 id="invoice-summary-title" class="card-title">Rincian Tagihan</h2>
                                <dl class="grid gap-3 sm:grid-cols-2">
                                    @foreach (['No. Invoice (pratinjau)' => $preview, 'Tanggal terbit' => $issuedOn, 'Jatuh tempo' => $dueOn] as $label => $value)
                                        <div class="min-w-0 rounded-md border border-line bg-field p-3">
                                            <dt class="text-body-sm text-meta">{{ $label }}</dt>
                                            <dd class="break-words font-semibold tabular-nums text-ink">{{ $value }}</dd>
                                        </div>
                                    @endforeach
                                    @foreach (['volume' => 'Volume nominal', 'price' => 'Harga per kg', 'total' => 'Total tagihan'] as $key => $label)
                                        <div @class(['min-w-0 rounded-md border border-line bg-field p-3', 'sm:col-span-2' => $key === 'total'])>
                                            <dt class="text-body-sm text-meta">{{ $label }}</dt>
                                            <dd @class(['break-words font-semibold tabular-nums text-ink', 'text-title-lg' => $key === 'total'])
                                                x-text="orders[selected]?.['{{ $key }}'] ?? '–'">{{ $selectedDetails[$key] ?? '–' }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </section>
                        </div>

                        <div class="flex flex-wrap justify-end gap-2 border-t border-line pt-4">
                            <x-ui.button :href="route('seller.invoices.manage')" variant="secondary">Batal</x-ui.button>
                            <x-ui.button type="submit" ::disabled="!selected">Terbitkan Invoice</x-ui.button>
                        </div>
                    </form>
                </x-ui.card>

                <x-ui.card title="Aturan & Info">
                    <ul class="list-disc space-y-2 pl-5 text-body-md text-ink">
                        <li>Jatuh tempo tiga hari kalender sejak terbit.</li>
                        <li>Nomor akhir ditentukan saat invoice diterbitkan.</li>
                        <li>Selisih berat dicatat lewat nota penyesuaian saat penerimaan.</li>
                    </ul>
                </x-ui.card>
            </div>
        @endif
    </x-app.kaca>
@endsection
