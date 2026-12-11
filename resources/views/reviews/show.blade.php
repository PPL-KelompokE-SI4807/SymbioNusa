@extends('layouts.app')

@php
    $heading = $review === null ? 'Tulis Ulasan' : ($editable ? 'Sunting Ulasan' : 'Lihat Ulasan');
    $aspects = ['rating_mutu' => 'Mutu', 'rating_ketepatan' => 'Ketepatan', 'rating_komunikasi' => 'Komunikasi'];
    $initialRatings = [];
    foreach ($aspects as $field => $label) {
        $value = old($field, $review?->{$field});
        $initialRatings[$field] = in_array($value, [1, 2, 3, 4, 5, '1', '2', '3', '4', '5'], true) ? (int) $value : 0;
    }
    $comment = old('komentar', $review?->komentar);
@endphp

@section('title', $heading)
@section('breadcrumb')
    <a href="{{ route('reviews.index') }}" class="hover:underline">Ulasan</a>
    <span class="mx-2" aria-hidden="true">/</span>
    <span aria-current="page">{{ $order->formattedNumber() }}</span>
@endsection

@section('content')
    <x-app.kaca class="min-w-0 space-y-4">
        <x-ui.page-header title="Ulasan & Rating" subtitle="Satu ulasan per PO selesai, dapat disunting dalam tujuh hari." />

        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif
        @error('ulasan')
            <x-ui.alert variant="error">{{ $message }}</x-ui.alert>
        @enderror

        <div class="grid min-w-0 gap-4 xl:grid-cols-2 xl:items-start">
            <x-ui.card class="min-w-0 space-y-4">
                <div>
                    <h2 class="card-title">{{ $heading }} — {{ $order->formattedNumber() }}</h2>
                    <p class="mt-1 text-body-sm text-meta">{{ $partner?->nama ?? 'Mitra' }}</p>
                    @if ($review?->dibuat_pada)
                        <p class="mt-1 text-body-sm text-meta">Dikirim {{ $review->dibuat_pada->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>
                    @endif
                </div>

                @if ($editable)
                    <form method="POST" action="{{ $review ? route('reviews.update', $review) : route('reviews.store', $order) }}"
                          class="space-y-4" x-data="{ ratings: @js($initialRatings) }">
                        @csrf
                        @if ($review)
                            @method('PUT')
                        @endif

                        @foreach ($aspects as $field => $label)
                            <fieldset class="min-w-0 space-y-1" @error($field) aria-describedby="{{ $field }}-error" @enderror>
                                <legend class="text-label-md font-semibold text-ink">{{ $label }}</legend>
                                <div class="flex flex-wrap gap-1">
                                    @foreach (range(1, 5) as $rating)
                                        <label class="cursor-pointer">
                                            <input class="peer sr-only" type="radio" name="{{ $field }}" value="{{ $rating }}"
                                                   x-model.number="ratings.{{ $field }}" @checked($initialRatings[$field] === $rating) required>
                                            <span class="grid size-11 place-items-center rounded-sm border border-line bg-field text-xl peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-focus-ring"
                                                  :class="ratings.{{ $field }} >= {{ $rating }} ? 'text-accent-text' : 'text-meta'"
                                                  x-text="ratings.{{ $field }} >= {{ $rating }} ? '★' : '☆'" aria-hidden="true">{{ $initialRatings[$field] >= $rating ? '★' : '☆' }}</span>
                                            <span class="sr-only">{{ $rating }} dari 5</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error($field)
                                    <p id="{{ $field }}-error" class="text-body-sm text-danger">{{ $message }}</p>
                                @enderror
                            </fieldset>
                        @endforeach

                        <p class="text-body-sm text-meta" aria-live="polite">
                            Rating keseluruhan
                            <span class="font-semibold text-ink" x-text="Object.values(ratings).every(rating => rating > 0) ? `${Math.round(Object.values(ratings).reduce((total, rating) => total + rating, 0) / 3)}/5` : '—'">{{ $review ? $review->rating.'/5' : '—' }}</span>
                        </p>

                        <x-ui.field label="Komentar" for="komentar" name="komentar" helper="Opsional, maksimal 512 karakter.">
                            <x-ui.textarea id="komentar" name="komentar" maxlength="512" :aria-describedby="$errors->has('komentar') ? 'komentar-error' : 'komentar-helper'">{{ is_string($comment) ? $comment : '' }}</x-ui.textarea>
                        </x-ui.field>

                        <div class="flex flex-wrap justify-end gap-2">
                            <x-ui.button :href="route('reviews.index')" variant="secondary">Batal</x-ui.button>
                            <x-ui.button type="submit">{{ $review ? 'Simpan Perubahan' : 'Kirim Ulasan' }}</x-ui.button>
                        </div>
                    </form>
                @else
                    <dl class="space-y-2">
                        @foreach ($aspects as $field => $label)
                            <div class="flex items-center justify-between gap-2 text-body-sm">
                                <dt>{{ $label }}</dt>
                                <dd>{{ $review->{$field} === null ? '—' : $review->{$field}.'/5' }}</dd>
                            </div>
                        @endforeach
                        <div class="flex items-center justify-between gap-2 border-t border-line pt-2 font-semibold">
                            <dt>Rating keseluruhan</dt>
                            <dd>{{ $review->rating }}/5</dd>
                        </div>
                        <div class="pt-2">
                            <dt class="font-semibold">Komentar</dt>
                            <dd class="whitespace-pre-wrap break-words text-body-sm text-meta">{{ $review->komentar ?? '—' }}</dd>
                        </div>
                    </dl>
                    <p class="text-body-sm text-meta">Terkunci</p>
                @endif
            </x-ui.card>

            <div class="min-w-0 space-y-4">
                <x-ui.card title="Skor Mitra">
                    <x-review.score :score="$partnerScore" :detailed="true" />
                </x-ui.card>
                @include('reviews._history')
            </div>
        </div>
    </x-app.kaca>
@endsection
