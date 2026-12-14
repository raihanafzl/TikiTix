# Panduan Deploy TikiTix (AnymHost / cPanel + domain .my.id)

Panduan ini untuk hosting cPanel biasa. Ganti `namadomain.my.id` dengan domain kalian
dan `~/tikitix` dengan folder aplikasi di server.

> Jangan pernah meng-commit `.env` atau menempelkan kunci Midtrans/Gemini/Google di chat atau dokumen.

## 0. Cek paket hosting

| Kebutuhan | Keterangan |
|---|---|
| PHP **8.3** atau lebih baru | Wajib (Laravel 13). Atur di cPanel > *Select PHP Version* / *MultiPHP Manager*. |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `curl`. |
| MySQL / MariaDB | 1 database. |
| SSH (Terminal cPanel) | Sangat disarankan. Tanpa SSH lihat bagian **Tanpa SSH**. |
| Cron Job | Untuk membersihkan booking kedaluwarsa tiap menit. |
| SSL | AutoSSL / Let's Encrypt gratis di cPanel. Website **harus** https. |

Domain `.my.id` perlu verifikasi identitas dan propagasi DNS, jadi siapkan beberapa jam sampai lebih dari sehari.

## 1. Siapkan di laptop

```bash
git pull origin main          # pastikan semua fitur sudah di-merge ke main
npm ci
npm run build                 # menghasilkan public/build
```

Folder `public/build` tidak ikut di Git, jadi nanti di-upload manual (lihat langkah 3).
**Jangan upload `public/hot`**: file itu muncul saat `npm run dev` berjalan dan membuat website tampil tanpa CSS.

## 2. Domain, SSL, database

1. Arahkan nameserver domain ke nameserver AnymHost, lalu tambahkan domain di cPanel.
2. cPanel > *SSL/TLS Status* > jalankan AutoSSL untuk domain.
3. cPanel > *MySQL Databases*: buat database dan user, lalu *Add User To Database* dengan **All Privileges**.

## 3. Upload kode

Taruh aplikasi **di luar** `public_html`, misalnya `~/tikitix`:

- cPanel > *Git Version Control* > *Create* > clone `https://github.com/raihanafzl/cinetix2` ke `/home/<akun>/tikitix`, **atau**
- upload zip repo lewat *File Manager* lalu ekstrak (tanpa `node_modules`, `vendor`, `.env`, `public/hot`).

Lalu upload isi `public/build` dari laptop ke `~/tikitix/public/build`.

**Document root:** cPanel > *Domains* > ubah *Document Root* domain menjadi `tikitix/public`.
Kalau tidak bisa diubah, lihat bagian **Document root tidak bisa diubah**.

## 4. Buat `.env` di server

```bash
cd ~/tikitix
cp .env.production.example .env
```

Edit `.env` lewat *File Manager* dan isi semua nilai bertanda `<...>`:

- `APP_URL=https://namadomain.my.id` (pakai https, tanpa garis miring di akhir)
- data database dari langkah 2 (`DB_PORT` biasanya 3306)
- SMTP Gmail: aktifkan verifikasi 2 langkah, lalu buat *App Password* di akun Google
- `SEED_PASSWORD`: password kuat untuk akun admin & akun demo
- kunci Midtrans sandbox, Google OAuth, Gemini (salin dari `.env` laptop)

## 5. Perintah di Terminal (SSH)

Jika `php -v` belum menunjukkan 8.3, pakai path lengkap, misalnya `/opt/cpanel/ea-php83/bin/php`
(atau `/opt/alt/php83/usr/bin/php` di CloudLinux).

```bash
cd ~/tikitix
composer install --no-dev --optimize-autoloader
php artisan key:generate --force
php artisan migrate --seed --force
php artisan storage:link
php artisan optimize
```

Kalau `composer` tidak tersedia: `php ~/composer.phar install --no-dev --optimize-autoloader`
setelah mengunduh composer.phar, atau lihat bagian **Tanpa SSH**.

## 6. Cron job

cPanel > *Cron Jobs* > *Once Per Minute* (`* * * * *`), command:

```
cd /home/<akun>/tikitix && /opt/cpanel/ea-php83/bin/php artisan schedule:run >> /dev/null 2>&1
```

## 7. Layanan luar

- **Midtrans Sandbox** > Settings > Payment > *Notification URL*:
  `https://namadomain.my.id/midtrans/notification`
  Ganti juga nama merchant di dashboard bila masih "CineTix".
- **Google Cloud Console** > Credentials > OAuth client > *Authorized redirect URIs*:
  `https://namadomain.my.id/auth/google/callback`
  (dan *Authorized JavaScript origins*: `https://namadomain.my.id`).

## 8. Uji setelah online

1. Beranda tampil dengan CSS, poster, dan slider.
2. Login admin, buka dashboard.
3. Daftar akun baru, email verifikasi masuk, klik tautannya.
4. Pilih kursi (coba juga "Lihat dari kursi (3D)"), bayar dengan metode uji Midtrans sandbox.
5. Status berubah menjadi Lunas, e-ticket dan QR tampil.
6. Buka URL ngawur, misalnya `/tidak-ada`: halaman 404 TikiTix (bukan detail error Laravel).

## Memperbarui website

```bash
cd ~/tikitix
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

Upload ulang `public/build` bila ada perubahan tampilan/JS.

### Jadwal film

Seeder membuat jadwal 7 hari mulai dari tanggal seeding. Untuk mengulang data demo
(**menghapus semua data**): `php artisan migrate:fresh --seed --force`.

## Tanpa SSH

1. Di laptop: `composer install --no-dev --optimize-autoloader` dan `npm run build`.
2. Zip seluruh proyek **termasuk `vendor` dan `public/build`** (tanpa `node_modules`, `.env`, `public/hot`), upload, ekstrak.
3. Import database: di laptop jalankan `php artisan migrate:fresh --seed` lalu ekspor lewat phpMyAdmin,
   kemudian impor di phpMyAdmin hosting. Password akun mengikuti `SEED_PASSWORD` di laptop saat seeding.
4. Buat `.env` seperti langkah 4 dan isi `APP_KEY` dengan hasil `php artisan key:generate --show` di laptop.
5. `storage:link` bisa diganti cron sekali jalan: `ln -s /home/<akun>/tikitix/storage/app/public /home/<akun>/tikitix/public/storage`.
6. Setelah selesai, kembalikan vendor dev di laptop dengan `composer install`.

## Document root tidak bisa diubah

1. Pindahkan **isi** `~/tikitix/public` ke `~/public_html`.
2. Edit `~/public_html/index.php`:

```php
require __DIR__.'/../tikitix/vendor/autoload.php';
$app = require_once __DIR__.'/../tikitix/bootstrap/app.php';
$app->usePublicPath(__DIR__);
```

   Ganti juga path `storage/framework/maintenance.php` menjadi `__DIR__.'/../tikitix/storage/framework/maintenance.php'`.
3. Buat symlink storage: `ln -s /home/<akun>/tikitix/storage/app/public /home/<akun>/public_html/storage`.

## Masalah umum

| Gejala | Penyebab / solusi |
|---|---|
| Halaman tanpa CSS | `public/build` belum di-upload atau `public/hot` ikut ter-upload. |
| Error 500 | Cek `storage/logs/laravel-*.log`. Pastikan folder `storage` dan `bootstrap/cache` bisa ditulis (755). |
| Poster tidak muncul | `php artisan storage:link` belum dijalankan. |
| Login Google gagal (redirect_uri_mismatch) | Redirect URI di Google Cloud Console belum sama persis dengan `APP_URL`. |
| Status pembayaran tetap pending | Notification URL Midtrans belum diisi. Sementara itu, pembeli bisa menekan tombol "Cek status pembayaran" di halaman pesanan. |
| Email verifikasi tidak masuk | Cek SMTP/App Password; lihat juga folder spam. |
| Setelah ubah `.env` tidak berpengaruh | Jalankan `php artisan optimize:clear` lalu `php artisan optimize`. |
