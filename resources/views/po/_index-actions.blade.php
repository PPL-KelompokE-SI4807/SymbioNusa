<div class="flex flex-wrap items-center gap-3 lg:inline-flex lg:justify-end">
    <x-ui.button href="{{ route('po.show', $order) }}" variant="secondary" class="min-h-11 min-w-11 lg:min-h-0 lg:min-w-0">
        Lihat
    </x-ui.button>
    @can('delete', $order)
        <form method="POST" action="{{ route('po.destroy', $order) }}" class="inline" onsubmit="return confirm('Hapus draf {{ $order->formattedNumber() }}?')">
            @csrf
            @method('DELETE')
            <x-ui.button type="submit" variant="text-danger" class="min-h-11 min-w-11 px-2 lg:min-h-9 lg:min-w-0 lg:px-0">
                Hapus Draf
            </x-ui.button>
        </form>
    @elseif (auth()->user()?->can('cancel', $order) && $order->canBeCancelled())
        <form method="POST" action="{{ route('po.cancel', $order) }}" class="inline" onsubmit="return confirm('Batalkan {{ $order->formattedNumber() }}?')">
            @csrf
            <x-ui.button type="submit" variant="text-danger" class="min-h-11 min-w-11 px-2 lg:min-h-9 lg:min-w-0 lg:px-0">
                Batalkan
            </x-ui.button>
        </form>
    @endcan
</div>
