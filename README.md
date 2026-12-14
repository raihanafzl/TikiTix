# TikiTix – Tiket Bioskop Online

**TikiTix** adalah website pemesanan tiket bioskop online. Pengguna bisa melihat film yang sedang dan akan tayang, memilih jadwal dan kursi lewat denah interaktif, membayar dengan Midtrans, lalu menerima e-ticket ber-QR Code. Admin mengelola bioskop, studio, film, dan jadwal, memantau transaksi, serta memvalidasi tiket di pintu masuk.

🌐 **Website:** https://tikitix.my.id

![Beranda TikiTix](docs/screenshots/01-beranda.png)

---

## Fitur Utama

### Untuk pembeli
- **Login dan register**: daftar dengan email (verifikasi lewat Gmail), lupa password, atau **masuk dengan Google**.
- **Katalog film**: tab Sedang Tayang / Segera Tayang, pencarian judul, filter kota, bioskop, dan tanggal.
- **Rekomendasi**: deret *Paling Laris* dan *Rating Tertinggi* di beranda.
- **Pilih kursi realtime**: denah kursi diperbarui otomatis setiap 5 detik. Ada juga **pratinjau 3D**, yaitu pandangan ke layar dari kursi yang dipilih.
- **Anti double booking**: kursi ditahan 10 menit. Satu kursi tidak bisa dibeli dua orang, karena dijaga oleh `UNIQUE(showtime_id, seat_id)` serta transaksi database dengan `lockForUpdate`.
- **Pembayaran Midtrans (sandbox)**: pilih E-Wallet (GoPay, ShopeePay, QRIS) atau Transfer Bank (Virtual Account).
- **E-ticket QR Code**: kode booking unik untuk ditunjukkan di pintu masuk.
- **Riwayat transaksi**: semua status pesanan dan kartu koleksi **Watched** yang bisa disimpan atau dibagikan.
- **Rating dan ulasan**: hanya untuk penonton yang sudah membeli tiket dan menonton filmnya.
- **Asisten "Tanya TikiTix"**: chatbot berbasis Gemini AI yang menjawab memakai data film dan jadwal asli dari database.

### Untuk admin
- **Dashboard** berisi ringkasan penjualan hari ini.
- **CRUD** bioskop, studio (kursi dibuat otomatis), film (upload poster), dan jadwal tayang (mencegah jadwal bentrok).
- **Rekap transaksi** dengan filter tanggal, bioskop, dan status.
- **Moderasi ulasan.**
- **Validasi tiket dan check-in**: satu tiket tidak bisa dipakai dua kali.

---

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3 |
| Database | MySQL |
| Frontend | Blade (HTML), Tailwind CSS, Alpine.js, Vite |
| Autentikasi | Laravel Breeze, Laravel Socialite (Google OAuth) |
| Pembayaran | Midtrans Snap (sandbox) |
| Lainnya | Simple QrCode, Gemini API, html2canvas |
| Pengujian | PHPUnit (Feature test) |

---

## Cara Menjalankan (Setup Lokal)

### Prasyarat
- PHP 8.3 atau lebih baru, beserta Composer
- Node.js dan npm
- MySQL

### Langkah

1. Clone repository lalu masuk ke folder proyek:
   ```bash
   git clone https://github.com/raihanafzl/TikiTix.git
   cd TikiTix
   ```
2. Install dependency:
   ```bash
   composer install
   npm install
   ```
3. Siapkan file `.env`:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. Buat database MySQL kosong, misalnya `tikitix`, lalu isi bagian database di `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=tikitix
   DB_USERNAME=root
   DB_PASSWORD=
   ```
5. Isi kunci layanan di `.env`. Semuanya opsional untuk mencoba alur dasar:
   - `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`: dari dashboard Midtrans **Sandbox**
   - `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`: untuk login Google
   - `GEMINI_API_KEY`: untuk asisten Tanya TikiTix
   - `MAIL_*`: untuk email verifikasi dan reset password lewat Gmail. Kalau dibiarkan, email hanya ditulis ke log.
6. Buat tabel, isi data contoh, dan sambungkan folder poster:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
7. Jalankan aplikasi di dua terminal:
   ```bash
   php artisan serve
   ```
   ```bash
   npm run dev
   ```
8. Buka http://localhost:8000

Agar pesanan yang tidak dibayar otomatis kedaluwarsa setelah 10 menit, jalankan juga scheduler di terminal lain:
```bash
php artisan schedule:work
```

### Akun contoh (hasil seeder)
| Role | Email |
|---|---|
| Admin | `admin@admin.com` |
| Pembeli | `budi@example.com` |

Password kedua akun diambil dari nilai `SEED_PASSWORD` di `.env`.

### Menjalankan test
```bash
php artisan test
```

Panduan deploy ke hosting (cPanel) ada di [DEPLOY.md](DEPLOY.md).

---

## Screenshot

| Detail film dan jadwal | Pilih kursi |
|---|---|
| ![Detail film](docs/screenshots/02-detail-film.png) | ![Pilih kursi](docs/screenshots/03-pilih-kursi.png) |

| Checkout dan metode pembayaran | Riwayat dan kartu Watched |
|---|---|
| ![Checkout](docs/screenshots/04-checkout.png) | ![Riwayat](docs/screenshots/05-riwayat.png) |

| E-ticket QR Code | Dashboard admin |
|---|---|
| ![E-ticket](docs/screenshots/06-e-ticket.png) | ![Dashboard admin](docs/screenshots/07-dashboard-admin.png) |

| Kelola film (admin) | Rekap transaksi (admin) |
|---|---|
| ![Kelola film](docs/screenshots/08-admin-film.png) | ![Rekap transaksi](docs/screenshots/09-rekap-transaksi.png) |

**Tampilan di HP (responsive)**

<img src="docs/screenshots/10-tampilan-hp.png" alt="Tampilan di HP" width="300">

---

## Tim

| Nama | Peran |
|---|---|
| Faiz | Frontend |
| Ilham | Frontend |
| Firly | Backend 1 |
| M. Rafif Raihan Afzaal | Backend 2 |
