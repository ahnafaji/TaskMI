# TaskMI

TaskMI adalah proyek aplikasi pengelolaan tugas perkuliahan yang membantu pengguna mencatat tugas, mengelompokkan tugas berdasarkan mata kuliah, memantau status pengerjaan, dan memperhatikan tenggat waktu. Proyek ini juga memiliki komponen backend untuk mendukung Web Push Notification sebagai pengingat deadline.

> **Catatan:** README ini disusun berdasarkan kode yang tersedia pada arsip proyek. Sebelum dipublikasikan, pastikan file routing, antarmuka, manifest, dan service worker yang digunakan aplikasi juga sudah masuk ke repository.

## Fitur

- **Pengelolaan tugas:** menambahkan, melihat, memperbarui, dan menghapus data tugas.
- **Kategori mata kuliah:** mengelompokkan tugas berdasarkan mata kuliah.
- **Status pengerjaan:** membedakan tugas menjadi Belum Mulai, Sedang Dikerjakan, dan Selesai.
- **Pemantauan deadline:** menghitung sisa hari menuju deadline dan menandai tugas yang mendekati tenggat waktu.
- **Web Push Notification:** menyediakan mekanisme penyimpanan subscription browser, pengiriman notifikasi uji coba, dan pengingat tugas yang memiliki deadline pada hari berikutnya.

## Kategori Mata Kuliah

| Kode | Mata Kuliah |
|---|---|
| `pwl` | Pemrograman Web Lanjut |
| `ppm` | Pemrograman Mobile |
| `api` | Pemrograman API |
| `ppl` | Pengujian Perangkat Lunak |
| `stat` | Statistika |
| `uix` | Desain UI/UX |

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP 8.2, Laravel 12 |
| Database | SQLite (konfigurasi bawaan) |
| Frontend tooling | Vite 7, JavaScript, Tailwind CSS 4 |
| Web Push | Minishlink Web Push |
| Dependency management | Composer, npm |

## Persyaratan

Pastikan perangkat sudah memiliki:

- PHP 8.2 atau versi yang kompatibel dengan proyek.
- Composer.
- Node.js dan npm.
- Ekstensi PHP untuk SQLite/PDO SQLite.

## Instalasi dan Menjalankan Proyek

1. **Clone repository**

   ```bash
   git clone <URL-REPOSITORY>
   cd pwa_taskMI
   ```

   Ganti `<URL-REPOSITORY>` dengan URL repository GitHub milik proyek.

2. **Pasang dependensi PHP**

   ```bash
   composer install
   ```

3. **Siapkan file environment**

   Linux/macOS:

   ```bash
   cp .env.example .env
   ```

   Windows PowerShell:

   ```powershell
   Copy-Item .env.example .env
   ```

4. **Atur konfigurasi `.env`**

   Sesuaikan setidaknya konfigurasi berikut:

   ```env
   APP_NAME=TaskMI
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=sqlite

   VAPID_PUBLIC_KEY=
   VAPID_PRIVATE_KEY=
   ```

   `APP_KEY` akan dibuat pada langkah berikutnya. Isi VAPID key apabila ingin mengaktifkan pengiriman Web Push Notification.

5. **Buat application key**

   ```bash
   php artisan key:generate
   ```

6. **Siapkan database SQLite**

   Pastikan file `database/database.sqlite` tersedia. Apabila belum ada, buat file kosong terlebih dahulu.

   Linux/macOS:

   ```bash
   touch database/database.sqlite
   ```

   Windows PowerShell:

   ```powershell
   New-Item database/database.sqlite -ItemType File
   ```

   Jalankan migration:

   ```bash
   php artisan migrate
   ```

7. **Pasang dependensi frontend**

   ```bash
   npm install
   ```

8. **Jalankan aplikasi dalam mode pengembangan**

   ```bash
   composer run dev
   ```

   Perintah tersebut menjalankan Laravel development server, queue listener, dan Vite secara bersamaan sesuai script yang tersedia di `composer.json`.

   Alternatifnya, jalankan server Laravel dan Vite pada dua terminal terpisah:

   ```bash
   php artisan serve
   ```

   ```bash
   npm run dev
   ```

   Setelah server berjalan, buka `http://127.0.0.1:8000` melalui browser.

## Data Contoh (Opsional)

Untuk memasukkan data tugas contoh yang tersedia pada `TaskSeeder`, jalankan:

```bash
php artisan db:seed --class=TaskSeeder
```

Seeder tersebut menambahkan beberapa contoh tugas dengan kategori mata kuliah, status pengerjaan, dan deadline.

## Konfigurasi Web Push Notification

Komponen Web Push menggunakan pasangan VAPID key. Buat pasangan key melalui library yang sudah terpasang:

```bash
php -r "require 'vendor/autoload.php'; print_r(\Minishlink\WebPush\VAPID::createVapidKeys());"
```

Masukkan nilai public key dan private key yang dihasilkan ke file `.env`:

```env
VAPID_PUBLIC_KEY=isi_public_key
VAPID_PRIVATE_KEY=isi_private_key
```

Kemudian bersihkan cache konfigurasi:

```bash
php artisan config:clear
```

**Penting:** Jangan pernah mengunggah file `.env` atau membagikan `VAPID_PRIVATE_KEY` ke repository publik. Untuk penggunaan Web Push pada lingkungan produksi, aplikasi perlu disajikan melalui HTTPS. Browser umumnya memberikan pengecualian secure context untuk `localhost` saat pengembangan lokal.

## Build Frontend

Untuk membuat aset frontend versi production, jalankan:

```bash
npm run build
```

Hasil build Vite ditempatkan pada direktori `public/build` dan direktori tersebut tidak perlu di-commit apabila proses build dilakukan kembali pada deployment.

## Pengujian

Pengujian backend Laravel dapat dijalankan dengan:

```bash
php artisan test
```

Pastikan file pengujian sudah tersedia di dalam direktori `tests` sebelum menjalankan pengujian. Script `test:e2e` pada `package.json` juga memerlukan file `tests/e2e/pwa_offline_test.js`.

## Struktur Proyek

```text
pwa_taskMI/
├── app/
│   ├── Http/
│   │   └── Controllers/
│   ├── Models/
│   └── Providers/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── artisan
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
├── phpunit.xml
├── vite.config.js
└── README.md
```

Struktur di atas menampilkan direktori dan file utama yang tersedia pada arsip proyek. Tambahkan direktori `routes`, `resources`, `public`, dan `tests` pada dokumentasi struktur apabila direktori tersebut memang menjadi bagian dari repository final.

## Pengembangan Selanjutnya

- Melengkapi dokumentasi tampilan aplikasi dengan screenshot.
- Memastikan konfigurasi manifest dan service worker PWA tersedia pada repository.
- Memastikan migration tabel subscription sesuai dengan atribut yang digunakan oleh model dan controller.
- Melengkapi pengujian fitur pengelolaan tugas dan notifikasi.

## Kontributor

- Nama: **[Nama Kontributor]**
