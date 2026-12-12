@extends('layouts.app')

{{-- SCREENS 26 · Sengketa & Klaim Ketidaksesuaian (PBI-13 / SYM-17), Kaca. --}}

@php
    use App\Enums\DisputeStatus;
    use App\Enums\OrderStatus;
    use App\Services\Dispute\DisputeService;
    use App\Support\Format;

    $user = auth()->user();
    $total = array_sum($counts);
    $openCount = $counts[DisputeStatus::DIBUKA->value] ?? 0;
    $processCount = $counts[DisputeStatus::DIPROSES->value] ?? 0;
    $doneCount = $counts[DisputeStatus::SELESAI->value] ?? 0;
    $activeCount = $openCount + $processCount;
@endphp

@section('title', 'Sengketa & Klaim')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:text-on-surface">Dashboard</a>
    <span aria-hidden="true">/</span>
    <span class="text-on-surface" aria-current="page">Sengketa &amp; Klaim</span>
@endsection

@section('content')
<x-app.kaca>
    <x-ui.page-header title="Sengketa & Klaim" subtitle="Tinjau tiket sengketa, tanggapan para pihak, dan putusan akhir Admin.">
        @if ($canCreate)
            <x-slot:actions>
                <x-ui.button :href="route('disputes.create')">
                    <x-ui.icon name="plus" class="size-[18px]" />
                    Buat tiket
                </x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if (session('status'))
        <x-ui.alert variant="success" class="mb-4">{{ session('status') }}</x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert variant="danger" class="mb-4" title="Tindakan belum dapat diproses">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <x-ui.summary-strip label="Ringkasan sengketa" class="mb-4" data-rise style="--i: 0">
        <x-ui.kpi label="Total tiket" :value="Format::number($total)" caption="Seluruh tiket terlihat" />
        <x-ui.kpi label="Dibuka" :value="Format::number($openCount)" caption="Menunggu tanggapan" :tone="$openCount > 0 ? 'danger' : 'plain'" />
        <x-ui.kpi label="Diproses" :value="Format::number($processCount)" caption="Sudah ditanggapi" :tone="$processCount > 0 ? 'warning' : 'plain'" />
        <x-ui.kpi label="Selesai" :value="Format::number($doneCount)" caption="Sudah diputus Admin" tone="success" />
    </x-ui.summary-strip>

    <x-ui.card class="mb-4" data-rise style="--i: 1">
        <form method="GET" action="{{ route('disputes.index') }}" class="flex flex-wrap items-end gap-3" role="search">
            <div class="min-w-0 flex-1 basis-56">
                <label for="q" class="sr-only">Cari tiket sengketa</label>
                <x-ui.input id="q" name="q" icon="search" :value="$search" placeholder="Cari nomor tiket, PO, pelapor, atau uraian" />
            </div>
            <div class="basis-48">
                <label for="status" class="sr-only">Status tiket</label>
                <x-ui.select id="status" name="status">
                    <option value="">Semua status ({{ $total }})</option>
                    @foreach (DisputeStatus::cases() as $case)
                        <option value="{{ $case->value }}" @selected($statusFilter === $case)>{{ $case->label() }} ({{ $counts[$case->value] ?? 0 }})</option>
                    @endforeach
                </x-ui.select>
            </div>
            <x-ui.button type="submit" variant="secondary">Terapkan</x-ui.button>
        </form>
    </x-ui.card>

    @if ($disputes->isEmpty() && $selected === null)
        <x-ui.card data-rise style="--i: 2">
            <div class="grid place-items-center rounded-[16px] border border-dashed border-line-strong px-4 py-12 text-center">
                @if ($search !== '' || $statusFilter !== null)
                    <p class="text-[16px] font-bold">Tidak ada tiket sengketa yang cocok</p>
                    <p class="mt-1 text-body-md text-on-surface-muted">Ubah kata kunci atau saringan status, atau <a href="{{ route('disputes.index') }}" class="font-semibold text-primary underline">lihat semua tiket</a>.</p>
                @else
                    <p class="text-[16px] font-bold">Belum ada tiket sengketa</p>
                    <p class="mt-1 max-w-md text-body-md text-on-surface-muted">Tiket sengketa terbuka otomatis saat penerimaan di luar toleransi, atau dapat dibuka manual bila terjadi ketidaksesuaian transaksi.</p>
                    @if ($canCreate)
                        <x-ui.button variant="secondary" :href="route('disputes.create')" class="mt-4">Buat tiket sengketa</x-ui.button>
                    @endif
                @endif
            </div>
        </x-ui.card>
    @else
        <div class="dash-grid grid grid-cols-1 gap-4 lg:grid-cols-12">
            {{-- Panel Kiri: Daftar Tiket --}}
            <x-ui.card title="Tiket Sengketa" class="min-w-0 lg:col-span-4" :padding="false" data-rise style="--i: 2">
                <x-slot:actions>
                    <span class="kaca-flag px-2 py-0.5 text-body-sm font-semibold text-danger">{{ $activeCount }} aktif</span>
                </x-slot:actions>

                <ul class="divide-y divide-line px-3 pb-3">
                    @foreach ($disputes as $d)
                        @php($isSelected = $selected !== null && $selected->id_dispute === $d->id_dispute)
                        @php($dOrder = $d->purchaseOrder)
                        <li class="py-1.5">
                            <a href="{{ route('disputes.show', $d) }}"
                               @class([
                                   'block rounded-[14px] border px-3.5 py-3 transition-colors',
                                   'border-primary bg-primary-soft' => $isSelected,
                                   'border-transparent bg-field hover:border-line-strong' => ! $isSelected,
                               ])>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="mono font-bold text-on-surface">{{ $d->formattedNumber() }}</span>
                                    <x-ui.badge :variant="$d->status->badge()">{{ $d->status->label() }}</x-ui.badge>
                                </div>
                                <p class="mt-1 truncate text-body-md font-semibold text-on-surface">{{ $d->jenis->label() }}</p>
                                <p class="mt-0.5 truncate text-body-sm text-on-surface-muted">
                                    <span class="mono">{{ $dOrder->formattedNumber() }}</span> · {{ $d->company?->nama ?? 'Pelapor' }}
                                </p>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($disputes->hasPages())
                    <div class="border-t border-line px-4 py-3">{{ $disputes->links() }}</div>
                @endif
            </x-ui.card>

            {{-- Panel Tengah: Detail Tiket & Utas Tanggapan --}}
            <div class="min-w-0 space-y-4 lg:col-span-5">
                @if ($selected !== null)
                    @php($po = $selected->purchaseOrder)
                    @php($listing = $po->rfqContract?->listing)
                    @php($reporterIsBuyer = (int) $selected->companies_id_company === (int) $po->companies_id_buyer)

                    <x-ui.card class="min-w-0" data-rise style="--i: 3">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="mono text-body-sm font-semibold text-primary">{{ $selected->formattedNumber() }} · {{ $selected->jenis->label() }}</p>
                                <h2 class="mt-0.5 text-[20px] font-black leading-tight">{{ $listing?->judul ?? 'Sengketa '.$po->formattedNumber() }}</h2>
                                <p class="mt-1 text-body-sm text-on-surface-muted">
                                    Pelapor: <strong class="text-on-surface">{{ $selected->company?->nama ?? '–' }}</strong>
                                    ({{ $reporterIsBuyer ? 'Buyer' : 'Seller' }})
                                </p>
                            </div>
                            <x-ui.badge :variant="$selected->status->badge()">{{ $selected->status->label() }}</x-ui.badge>
                        </div>

                        <dl class="mt-4 grid gap-3 rounded-[16px] border border-line bg-field p-3.5 sm:grid-cols-3">
                            <div>
                                <dt class="text-body-sm text-on-surface-muted">Pesanan</dt>
                                <dd class="mono mt-0.5 font-bold">
                                    <a href="{{ route('po.show', $po) }}" class="text-primary hover:underline">{{ $po->formattedNumber() }}</a>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-body-sm text-on-surface-muted">Nilai transaksi</dt>
                                <dd class="mt-0.5 font-bold tabular-nums">{{ Format::rupiah($po->totalNominal()) }}</dd>
                            </div>
                            <div>
                                <dt class="text-body-sm text-on-surface-muted">{{ $receipt ? 'Realisasi terima' : 'Volume kontrak' }}</dt>
                                <dd class="mt-0.5 font-bold tabular-nums">
                                    {{ $receipt ? Format::kg($receipt->berat_diterima_kg) : Format::kg($po->volume_kg) }}
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-5 space-y-3">
                            <h3 class="text-label-md font-semibold text-on-surface-muted">Riwayat laporan &amp; tanggapan</h3>

                            {{-- Laporan awal --}}
                            <div class="min-w-0 rounded-[16px] border border-line bg-field p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-bold">{{ $selected->company?->nama ?? 'Pelapor' }}</span>
                                    <span class="text-body-sm text-on-surface-muted">{{ $reporterIsBuyer ? 'Buyer · Laporan awal' : 'Seller · Laporan awal' }}</span>
                                </div>
                                <p class="mt-2 whitespace-pre-line break-words text-body-md">{{ $selected->deskripsi ?: 'Belum ada uraian laporan.' }}</p>

                                @if ($selected->bukti_url)
                                    <div class="mt-3 min-w-0">
                                        <x-ui.button variant="secondary" size="md" :href="route('disputes.evidence', $selected)" class="max-w-full min-w-0">
                                            <x-ui.icon name="download" class="size-4 shrink-0" />
                                            <span class="truncate">Unduh bukti laporan</span>
                                        </x-ui.button>
                                        <p class="mt-1.5 truncate text-body-sm text-on-surface-muted" title="{{ $selected->evidenceFileName() }}">
                                            {{ $selected->evidenceFileName() }}
                                        </p>
                                    </div>
                                @endif
                            </div>

                            {{-- Tanggapan pihak lawan --}}
                            @forelse ($responses as $resp)
                                <div class="min-w-0 rounded-[16px] border border-line bg-field p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-bold">{{ $resp['company_nama'] }}</span>
                                        <span class="text-body-sm text-on-surface-muted">
                                            {{ $resp['actor_nama'] }} · {{ Format::datetime($resp['waktu']) }}
                                        </span>
                                    </div>
                                    <p class="mt-2 whitespace-pre-line break-words text-body-md">{{ $resp['pesan'] }}</p>

                                    @if ($resp['bukti_url'])
                                        <div class="mt-3 min-w-0">
                                            <x-ui.button variant="secondary" size="md" :href="route('disputes.response-evidence', [$selected, $resp['id']])" class="max-w-full min-w-0">
                                                <x-ui.icon name="download" class="size-4 shrink-0" />
                                                <span class="truncate">Unduh bukti tanggapan</span>
                                            </x-ui.button>
                                            <p class="mt-1.5 truncate text-body-sm text-on-surface-muted" title="{{ $resp['bukti_nama'] }}">
                                                {{ $resp['bukti_nama'] }}
                                            </p>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                @if ($selected->status === DisputeStatus::DIBUKA)
                                    <p class="text-body-sm text-on-surface-muted">Belum ada tanggapan dari pihak lawan.</p>
                                @endif
                            @endforelse

                            {{-- Putusan Admin bila sudah selesai --}}
                            @if ($selected->putusan)
                                <div class="rounded-[16px] border border-primary/30 bg-primary-soft p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-bold text-primary">Putusan Admin</span>
                                        @if ($resolution && $resolution['waktu'])
                                            <span class="text-body-sm text-on-surface-muted">{{ Format::datetime($resolution['waktu']) }}</span>
                                        @endif
                                    </div>
                                    <p class="mt-2 whitespace-pre-line text-body-md">{{ $selected->putusan }}</p>
                                </div>
                            @endif
                        </div>

                        {{-- Form Tanggapan Pihak Lawan --}}
                        @can('respond', $selected)
                            <form method="POST" action="{{ route('disputes.respond', $selected) }}" enctype="multipart/form-data" class="mt-5 space-y-4 border-t border-line pt-4">
                                @csrf
                                <x-ui.field label="Kirim tanggapan pihak lawan" for="tanggapan" name="tanggapan" helper="Maksimal 1.000 karakter. Tanggapan pertama mengubah status tiket menjadi Diproses." required>
                                    <x-ui.textarea id="tanggapan" name="tanggapan" rows="3" maxlength="1000" required>{{ old('tanggapan') }}</x-ui.textarea>
                                </x-ui.field>

                                <x-ui.field label="Lampiran bukti tambahan (opsional)" for="bukti_tanggapan" name="bukti" helper="PDF, JPG, atau PNG maks. 5 MB.">
                                    <input id="bukti_tanggapan" name="bukti" type="file" accept=".pdf,.jpg,.jpeg,.png"
                                           class="block w-full rounded-sm border border-outline-control bg-surface px-3 py-2 text-body-md text-on-surface file:mr-3 file:rounded-sm file:border-0 file:bg-primary-soft file:px-3 file:py-1 file:text-label-md file:font-semibold file:text-primary" />
                                </x-ui.field>

                                <div class="flex justify-end">
                                    <x-ui.button type="submit">
                                        <x-ui.icon name="send" class="size-4" />
                                        Kirim tanggapan
                                    </x-ui.button>
                                </div>
                            </form>
                        @endcan

                        {{-- Aksi Tarik Tiket (Delete-dominant) --}}
                        @can('withdraw', $selected)
                            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                                <p class="text-body-sm text-on-surface-muted">Pelapor dapat menarik tiket selama belum ditanggapi pihak lawan dan belum diputus Admin.</p>
                                <form method="POST" action="{{ route('disputes.withdraw', $selected) }}"
                                      onsubmit="return confirm('Tarik tiket sengketa ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="danger">
                                        <x-ui.icon name="ban" class="size-4" />
                                        Tarik tiket
                                    </x-ui.button>
                                </form>
                            </div>
                        @endcan
                    </x-ui.card>
                @endif
            </div>

            {{-- Panel Kanan: Putusan Admin / Ringkasan Tiket --}}
            <div class="min-w-0 space-y-4 lg:col-span-3">
                @if ($selected !== null)
                    @php($po = $selected->purchaseOrder)

                    @can('resolve', $selected)
                        <x-ui.card title="Putusan Admin" class="min-w-0" data-rise style="--i: 4"
                                   x-data="{ keputusan: @js(old('keputusan') === DisputeService::DECISION_CANCELLATION && $po->status !== OrderStatus::SELESAI ? DisputeService::DECISION_CANCELLATION : DisputeService::DECISION_ADJUSTMENT) }">
                            <form method="POST" action="{{ route('disputes.resolve', $selected) }}" class="space-y-4">
                                @csrf

                                <x-ui.field label="Putusan" for="keputusan" name="keputusan" helper="Opsi Penggantian barang belum tersedia sementara karena alur pengiriman pengganti masih menunggu keputusan tim." required>
                                    <x-ui.select id="keputusan" name="keputusan" x-model="keputusan" required>
                                        <option value="{{ DisputeService::DECISION_ADJUSTMENT }}">Penyesuaian harga</option>
                                        <option value="{{ DisputeService::DECISION_REPLACEMENT }}" disabled>Penggantian barang (belum tersedia)</option>
                                        @if ($po->status !== OrderStatus::SELESAI)
                                            <option value="{{ DisputeService::DECISION_CANCELLATION }}">Pembatalan transaksi</option>
                                        @endif
                                    </x-ui.select>
                                </x-ui.field>

                                <div x-show="keputusan === '{{ DisputeService::DECISION_ADJUSTMENT }}'" x-cloak>
                                    <x-ui.field label="Nilai penyesuaian / pengembalian (Rp)" for="nilai_penyesuaian_rp" name="nilai_penyesuaian_rp" helper="Wajib diisi untuk penyesuaian harga.">
                                        <x-ui.input id="nilai_penyesuaian_rp" name="nilai_penyesuaian_rp" type="number" step="0.01" min="0" inputmode="decimal"
                                                    :value="old('nilai_penyesuaian_rp', $receipt?->nilai_penyesuaian_rp !== null ? abs((float) $receipt->nilai_penyesuaian_rp) : '')"
                                                    x-bind:required="keputusan === '{{ DisputeService::DECISION_ADJUSTMENT }}'" />
                                    </x-ui.field>
                                </div>

                                <x-ui.field label="Dasar putusan" for="dasar_putusan" name="dasar_putusan" helper="Maksimal 400 karakter." required>
                                    <x-ui.textarea id="dasar_putusan" name="dasar_putusan" rows="4" maxlength="400" required>{{ old('dasar_putusan') }}</x-ui.textarea>
                                </x-ui.field>

                                <div class="rounded-[14px] border border-line bg-field p-3 text-body-sm">
                                    <p class="font-semibold text-on-surface">Dampak status order</p>
                                    <p class="mt-1 text-on-surface-muted" x-show="keputusan === '{{ DisputeService::DECISION_CANCELLATION }}'">
                                        {{ $po->status->label() }} → <strong>Dibatalkan</strong> (stok listing dikembalikan {{ Format::kg($po->volume_kg) }}).
                                    </p>
                                    <p class="mt-1 text-on-surface-muted" x-show="keputusan !== '{{ DisputeService::DECISION_CANCELLATION }}'">
                                        {{ $po->status === OrderStatus::SELESAI ? 'Tetap Selesai' : $po->status->label().' → Selesai' }}.
                                    </p>
                                </div>

                                <x-ui.button type="submit" class="w-full">
                                    <x-ui.icon name="check" class="size-4" />
                                    Tetapkan putusan
                                </x-ui.button>
                            </form>
                        </x-ui.card>
                    @endcan

                    <x-ui.card title="Info order & para pihak" class="min-w-0" data-rise style="--i: 5">
                        <dl class="space-y-3 text-body-md">
                            <div>
                                <dt class="text-body-sm text-on-surface-muted">Status order saat ini</dt>
                                <dd class="mt-1">
                                    <x-ui.badge :variant="$po->status->badge()">{{ $po->status->label() }}</x-ui.badge>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-body-sm text-on-surface-muted">Seller</dt>
                                <dd class="font-semibold">{{ $po->seller?->nama ?? '–' }}</dd>
                            </div>
                            <div>
                                <dt class="text-body-sm text-on-surface-muted">Buyer</dt>
                                <dd class="font-semibold">{{ $po->buyer?->nama ?? '–' }}</dd>
                            </div>
                            <div>
                                <dt class="text-body-sm text-on-surface-muted">Toleransi kontrak</dt>
                                <dd class="font-semibold tabular-nums">{{ Format::number($po->toleransi_persen, 2) }}% ({{ Format::kg($po->minVolumeKg()) }} – {{ Format::kg($po->maxVolumeKg()) }})</dd>
                            </div>
                        </dl>

                        <div class="mt-4 space-y-2 border-t border-line pt-4">
                            <x-ui.button variant="secondary" class="w-full" :href="route('po.show', $po)">
                                Lihat Purchase Order
                            </x-ui.button>
                            @if ($receipt)
                                <x-ui.button variant="text" class="w-full" :href="route('goods-receipts.show', $receipt)">
                                    Lihat Penerimaan Barang
                                </x-ui.button>
                            @endif
                        </div>
                    </x-ui.card>
                @endif
            </div>
        </div>
    @endif
</x-app.kaca>
@endsection
