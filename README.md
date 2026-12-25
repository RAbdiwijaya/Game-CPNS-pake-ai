# Latih SKD

Aplikasi simulasi belajar SKD CPNS berbasis Laravel, Blade, Tailwind CSS, Alpine.js, dan Vite. Aplikasi dapat dimainkan sebagai guest. Skor dihitung server; riwayat, XP, dan progres disimpan pada browser pengguna.

Soal adalah latihan orisinal, bukan soal resmi atau bocoran CAT BKN. Bobot TKP merupakan simulasi latihan. Cakupan materi mengacu pada KepmenPANRB Nomor 674 Tahun 2026, ditetapkan 20 November 2026. Sumber: [JDIH Kementerian PANRB](https://data-jdih.menpan.go.id/dokumen/2026kepmenpanrb674.pdf). Pemeriksaan sumber dilakukan 25 Desember 2026. Angka ambang batas mengikuti konfigurasi latihan dan perlu dicocokkan kembali dengan lampiran regulasi sebelum dipakai sebagai materi acuan.

## Teknologi

- PHP 8.3 dan Laravel 13
- MySQL 8 untuk Laragon dan Railway
- Blade, Tailwind CSS 4, Alpine.js, Vite, JavaScript
- localStorage browser untuk riwayat dan progres

## Folder penting

- `app/Http/Controllers/GameController.php`: endpoint sesi, jawaban, dan hasil
- `app/Services/ScoringService.php`: penilaian server
- `app/Services/QuestionBankValidator.php`: validasi bank soal
- `database/seeders/QuestionBankSeeder.php`: data soal latihan dan seeder idempotent
- `database/migrations/`: tabel soal dan sesi
- `resources/views/app.blade.php`: antarmuka aplikasi
- `resources/js/app.js`: timer, pencatatan waktu, dan riwayat lokal
- `config/skd.php`: kisi-kisi, waktu, skor, dan ambang latihan
- `railway.json`, `start.sh`: build, startup, migration, dan health check Railway

## Menjalankan di Laragon

1. Aktifkan MySQL 8 di Laragon dan buat database `latih_skd`.
2. Salin `.env.example` menjadi `.env`, lalu isi `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
3. Pastikan PHP 8.3 dipilih pada Laragon. Jalankan perintah berikut dari folder proyek:

```bash
composer install
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`. Jika memakai terminal Windows yang belum memuat PATH Laragon, gunakan `C:\laragon\bin\php\php-8.3.16-Win32-vs16-x64\php.exe` dan `C:\laragon\bin\composer\composer.phar`.

## Database dan bank soal

Perintah `php artisan migrate --seed` membuat tabel dan mengisi bank soal. Seeder memakai `updateOrCreate` berdasarkan `question_key`; deployment ulang memperbarui kunci yang sama tanpa menghapus seluruh tabel atau menggandakan record.

Validasi struktur, kategori, kunci, bobot, status, duplikasi stem, dan jumlah minimum:

```bash
php artisan bank:validate
```

Saat dependency Laravel belum terpasang, pemeriksaan statis bank tetap dapat dijalankan dengan `php tools/validate-bank-standalone.php`. Pemeriksaan ini juga memastikan isi seeder konsisten saat dijalankan ulang dan mengecek kunci hitungan TIU yang dapat diverifikasi secara deterministik.

Sumber data saat ini adalah seeder PHP agar dapat direview dan diperbarui melalui version control. Perintah validator memastikan struktur dan konsistensi dasar, bukan pengganti audit ahli atas akurasi materi dan ambiguitas setiap soal.

## Test dan build

Database test menggunakan SQLite in-memory dari `phpunit.xml`, terpisah dari database Laragon/Railway.

```bash
composer validate
php artisan test
npm run build
```

## Railway

Railway memakai Railpack. `railway.json` menjalankan Composer, build Vite, `start.sh`, dan pemeriksaan HTTP pada `/up`. Startup membuat direktori writable, memetakan `MYSQLHOST`, `MYSQLPORT`, `MYSQLUSER`, `MYSQLPASSWORD`, `MYSQLDATABASE`, menjalankan migration dengan `--force`, menjalankan seeder idempotent, menyimpan config cache, lalu membuka server pada `0.0.0.0:$PORT`.

Tambahkan MySQL service Railway dan isi Variables pada service aplikasi:

| Variable | Nilai |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Hasil `php artisan key:generate --show`, dibuat sekali dan disimpan di Railway |
| `APP_URL` | URL publik Railway |
| `DB_CONNECTION` | `mysql` |
| `MYSQLHOST` | Host MySQL Railway |
| `MYSQLPORT` | Port MySQL Railway |
| `MYSQLUSER` | User MySQL Railway |
| `MYSQLPASSWORD` | Password MySQL Railway |
| `MYSQLDATABASE` | Nama database Railway |

`start.sh` menerima `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_DATABASE` jika variabel Laravel itu sudah ditentukan; jika tidak, ia memakai variabel MySQL Railway. Jangan memasukkan password ke repository. Untuk deployment pertama, periksa log startup, status health check `/up`, dan ketersediaan tabel `questions`. File `.env` tidak boleh di-commit.

Masalah umum:

- **`APP_KEY` kosong**: set satu key tetap di Railway Variables; jangan membuat key baru setiap startup.
- **Database menolak koneksi**: pastikan service MySQL aktif dan kelima variabel `MYSQL*` merujuk service yang benar.
- **Halaman tanpa gaya**: periksa log `npm run build` dan keberadaan `public/build/manifest.json` pada hasil build.
- **Migrasi gagal**: baca log startup dan pastikan user database punya izin membuat/mengubah tabel.
- **Health check gagal**: cek log proses startup dan pastikan aplikasi mendengarkan port dari `$PORT`.

Detail builder, custom build/start command, dan health check mengikuti dokumentasi [Railpack Railway](https://docs.railway.com/builds/railpack), [Railway Config as Code](https://docs.railway.com/config-as-code/reference), serta [Railway Healthchecks](https://docs.railway.com/deployments/healthchecks). Deployment belum dilakukan dari workspace ini.
