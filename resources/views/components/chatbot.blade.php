<div
    x-data="chatbot(@js(route('chatbot.send')), @js(route('chatbot.reset')))"
    class="fixed bottom-5 right-5 z-50"
>
    {{-- Panel percakapan --}}
    <section
        x-cloak
        x-show="open"
        x-transition.opacity.duration.150ms
        @keydown.escape.window="open = false"
        aria-label="Asisten Tanya TikiTix"
        class="panel mb-3 flex max-h-[75vh] w-[calc(100vw-2.5rem)] flex-col overflow-hidden sm:w-96"
    >
        <header class="flex items-center justify-between gap-2 border-b border-slate-200 bg-white/90 px-4 py-3">
            <div class="flex items-center gap-2">
                <span class="inline-block h-2.5 w-2.5 rounded-full bg-gold-400"></span>
                <h2 class="display-title text-2xl leading-none">Tanya TikiTix</h2>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="reset()"
                    :disabled="loading"
                    class="text-xs font-medium text-slate-500 transition hover:text-gold-700 disabled:opacity-40"
                >
                    Percakapan baru
                </button>
                <button
                    type="button"
                    @click="open = false"
                    aria-label="Tutup panel asisten"
                    class="rounded-lg p-1 text-slate-500 transition hover:bg-slate-100 hover:text-navy-900"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>
        </header>

        <div x-ref="list" class="flex-1 space-y-3 overflow-y-auto p-4 text-sm">
            {{-- Pesan pembuka --}}
            <div class="max-w-[85%] rounded-2xl rounded-tl-sm border border-slate-200 bg-white/90 px-3.5 py-2.5 text-slate-700">
                Halo! Mau nonton apa hari ini? Tanyakan jadwal, harga, atau film yang sedang tayang.
            </div>

            <template x-for="(msg, index) in messages" :key="index">
                <div :class="msg.role === 'user' ? 'flex justify-end' : 'flex justify-start'">
                    <div
                        :class="msg.role === 'user'
                            ? 'max-w-[85%] whitespace-pre-line rounded-2xl rounded-tr-sm bg-gold-400 px-3.5 py-2.5 font-medium text-ink-950'
                            : 'max-w-[85%] whitespace-pre-line rounded-2xl rounded-tl-sm border border-slate-200 bg-white/90 px-3.5 py-2.5 text-slate-700'"
                        x-text="msg.text"
                    ></div>
                </div>
            </template>

            <div x-show="loading" class="flex justify-start">
                <div class="rounded-2xl rounded-tl-sm border border-slate-200 bg-white/90 px-3.5 py-2 text-xs italic text-slate-500">
                    Mengetik…
                </div>
            </div>
        </div>

        <div x-show="error" class="border-t border-curtain-500/30 bg-curtain-600/20 px-4 py-2 text-xs text-red-700" x-text="error"></div>

        <form @submit.prevent="send()" class="flex items-center gap-2 border-t border-slate-200 bg-white/80 p-3">
            <input
                type="text"
                x-model="input"
                maxlength="500"
                :disabled="loading"
                placeholder="Tulis pertanyaanmu…"
                aria-label="Pertanyaan untuk asisten TikiTix"
                class="block w-full text-sm"
            />
            <button
                type="submit"
                :disabled="loading || !input.trim()"
                class="btn-gold shrink-0 px-4 py-2 text-xs"
            >
                Kirim
            </button>
        </form>
    </section>

    {{-- Tombol pemicu bulat emas --}}
    <div class="flex justify-end">
        <button
            type="button"
            @click="open = !open"
            :aria-expanded="open.toString()"
            class="btn-gold shadow-lg"
        >
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 2c-4.418 0-8 2.91-8 6.5 0 1.855.96 3.53 2.5 4.715V17l3.356-1.864c.69.11 1.407.164 2.144.164 4.418 0 8-2.91 8-6.5S14.418 2 10 2Z" clip-rule="evenodd" />
            </svg>
            <span>Tanya TikiTix</span>
        </button>
    </div>
</div>
