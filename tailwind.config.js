import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            /*
             * Tema "bioskop terang" TikiTix. Ganti nilai di sini untuk mengubah warna seluruh situs.
             * navy = header, footer, judul, tombol jam tayang
             * gold = aksen merek: tombol utama, kursi dipilih (text-gold-600/700 untuk teks di latar terang)
             * ink  = warna gelap lama, masih dipakai untuk kartu Watched dan teks di atas tombol emas
             * curtain = aksen kedua (merah): badge tayang, stempel Watched
             */
            colors: {
                navy: {
                    950: '#06122E',
                    900: '#0B1F4B',
                    800: '#132C66',
                    700: '#1D3C85',
                    600: '#2B52A8',
                    100: '#E6ECF7',
                    50: '#F3F6FB',
                },
                ink: {
                    950: '#07070C',
                    900: '#0B0B12',
                    850: '#101018',
                    800: '#15151F',
                    700: '#1F1F2C',
                    600: '#2A2A3A',
                    500: '#3A3A4E',
                },
                gold: {
                    200: '#FFE39A',
                    300: '#FFD15C',
                    400: '#F5B301',
                    500: '#D99A00',
                    600: '#B07A00',
                    700: '#8A5F00',
                },
                curtain: {
                    400: '#FB4D6E',
                    500: '#E11D48',
                    600: '#BE123C',
                },
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                display: ['"Bebas Neue"', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            // Garis bawaan (class `border`/`divide-y` tanpa warna) dibuat abu-abu muda.
            borderColor: {
                DEFAULT: '#E2E8F0',
            },
            boxShadow: {
                glow: '0 6px 18px -6px rgba(176, 122, 0, 0.45)',
                screen: '0 18px 50px -6px rgba(255, 225, 160, 0.35)',
            },
        },
    },

    plugins: [forms],
};
