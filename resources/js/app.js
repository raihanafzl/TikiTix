import Alpine from 'alpinejs';
import html2canvas from 'html2canvas';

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

Alpine.start();
