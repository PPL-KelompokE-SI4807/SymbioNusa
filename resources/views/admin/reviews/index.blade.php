@extends('layouts.app')

@section('title', 'Moderasi Ulasan')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
    <span class="mx-2" aria-hidden="true">/</span>
    <span aria-current="page">Moderasi Ulasan</span>
@endsection

@section('content')
    <x-app.kaca class="min-w-0 space-y-4">
        <x-ui.page-header title="Moderasi Ulasan" subtitle="Tinjau dan hapus ulasan mitra yang melanggar ketentuan penggunaan." />

        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        @error('alasan')
            <x-ui.alert variant="error">{{ $message }}</x-ui.alert>
        @enderror

        <x-ui.card>
            <form method="GET" action="{{ route('admin.reviews.index') }}" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4 xl:items-end">
                <x-ui.field name="rating" label="Rating">
                    <x-ui.select id="rating" name="rating">
                        <option value="">Semua rating</option>
                        @foreach (range(5, 1) as $rating)
                            <option value="{{ $rating }}" @selected((string) ($filters['rating'] ?? '') === (string) $rating)>{{ $rating }} bintang</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>
                <x-ui.field name="mulai" label="Order selesai sejak">
                    <x-ui.input id="mulai" name="mulai" type="date" :value="$filters['mulai'] ?? ''" />
                </x-ui.field>
                <x-ui.field name="akhir" label="Order selesai hingga">
                    <x-ui.input id="akhir" name="akhir" type="date" :value="$filters['akhir'] ?? ''" />
                </x-ui.field>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit">Terapkan</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('admin.reviews.index')">Reset</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card class="min-w-0">
            <x-ui.table label="Daftar ulasan mitra">
                <x-slot:head>
                    <th scope="col" class="px-3">Order</th>
                    <th scope="col" class="px-3">Pemberi</th>
                    <th scope="col" class="px-3">Penerima</th>
                    <th scope="col" class="px-3">Rating</th>
                    <th scope="col" class="px-3">Komentar</th>
                    <th scope="col" class="px-3">Tanggal ulasan</th>
                    <th scope="col" class="px-3">Aksi</th>
                </x-slot:head>

                @forelse ($reviews as $review)
                    @php
                        $orderNumber = $review->purchaseOrder->formattedNumber();
                        $authorName = $review->authorCompany->nama;
                    @endphp
                    <tr class="h-14 border-t border-line align-top">
                        <th scope="row" class="whitespace-nowrap px-3 py-3">{{ $orderNumber }}</th>
                        <td class="px-3 py-3">{{ $authorName }}</td>
                        <td class="px-3 py-3">{{ $review->targetCompany->nama }}</td>
                        <td class="whitespace-nowrap px-3 py-3"><span aria-hidden="true">★</span> {{ $review->rating }}/5</td>
                        <td class="min-w-40 break-words px-3 py-3">
                            @if (filled($review->komentar) && mb_strlen($review->komentar) > 70)
                                <details>
                                    <summary class="cursor-pointer rounded-sm text-primary focus-visible:outline-2 focus-visible:outline-focus-ring">{{ \Illuminate\Support\Str::limit($review->komentar, 70) }}</summary>
                                    <p class="mt-2">{{ $review->komentar }}</p>
                                </details>
                            @else
                                {{ $review->komentar ?: '—' }}
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            {{ $review->dibuat_pada ? $review->dibuat_pada->timezone('Asia/Jakarta')->format('d/m/Y H:i').' WIB' : '—' }}
                        </td>
                        <td class="px-3 py-3" x-data>
                            <x-ui.button variant="text-danger" @click="$refs.confirmation.showModal()">Hapus</x-ui.button>
                            <dialog x-ref="confirmation" aria-labelledby="hapus-ulasan-{{ $review->getKey() }}"
                                aria-describedby="audit-ulasan-{{ $review->getKey() }}"
                                class="glass-strong fixed inset-0 m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-auto rounded-lg p-5 text-ink backdrop:bg-ink/60">
                                <h2 id="hapus-ulasan-{{ $review->getKey() }}" class="card-title">Hapus ulasan {{ $authorName }} untuk {{ $orderNumber }}?</h2>
                                <p id="audit-ulasan-{{ $review->getKey() }}" class="my-3 text-body-sm text-meta">Penghapusan dan alasannya dicatat di log audit.</p>
                                <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="space-y-3">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.field :for="'alasan-'.$review->getKey()" label="Alasan penghapusan" :required="true">
                                        <x-ui.textarea :id="'alasan-'.$review->getKey()" name="alasan" maxlength="512" required autofocus />
                                    </x-ui.field>
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <x-ui.button variant="secondary" @click="$refs.confirmation.close()">Batal</x-ui.button>
                                        <x-ui.button type="submit" variant="danger">Hapus ulasan</x-ui.button>
                                    </div>
                                </form>
                            </dialog>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-6 text-on-surface-muted">Tidak ada ulasan yang cocok.</td></tr>
                @endforelse
            </x-ui.table>

            @if ($reviews->hasPages())
                <div class="mt-4">{{ $reviews->links() }}</div>
            @endif
        </x-ui.card>
    </x-app.kaca>
@endsection
