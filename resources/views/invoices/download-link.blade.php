@can('download', $invoice)
    <x-ui.button :href="route('invoices.download', $invoice)" variant="secondary" size="lg">Unduh PDF</x-ui.button>
@endcan
