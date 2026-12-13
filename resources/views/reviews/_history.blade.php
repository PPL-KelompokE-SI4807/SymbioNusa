<x-ui.card class="min-w-0 space-y-3">
    <h2 class="card-title">Riwayat Ulasan Saya</h2>
    <x-ui.table label="Riwayat ulasan saya">
        <x-slot:head>
            <th scope="col" class="px-3">Order</th>
            <th scope="col" class="px-3">Rating</th>
            <th scope="col" class="px-3">Status</th>
            <th scope="col" class="px-3">Aksi</th>
        </x-slot:head>
        @forelse ($reviews as $historyReview)
            @php($canEdit = auth()->user()->can('update', $historyReview))
            <tr class="border-t border-line">
                <th scope="row" class="px-3 py-3">
                    <span class="whitespace-nowrap">{{ $historyReview->purchaseOrder->formattedNumber() }}</span>
                    <span class="block text-body-sm font-normal text-meta">{{ $historyReview->targetCompany?->nama ?? 'Mitra' }}</span>
                </th>
                <td class="whitespace-nowrap px-3 py-3"><span aria-hidden="true">★</span> {{ $historyReview->rating }}/5</td>
                <td class="px-3 py-3 {{ $canEdit ? 'text-primary' : 'text-meta' }}">{{ $canEdit ? 'Dapat disunting' : 'Terkunci' }}</td>
                <td class="px-3 py-3">
                    <a href="{{ route('reviews.show', $historyReview) }}" class="font-semibold text-primary hover:underline"
                       aria-label="{{ $canEdit ? 'Sunting' : 'Lihat' }} ulasan {{ $historyReview->purchaseOrder->formattedNumber() }}">
                        {{ $canEdit ? 'Sunting' : 'Lihat' }}
                    </a>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-3 py-4 text-body-sm text-meta">Belum ada ulasan yang dikirim.</td></tr>
        @endforelse
    </x-ui.table>
    {{ $reviews->links() }}
</x-ui.card>
