import Alpine from 'alpinejs';
import html2canvas from 'html2canvas';
import seat3d from './seat3d';

window.Alpine = Alpine;

/**
 * Kartu Watched: merender elemen x-ref="card" menjadi PNG lalu
 * - save():  mengunduhnya;
 * - share(): membagikannya lewat Web Share API (menu bagikan perangkat),
 *            dengan cadangan unduh bila browser tidak mendukung berbagi file.
 * Teks bagikan dibaca dari atribut data-share-text pada elemen x-data.
 * Elemen bertanda data-html2canvas-ignore (mis. tombol) tidak ikut tergambar.
 */
Alpine.data('watchedCard', (filename) => ({
    busy: false,
    error: null,
    info: null,

    async render() {
        const canvas = await html2canvas(this.$refs.card, {
            scale: 2,
            useCORS: true,
            backgroundColor: null,
        });

        return canvas;
    },

    download(canvas) {
        const link = document.createElement('a');
        link.download = filename;
        link.href = canvas.toDataURL('image/png');
        link.click();
    },

    async save() {
        this.busy = true;
        this.error = null;
        this.info = null;

        try {
            this.download(await this.render());
        } catch (e) {
            console.error(e);
            this.error = 'Gagal menyimpan gambar. Coba lagi.';
        } finally {
            this.busy = false;
        }
    },

    async share() {
        this.busy = true;
        this.error = null;
        this.info = null;

        try {
            const canvas = await this.render();
            const blob = await new Promise((resolve, reject) =>
                canvas.toBlob((b) => (b ? resolve(b) : reject(new Error('toBlob gagal'))), 'image/png'),
            );
            const file = new File([blob], filename, { type: 'image/png' });
            const data = { files: [file], text: this.$root.dataset.shareText ?? '' };

            if (navigator.canShare && navigator.canShare(data)) {
                try {
                    await navigator.share(data);
                } catch (e) {
                    // Pengguna menutup menu bagikan: bukan kesalahan.
                    if (e?.name !== 'AbortError') throw e;
                }
                return;
            }

            this.download(canvas);
            this.info = 'Browser Anda tidak mendukung fitur bagikan. Gambar sudah diunduh, silakan bagikan secara manual.';
        } catch (e) {
            console.error(e);
            this.error = 'Gagal membagikan. Coba lagi.';
        } finally {
            this.busy = false;
        }
    },
}));

/**
 * Asisten film "Tanya TikiTix": mengirim pertanyaan ke endpoint /asisten,
 * menyimpan tampilan pesan dengan x-text (anti-XSS), dan mereset sesi chat.
 */
Alpine.data('chatbot', (sendUrl, resetUrl) => ({
    open: false,
    messages: [],
    input: '',
    loading: false,
    error: '',

    csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    },

    scrollToBottom() {
        this.$nextTick(() => {
            if (this.$refs.list) {
                this.$refs.list.scrollTop = this.$refs.list.scrollHeight;
            }
        });
    },

    async send() {
        const message = this.input.trim();
        if (!message || this.loading) return;

        this.error = '';
        this.input = '';
        this.messages.push({ role: 'user', text: message });
        this.loading = true;
        this.scrollToBottom();

        try {
            const response = await fetch(sendUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
                body: JSON.stringify({ message }),
            });

            if (response.status === 429) {
                this.error = 'Terlalu banyak pertanyaan. Tunggu sebentar.';
                return;
            }

            const data = await response.json().catch(() => ({}));

            if (response.status === 422) {
                this.error = data?.errors?.message?.[0] ?? data?.message ?? 'Pertanyaan tidak dapat diproses.';
                return;
            }

            if (!response.ok || !data?.reply) {
                this.error = data?.message ?? 'Asisten sedang sibuk. Coba lagi sebentar lagi.';
                return;
            }

            this.messages.push({ role: 'model', text: data.reply });
            this.scrollToBottom();
        } catch {
            this.error = 'Asisten sedang sibuk. Coba lagi sebentar lagi.';
        } finally {
            this.loading = false;
        }
    },

    async reset() {
        if (this.loading) return;

        this.error = '';
        try {
            await fetch(resetUrl, {
                method: 'DELETE',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
            });
            this.messages = [];
        } catch {
            this.error = 'Gagal memulai percakapan baru. Coba lagi.';
        }
    },
}));

/** Pratinjau sudut pandang 3D dari kursi (halaman pilih kursi). */
Alpine.data('seat3d', seat3d);

Alpine.start();
