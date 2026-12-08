@if ($deadline)
    <span class="{{ $isOverdue ? 'font-medium text-error' : 'text-on-surface' }}">
        {{ \App\Support\Format::datetime($deadline) }}
    </span>
    @if ($isOverdue)
        <span class="block text-body-xs text-error">Melewati batas</span>
    @endif
@else
    <span class="text-on-surface-muted">–</span>
@endif
