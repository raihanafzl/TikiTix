{{-- Bagian rating & ulasan di halaman detail film. --}}
@php
    $average = $reviewSummary['average'];
    $count = $reviewSummary['count'];
    $currentRating = (int) old('rating', $myReview?->rating ?? 0);
    $starLabels = [1 => 'Buruk', 2 => 'Kurang', 3 => 'Lumayan', 4 => 'Bagus', 5 => 'Luar biasa'];
@endphp

<section id="ulasan" class="panel scroll-mt-24 space-y-6 p-6" aria-labelledby="judul-ulasan" data-reviews>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <h2 id="judul-ulasan" class="display-title text-3xl">Rating &amp; Ulasan</h2>
        @if ($count > 0)
            <p class="text-sm text-slate-500">{{ $count }} ulasan dari penonton TikiTix</p>
        @endif
    </div>

    <x-flash />

    <div class="grid gap-6 lg:grid-cols-[16rem_1fr]">
        {{-- Ringkasan --}}
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-5" data-review-summary>
            @if ($count > 0)
                <div class="flex items-end gap-2">
                    <span class="font-display text-6xl leading-none text-navy-900">{{ number_format($average, 1, ',', '') }}</span>
                    <span class="pb-1 text-sm text-slate-500">/ 5</span>
                </div>
                <x-star-rating :value="$average" size="h-5 w-5" class="mt-2" />
                <ul class="mt-4 space-y-1.5" aria-label="Sebaran rating">
                    @foreach ($reviewSummary['distribution'] as $star => $total)
                        <li class="flex items-center gap-2 text-xs text-slate-500">
                            <span class="w-3 text-right">{{ $star }}</span>
                            <svg class="h-3 w-3 text-gold-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 1.5l2.6 5.3 5.9.9-4.25 4.1 1 5.85L10 14.9l-5.25 2.75 1-5.85L1.5 7.7l5.9-.9L10 1.5z"/></svg>
                            <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-200">
                                <span class="block h-full rounded-full bg-gold-400" style="width: {{ $count ? round($total / $count * 100) : 0 }}%"></span>
                            </span>
                            <span class="w-6 text-right tabular-nums">{{ $total }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="font-semibold text-navy-900">Belum ada ulasan</p>
                <p class="mt-1 text-sm text-slate-500">Jadilah penonton pertama yang memberi rating untuk film ini.</p>
            @endif
        </div>

        <div class="space-y-6">
            {{-- Formulir ulasan --}}
            @auth
                @if ($canReview)
                    <form method="POST" action="{{ route('reviews.store', $film) }}"
                          class="rounded-xl border border-gold-400/30 bg-gold-400/5 p-5"
                          x-data="{ rating: {{ $currentRating }}, hover: 0, labels: @js($starLabels) }" data-review-form>
                        @csrf
                        <fieldset>
                            <legend class="font-semibold text-navy-900">{{ $myReview ? 'Ubah ulasan Anda' : 'Beri rating film ini' }}</legend>
                            <div class="mt-2 flex items-center gap-3">
                                <div class="flex items-center gap-1" @mouseleave="hover = 0">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <label class="cursor-pointer rounded focus-within:ring-2 focus-within:ring-gold-400" @mouseenter="hover = {{ $i }}">
                                            <input type="radio" name="rating" value="{{ $i }}" class="sr-only" x-model.number="rating" @checked($currentRating === $i)>
                                            <span class="sr-only">{{ $i }} bintang – {{ $starLabels[$i] }}</span>
                                            <svg class="h-8 w-8 transition" viewBox="0 0 20 20" aria-hidden="true"
                                                 :class="(hover || rating) >= {{ $i }} ? 'text-gold-600 scale-110' : 'text-slate-400'"
                                                 fill="currentColor">
                                                <path d="M10 1.5l2.6 5.3 5.9.9-4.25 4.1 1 5.85L10 14.9l-5.25 2.75 1-5.85L1.5 7.7l5.9-.9L10 1.5z"/>
                                            </svg>
                                        </label>
                                    @endfor
                                </div>
                                <span class="text-sm font-semibold text-gold-700" x-text="labels[hover || rating] ?? ''" aria-live="polite"></span>
                            </div>
                            <x-input-error :messages="$errors->get('rating')" class="mt-2" />
                        </fieldset>

                        <div class="mt-4">
                            <x-input-label for="comment" value="Ulasan (opsional)" />
                            <textarea id="comment" name="comment" rows="3" maxlength="{{ \App\Models\Review::MAX_COMMENT }}"
                                      class="mt-1 block w-full text-sm" placeholder="Ceritakan pendapatmu tentang film ini…">{{ old('comment', $myReview?->comment) }}</textarea>
                            <x-input-error :messages="$errors->get('comment')" class="mt-2" />
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-3">
                            <x-primary-button>{{ $myReview ? 'Perbarui ulasan' : 'Kirim ulasan' }}</x-primary-button>
                        </div>
                    </form>

                    @if ($myReview)
                        <form method="POST" action="{{ route('reviews.destroy', $film) }}"
                              onsubmit="return confirm('Hapus ulasan Anda untuk film ini?')" class="-mt-3">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-slate-500 hover:text-rose-700">Hapus ulasan saya</button>
                        </form>
                    @endif
                @else
                    <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-500" data-review-locked>
                        Ulasan bisa ditulis setelah Anda menonton film ini di TikiTix.
                    </p>
                @endif
            @else
                <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-500">
                    <a href="{{ route('login') }}" class="font-semibold text-gold-700 hover:text-gold-700">Masuk</a>
                    untuk memberi ulasan setelah menonton film ini.
                </p>
            @endauth

            {{-- Daftar ulasan --}}
            @if ($reviews->isNotEmpty())
                <ul class="divide-y divide-slate-100" data-review-list>
                    @foreach ($reviews as $review)
                        <li class="py-4 first:pt-0" data-review="{{ $review->id }}">
                            <div class="flex items-start gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gold-400/15 text-sm font-bold text-gold-700" aria-hidden="true">
                                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($review->reviewerName(), 0, 1)) }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <span class="font-semibold text-navy-900">{{ $review->reviewerName() }}</span>
                                        @if (auth()->id() === $review->user_id)
                                            <span class="rounded-full bg-gold-400/15 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-gold-700">Ulasan Anda</span>
                                        @endif
                                        <x-star-rating :value="$review->rating" size="h-3.5 w-3.5" />
                                        <span class="text-xs text-slate-500">{{ $review->created_at->translatedFormat('j M Y') }}</span>
                                    </div>
                                    @if ($review->comment)
                                        <p class="mt-1.5 whitespace-pre-line break-words text-sm leading-relaxed text-slate-600">{{ $review->comment }}</p>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                {{ $reviews->links() }}
            @endif
        </div>
    </div>
</section>
