<?php

namespace Database\Seeders;

use App\Enums\FilmStatus;
use App\Models\Film;
use App\Services\FilmService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class FilmSeeder extends Seeder
{
    public const DATA_DIR = __DIR__.'/data';

    public const POSTER_DIR = __DIR__.'/posters';

    public const RATINGS = ['SU', '13+', '17+', '21+'];

    public const STATUSES = [
        'sedang tayang' => FilmStatus::NowPlaying,
        'segera tayang' => FilmStatus::Upcoming,
    ];

    /**
     * Film asli dari data/films.csv. Poster disalin dari folder posters/ ke
     * disk publik, dengan ekstensi sesuai isi file (bukan nama file).
     */
    public function run(): void
    {
        foreach (self::readCsv(self::DATA_DIR.'/films.csv') as $line => $row) {
            Film::create([
                'title' => $this->required($row, 'judul', $line),
                'synopsis' => $this->required($row, 'sinopsis', $line),
                'genre' => $this->required($row, 'genre', $line),
                'duration_min' => $this->duration($row, $line),
                'rating' => $this->rating($row, $line),
                'release_date' => $this->releaseDate($row, $line),
                'status' => $this->status($row, $line),
                'poster' => $this->storePoster($row['poster'] ?? '', $line),
            ]);
        }
    }

    /**
     * Baca CSV berheader menjadi array asosiatif per baris (kunci = header huruf kecil).
     * Pemisah koma atau titik koma (Excel Indonesia) dideteksi dari baris header.
     *
     * @return array<int, array<string, string>> kunci = nomor baris di file
     */
    public static function readCsv(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("File data seeder tidak ditemukan: {$path}");
        }

        $handle = fopen($path, 'r');
        $first = (string) fgets($handle);
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first); // buang BOM UTF-8
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $header = array_map(fn ($h) => Str::lower(trim($h)), str_getcsv(trim($first), $delimiter, '"', ''));

        $rows = [];
        $line = 1;
        while (($values = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $line++;
            if ($values === [null] || trim(implode('', $values)) === '') {
                continue;
            }
            $values = array_pad(array_map('trim', $values), count($header), '');
            $rows[$line] = array_combine($header, array_slice($values, 0, count($header)));
        }
        fclose($handle);

        return $rows;
    }

    private function required(array $row, string $key, int $line): string
    {
        $value = trim($row[$key] ?? '');

        if ($value === '') {
            throw new RuntimeException("films.csv baris {$line}: kolom '{$key}' kosong.");
        }

        return $value;
    }

    private function duration(array $row, int $line): int
    {
        $value = $this->required($row, 'durasi', $line);

        if (! ctype_digit($value) || (int) $value < 1 || (int) $value > 600) {
            throw new RuntimeException("films.csv baris {$line}: durasi '{$value}' harus angka menit.");
        }

        return (int) $value;
    }

    private function rating(array $row, int $line): string
    {
        $value = Str::upper($this->required($row, 'rating_usia', $line));

        if (! in_array($value, self::RATINGS, true)) {
            throw new RuntimeException("films.csv baris {$line}: rating usia '{$value}' harus salah satu dari ".implode(', ', self::RATINGS).'.');
        }

        return $value;
    }

    private function releaseDate(array $row, int $line): string
    {
        $value = $this->required($row, 'tanggal_rilis', $line);

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) || ! strtotime($value)) {
            throw new RuntimeException("films.csv baris {$line}: tanggal rilis '{$value}' harus berformat TTTT-BB-HH.");
        }

        return $value;
    }

    private function status(array $row, int $line): FilmStatus
    {
        $value = Str::lower($this->required($row, 'status', $line));

        return self::STATUSES[$value]
            ?? throw new RuntimeException("films.csv baris {$line}: status '{$value}' harus 'Sedang Tayang' atau 'Segera Tayang'.");
    }

    /** Salin poster ke storage publik; kembalikan path relatif (atau null bila kolom kosong). */
    private function storePoster(string $file, int $line): ?string
    {
        if ($file === '') {
            return null;
        }

        $source = self::POSTER_DIR.'/'.basename($file);
        $info = is_file($source) ? @getimagesize($source) : false;

        if (! $info) {
            throw new RuntimeException("films.csv baris {$line}: poster '{$file}' tidak ada atau bukan gambar.");
        }

        $extension = match ($info['mime']) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new RuntimeException("films.csv baris {$line}: format poster {$info['mime']} tidak didukung."),
        };

        $path = FilmService::POSTER_DIR.'/'.pathinfo($file, PATHINFO_FILENAME).'.'.$extension;
        Storage::disk(FilmService::POSTER_DISK)->put($path, file_get_contents($source));

        return $path;
    }
}
