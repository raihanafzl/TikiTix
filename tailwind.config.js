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
             * Tema "bioskop gelap" TikiTix. Ganti nilai di sini untuk mengubah warna seluruh situs.
             * ink  = latar & permukaan (gelap -> sedikit terang)
             * gold = aksen utama (lampu bioskop): tombol utama, kursi dipilih, harga
             * curtain = aksen kedua (tirai merah): badge tayang, stempel Watched
             */
            colors: {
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
            // Garis bawaan (class `border`/`divide-y` tanpa warna) dibuat tipis & gelap.
            borderColor: {
                DEFAULT: 'rgb(255 255 255 / 0.1)',
            },
            boxShadow: {
                glow: '0 0 40px -8px rgba(245, 179, 1, 0.45)',
                screen: '0 18px 50px -6px rgba(255, 225, 160, 0.35)',
            },
        },
    },

    plugins: [forms],
};
