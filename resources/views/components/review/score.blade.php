@use('App\Support\Format')
@props(['score' => null, 'detailed' => false])

@if ($score === null)
    <p class="text-body-sm text-meta">Belum ada ulasan.</p>
@else
    <p class="flex flex-wrap items-baseline gap-x-2 gap-y-1 text-body-sm">
        <span class="font-semibold tabular-nums text-ink">
            <span aria-hidden="true" class="text-accent-text">★</span>
            <span class="sr-only">Skor mitra</span>
            {{ Format::number($score['overall'], 1) }}/5
        </span>
        <span class="text-meta">dari {{ Format::number($score['count']) }} ulasan</span>
    </p>
    @if ($detailed)
        <dl class="mt-3 space-y-2 border-t border-line pt-3 text-body-sm">
            @foreach (['mutu' => 'Mutu', 'ketepatan' => 'Ketepatan', 'komunikasi' => 'Komunikasi'] as $aspect => $label)
                <div class="flex items-baseline justify-between gap-3">
                    <dt class="text-meta">{{ $label }}</dt>
                    <dd class="font-semibold tabular-nums text-ink">{{ $score[$aspect] === null ? '—' : Format::number($score[$aspect], 1).'/5' }}</dd>
                </div>
            @endforeach
        </dl>
    @endif
@endif
