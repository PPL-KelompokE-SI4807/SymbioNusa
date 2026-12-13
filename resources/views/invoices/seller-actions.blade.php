<div class="flex flex-wrap items-center gap-2">
    <x-ui.button :href="route('invoices.show', $invoice)" variant="text" class="min-h-11"
                 :aria-label="'Lihat invoice '.$invoice->nomor">Lihat</x-ui.button>
    @include('invoices.download-link')
    @if (config('invoices.void_enabled') && $invoice->invoiceStatus() === \App\Enums\InvoiceStatus::TERBIT)
        @can('void', $invoice)
            <x-ui.button variant="danger" size="lg" aria-haspopup="dialog"
                         data-action="{{ route('seller.invoices.void', $invoice) }}" data-number="{{ $invoice->nomor }}"
                         @click="voidAction = $el.dataset.action; voidNumber = $el.dataset.number; $refs.voidForm.reset(); $refs.voidDialog.showModal()">
                Void
            </x-ui.button>
        @endcan
    @endif
</div>
