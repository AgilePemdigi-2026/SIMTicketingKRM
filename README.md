# SIMTicketingKRM (MangroTix)

Sistem Informasi Manajemen Tiket dan Reservasi Fasilitas **Kebun Raya Mangrove Surabaya**.

Proyek ini dikembangkan untuk memenuhi tugas mata kuliah **Pembangunan Perangkat Lunak (PPL) Praktikum** Kelas **I4**, Program Studi S1 Sistem Informasi, Universitas Airlangga.

- **Website Live:** https://mangrotix.caiis.ai.id/
- **Simulator Pembayaran QRIS (Midtrans Sandbox):** https://simulator.sandbox.midtrans.com/v2/qris/index

---

## Akun Pengujian (Live Demo)

Gunakan akun berikut untuk mencoba seluruh alur sesuai peran pengguna di https://mangrotix.caiis.ai.id/:

| Peran Pengguna | Halaman Login | Email | Kata Sandi |
| :--- | :--- | :--- | :--- |
| **Pembeli (Wisatawan)** | `/login` | `pembeli@gmail.com` | `vIsheb-pubgem-7desjy` |
| **Petugas Operasional** | `/petugas/login` | `petugas@gmail.com` | `rohgac-veWvok-woxwe1` |
| **Administrator** | `/admin/login` | `admin@gmail.com` | `xuvbIw-fuvvac-xyvci4` |

### Cara Menguji Pembayaran QRIS (Midtrans Sandbox)

1. Masuk menggunakan akun **Pembeli (Wisatawan)** di https://mangrotix.caiis.ai.id/login.
2. Buat pesanan baru pada menu **Tiket** (`/wisatawan/pembelian-tiket`) atau **Reservasi** (`/reservasi`).
3. Pada halaman pembayaran, pilih metode **QRIS** lalu tekan tombol pembuatan QRIS hingga kode QR tampil.
4. Salin URL gambar kode QRIS (klik kanan pada gambar QR lalu pilih *Copy Image Address*, atau gunakan tombol salin URL QRIS pada halaman reservasi).
5. Buka [Midtrans QRIS Sandbox Simulator](https://simulator.sandbox.midtrans.com/v2/qris/index), tempel URL gambar QRIS tersebut, klik **Scan QR**, lalu klik **Pay**.
6. Kembali ke halaman pembayaran aplikasi: status akan otomatis diperbarui menjadi **Lunas** (atau tekan tombol **Perbarui Status** / **Cek Status Pembayaran**).

---

## Fitur Utama Berdasarkan Peran

### 1. Wisatawan (Pembeli) & Pengunjung Publik
- **Informasi Kawasan:** Halaman Beranda, Destinasi, Detail Wahana, Berita & Artikel, Tentang Kami, dan Kontak pengelola.
- **Pembelian Tiket Online:** Pemilihan tanggal kunjungan, kuota tiket real-time, pengisian identitas pengunjung, pembayaran **QRIS Midtrans Sandbox** maupun **Cash Booking** (bayar tunai di loket dengan E-Tiket Sementara `CASH-xxxx`).
- **Penerbitan E-Tiket:** Kode QR unik untuk setiap pengunjung dalam satu pesanan serta unduhan dokumen **E-Tiket PDF**.
- **Reservasi Fasilitas / Venue:** Pemilihan fasilitas, pengecekan ketersediaan sesi per tanggal, checkout reservasi, pembayaran QRIS Midtrans Sandbox, **Invoice PDF**, dan pengajuan perubahan jadwal (*reschedule*).
- **Manajemen Akun & Riwayat:** Pengelolaan profil, ubah kata sandi, dan halaman **Pesanan Saya** yang memuat riwayat transaksi tiket serta reservasi fasilitas.

### 2. Petugas Operasional (`/petugas/dashboard`)
- **Dashboard Operasional Harian:** Ringkasan metrik kunjungan, tiket terjual, pembayaran lunas, dan aktivitas pengunjung hari berjalan.
- **Jual Tiket Langsung (`/petugas/loket`):** Transaksi pembelian tiket *walk-in* di loket dengan metode tunai (kalkulasi kembalian otomatis) atau QRIS serta cetak E-Tiket langsung.
- **Bayar Cash Booking (`/petugas/pembayaran`):** Pencarian kode `CASH-xxxx` atau nama pemesan untuk verifikasi dan konfirmasi pelunasan pesanan tunai di loket.
- **Scan & Validasi Tiket (`/petugas/validasi-tiket`):** Pemindaian kode QR E-Tiket menggunakan kamera maupun input kode manual untuk proses *check-in* pengunjung.
- **Riwayat Transaksi (`/petugas/riwayat-transaksi`):** Daftar transaksi lengkap beserta filter dan ekspor data transaksi.

### 3. Administrator (`/admin/dashboard`)
- **Monitoring Operasional Harian:** Pemantauan jumlah transaksi tiket, pembayaran lunas, total pendapatan tiket, pengunjung *check-in*, dan reservasi fasilitas harian.
- **Manajemen Master Data:** CRUD produk **Tiket** (`/admin/daftar-tiket`), **Wahana** (`/admin/wahana`), dan **Fasilitas** beserta jadwal sesi & tarif sewa (`/admin/fasilitas`).
- **Manajemen Reservasi:** Antarmuka pemantauan daftar reservasi dan pengajuan *reschedule* (`/admin/reservasi-preview`).
- **Manajemen Konten Portal:** Pengelolaan artikel berita (`/admin/konten-berita`), galeri foto (`/admin/konten-galeri`), informasi destinasi (`/admin/konten-destinasi`), dan kontak resmi (`/admin/konten-kontak`).

---

## Teknologi & Arsitektur

- **Backend:** Laravel 13; PHP 8.4.1–8.5 sesuai dependensi terkunci (PHP 8.5 pada container produksi)
- **Frontend:** Blade Templates, Tailwind CSS v4, Vite 8
- **Database:** PostgreSQL 17
- **Payment Gateway:** Midtrans Core API v2 (QRIS Sandbox, sinkronisasi status, dan verifikasi webhook)
- **QR Code & PDF:** `endroid/qr-code` (SVG & PNG) dan `barryvdh/laravel-dompdf`
- **Automated Testing:** PHPUnit (Feature & Unit Test) serta Behat (BDD skenario fitur)
- **Infrastruktur Deployment:** Docker Compose & Apache di VPS melalui **Coolify**

---

## Panduan Menjalankan di Lokal

Panduan ini menggunakan **Laravel yang dijalankan langsung di komputer pengguna** dan **PostgreSQL 17 yang dijalankan melalui Docker Compose**. Tidak diperlukan akses ke database produksi atau backup Supabase. Seluruh perintah dijalankan dari folder utama proyek.

### Prasyarat

- Git.
- PHP **8.4.1–8.5** (disarankan PHP 8.5, sesuai runtime Docker produksi). Meskipun `composer.json` mencantumkan `^8.3`, paket yang terkunci dalam `composer.lock` membutuhkan minimal PHP 8.4.1.
- Composer 2 (versi yang masih didukung).
- Node.js **24 LTS** dan npm (sesuai dengan lingkungan build proyek; dependensi Vite dan concurrently membutuhkan versi Node.js yang kompatibel).
- Docker Desktop atau Docker Engine dengan Docker Compose v2 yang mendukung opsi `--wait`.
- Ekstensi PHP untuk aplikasi: `pdo_pgsql`, `gd`, `mbstring`, `openssl`, `fileinfo`, `dom`, `libxml`, `simplexml`, `xml`, `xmlreader`, `xmlwriter`, dan `zip`, beserta ekstensi standar PHP lainnya. Aktifkan juga `pdo_sqlite` dan `sqlite3` apabila akan menjalankan seluruh pengujian otomatis.

Periksa terlebih dahulu instalasi perangkat lunak:

```bash
git --version
php -v
composer --version
node -v
npm -v
docker --version
docker compose version
php -m
```

### Langkah Instalasi

#### 1. Clone repository

```bash
git clone --branch main https://github.com/AgilePemdigi-2026/SIMTicketingKRM.git
cd SIMTicketingKRM
```

Jika proyek diperoleh dalam bentuk ZIP, ekstrak ZIP dan masuk ke folder yang memuat file `artisan` serta `composer.json`. Langkah clone dapat dilewati.

#### 2. Siapkan environment lokal

Salin template PostgreSQL sebagai file `.env` jika file tersebut belum ada.

Windows (PowerShell):

```powershell
Copy-Item .env.postgres.example .env
```

macOS/Linux:

```bash
cp .env.postgres.example .env
```

Buka file `.env`, lalu pastikan konfigurasi berikut. Ganti nilai placeholder password dengan password lokal pilihan sendiri.

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5433
DB_DATABASE=simticketingkrm
DB_USERNAME=postgres
DB_PASSWORD="GANTI_PASSWORD_DATABASE_LOKAL"
DB_SSLMODE=disable
TICKET_MASTER_ENABLED=true

PG_DEMO_ADMIN_PASSWORD="GANTI_PASSWORD_ADMIN_LOKAL"
PG_DEMO_WISATAWAN_PASSWORD="GANTI_PASSWORD_WISATAWAN_LOKAL"
PG_DEMO_PETUGAS_PASSWORD="GANTI_PASSWORD_PETUGAS_LOKAL"
```

Gunakan host, port, dan nama database di atas karena modul pembelian tiket memverifikasi konfigurasi PostgreSQL lokal secara eksplisit. Jangan menambahkan `DB_URL` atau menggunakan SQLite sebagai pengganti database aplikasi. Jangan menimpa `.env` yang sudah digunakan tanpa memeriksa konfigurasinya.

#### 3. Pasang dependensi

```bash
composer install
composer check-platform-reqs
npm ci
php artisan key:generate
```

Gunakan `composer install` dan `npm ci` agar versi paket mengikuti file lock dalam repository. Untuk instalasi baru, `key:generate` membuat APP_KEY lokal. Jangan mengganti APP_KEY aplikasi yang telah digunakan tanpa alasan.

#### 4. Jalankan PostgreSQL lokal

Pastikan Docker Desktop/Docker Engine aktif dan port 5433 tidak sedang digunakan oleh container atau layanan lain.

```bash
docker compose -f compose.local.yaml up -d --wait
docker compose -f compose.local.yaml ps
```

Pastikan layanan `postgres` berstatus healthy. Compose membuat database `simticketingkrm` dengan kredensial dari file `.env`. Container hanya menjalankan database, bukan aplikasi Laravel.

#### 5. Migrasi database dan siapkan storage

```bash
php artisan config:clear
php artisan route:clear
php artisan migrate --no-interaction
php artisan storage:link
```

Migrasi membuat tabel dan struktur database aplikasi. Apabila symbolic link storage sudah ada dan benar, perintah `storage:link` tidak perlu diulang.

#### 6. Isi data master dan buat akun pengujian lokal

Pada database lokal yang baru dan kosong, jalankan kedua seeder yang disediakan proyek:

```bash
php artisan db:seed --class=PostgreSqlDemoSeeder --no-interaction
php artisan db:seed --class=PostgreSqlRoleSeeder --no-interaction
```

- `PostgreSqlDemoSeeder` mengisi data contoh berupa wahana, tiket, fasilitas, relasi tiket-wahana, dan sesi fasilitas.
- `PostgreSqlRoleSeeder` membuat tiga akun pengujian dari password yang sudah diisi pada file `.env`.

Kedua seeder hanya diperuntukkan bagi PostgreSQL lokal. Seeder master akan melewati tabel yang telah terisi, sedangkan seeder akun menolak tabel pengguna yang berisi data lain; jangan menjalankan seeder umum `DatabaseSeeder` terlebih dahulu. Data contoh lokal tidak identik dengan seluruh data Live Demo dan file foto dari snapshot tersebut tidak disertakan. Admin dapat melengkapi data dan foto dengan menu manajemen yang tersedia.

**Akun pengujian lokal (setelah role seeder berhasil):**

| Peran | Halaman login | Email | Kata sandi |
| --- | --- | --- | --- |
| Wisatawan | `/login` | `tester.wisatawan@example.com` | Nilai `PG_DEMO_WISATAWAN_PASSWORD` |
| Petugas | `/petugas/login` | `petugas.testing@example.com` | Nilai `PG_DEMO_PETUGAS_PASSWORD` |
| Admin | `/admin/login` | `admin.testing@example.com` | Nilai `PG_DEMO_ADMIN_PASSWORD` |

Akun lokal ini berbeda dengan akun Live Demo di atas.

#### 7. Konfigurasi Midtrans Sandbox (untuk pengujian QRIS)

Jika ingin mencoba pembayaran QRIS, gunakan kredensial **Sandbox** dari akun Midtrans pengujian sendiri atau yang diberikan oleh tim melalui jalur privat. Isi konfigurasi berikut di file `.env`:

```dotenv
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_SIGNATURE_KEY=
```

Isi Server Key dan Client Key dengan nilai Sandbox. Signature Key bersifat opsional apabila sama dengan Server Key. Setelah mengubah konfigurasi, jalankan:

```bash
php artisan config:clear
```

Tanpa kredensial Sandbox, aplikasi masih dapat dijalankan untuk mencoba fitur lain seperti login, manajemen master data, dan pembayaran tunai, tetapi jangan mengharapkan pembuatan QRIS yang berhasil. Pengujian QRIS memerlukan koneksi internet. Gunakan simulator pada bagian Live Demo untuk simulasi pembayaran, lalu periksa status pembayaran melalui aplikasi. Webhook Midtrans memerlukan endpoint yang dapat dijangkau dari luar; alamat localhost tidak dapat menerima webhook dari Midtrans secara langsung. Gunakan pemeriksaan status manual pada halaman pembayaran untuk pengujian lokal apabila webhook belum dikonfigurasi.

#### 8. Build frontend dan jalankan aplikasi

```bash
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Akses aplikasi melalui browser:

| Portal | URL lokal |
| --- | --- |
| Wisatawan | http://127.0.0.1:8000/ |
| Login Wisatawan | http://127.0.0.1:8000/login |
| Login Petugas | http://127.0.0.1:8000/petugas/login |
| Login Admin | http://127.0.0.1:8000/admin/login |

Untuk pengembangan frontend dengan pemuatan ulang otomatis, jalankan `npm run dev` pada terminal terpisah saat server Laravel sedang berjalan. Alternatifnya, script proyek `composer run dev` tersedia untuk mode pengembangan.

Agar penandaan kedaluwarsa reservasi otomatis berjalan sesuai jadwal Laravel, jalankan scheduler pada terminal terpisah selama pengujian alur tersebut:

```bash
php artisan schedule:work
```

### Menghentikan dan Menjalankan Kembali Aplikasi

Hentikan proses Laravel, Vite, dan scheduler dengan `Ctrl+C`. Untuk menghentikan layanan database tanpa menghapus data:

```bash
docker compose -f compose.local.yaml stop
```

Pada sesi berikutnya, jalankan kembali PostgreSQL (`docker compose -f compose.local.yaml up -d --wait`) dan server Laravel. Ulangi build frontend jika aset berubah. Jalankan migrasi apabila terdapat migration baru; instalasi awal dan seeder tidak perlu diulang setiap kali membuka aplikasi.

### Troubleshooting

| Kendala | Solusi |
| --- | --- |
| Composer gagal karena versi PHP tidak sesuai | Periksa `php -v` dan hasil `composer check-platform-reqs`; sesuaikan PHP/ekstensi dengan lockfile. Jangan menggunakan `--ignore-platform-reqs` sebagai solusi. |
| Gagal terhubung ke PostgreSQL / port 5433 sudah terpakai | Pastikan Docker aktif, layanan sehat, dan kredensial cocok dengan database. Hentikan layanan lain yang menggunakan port tersebut; pertahankan port 5433 untuk modul pembelian. |
| Vite manifest not found | Jalankan `npm ci` dan `npm run build`, atau aktifkan `npm run dev`. |
| Koneksi pembelian master ditolak | Pastikan `APP_ENV=local`, `DB_CONNECTION=pgsql`, host 127.0.0.1, port 5433, database simticketingkrm, `TICKET_MASTER_ENABLED=true`, serta tidak ada DB_URL; jalankan `php artisan config:clear` dan `php artisan route:clear`. |
| Gambar unggahan tidak tampil | Pastikan `php artisan storage:link` berhasil. Foto data contoh dari seeder tidak disertakan; unggah kembali melalui menu admin bila diperlukan. |
| QRIS tidak berhasil dibuat | Periksa kredensial Midtrans Sandbox dan koneksi internet, lalu hapus cache konfigurasi dengan `php artisan config:clear`. |

**Keamanan:** Jangan commit file `.env`, `.env.postgres.local`, kredensial Midtrans, password database, atau backup database ke GitHub. Jangan menjalankan `docker compose down -v` atau `php artisan migrate:fresh` pada database yang datanya masih diperlukan.

---

## Pengujian Otomatis

Pengujian proyek menggunakan PHPUnit (unit dan feature test) dan Behat (BDD). Sebagian tes menggunakan SQLite in-memory, sedangkan tes integrasi menggunakan database PostgreSQL lokal yang terpisah dari database aplikasi.

Pastikan seluruh langkah instalasi selesai, dependency dev terpasang, container PostgreSQL berjalan di port 5433, dan ekstensi `pdo_sqlite` serta `pdo_pgsql` tersedia.

### 1. Siapkan database pengujian

Periksa terlebih dahulu apakah database test sudah ada:

```bash
docker compose -f compose.local.yaml exec -T postgres psql -U postgres -d postgres -tAc "SELECT datname FROM pg_database WHERE datname = 'simticketingkrm_purchase_test'"
```

Hanya jika hasilnya kosong, buat database khusus pengujian:

```bash
docker compose -f compose.local.yaml exec -T postgres createdb -U postgres simticketingkrm_purchase_test
```

Perintah tersebut menggunakan username `postgres` sesuai konfigurasi instalasi di atas. Gunakan username PostgreSQL lokal yang sesuai bila telah dikonfigurasi berbeda.

Salin `.env` menjadi `.env.postgres.local` jika file belum tersedia.

Windows (PowerShell):

```powershell
Copy-Item .env .env.postgres.local
```

macOS/Linux:

```bash
cp .env .env.postgres.local
```

Di file `.env.postgres.local`, pastikan koneksinya menggunakan `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_PORT=5433`, `DB_DATABASE=simticketingkrm_purchase_test`, serta username dan password PostgreSQL lokal yang sama. Jangan menggunakan DB_URL. Pertahankan `DB_DATABASE=simticketingkrm` pada file `.env` utama dan jangan memakai `.env.postgres.local` untuk menjalankan container aplikasi.

### 2. Jalankan PHPUnit

```bash
php artisan config:clear
php artisan route:clear
php artisan test --compact
```

Untuk menjalankan satu file test, misalnya:

```bash
php artisan test tests/Feature/Admin/AdminCategorizedReportTest.php
```

### 3. Jalankan Behat

```bash
php vendor/bin/behat
```

Pengujian mencakup autentikasi dan otorisasi role, CRUD master data, checkout tiket, pembayaran tunai dan QRIS, webhook, E-Tiket, layanan petugas, reservasi, serta pelaporan admin. Hasil aktual dapat dilihat pada terminal; jumlah dan status tes bergantung pada revisi kode serta kesiapan lingkungan pengujian.

Informasi tambahan tersedia di [docs/local-postgresql.md](docs/local-postgresql.md), [docs/ticket-purchase-postgresql.md](docs/ticket-purchase-postgresql.md), dan [docs/ticket-payment.md](docs/ticket-payment.md).

---

## Deployment Produksi (Coolify)

Aplikasi di-deploy menggunakan konfigurasi Docker Compose pada file `compose.coolify.yaml` dan `Dockerfile` dari branch `main`:

- **Build multi-stage:** Kompilasi aset Vite (`node:24-bookworm-slim`), instalasi Composer tanpa paket dev, dan runtime `php:8.5-apache-bookworm` dengan ekstensi `pdo_pgsql` serta `gd`.
- **Migrasi otomatis:** Saat container `web` dijalankan, perintah `php artisan migrate --force --no-interaction` dieksekusi otomatis setelah layanan `postgres` berstatus *healthy*.
- **Webhook Midtrans:** Endpoint `/webhooks/midtrans/ticket` dan `/webhooks/midtrans/reservation` dikecualikan dari CSRF dan memverifikasi integritas tanda tangan transaksi sebelum memperbarui status pembayaran.

---

## Dokumentasi Tambahan

- `docs/local-postgresql.md`: Panduan setup database PostgreSQL lokal dan seeder pengujian.
- `docs/ticket-purchase-postgresql.md`: Spesifikasi teknis modul pembelian tiket pada PostgreSQL.
- `docs/ticket-payment.md`: Dokumentasi alur pembayaran tiket, QRIS Midtrans, dan verifikasi petugas.
- `docs/bdd/`: Dokumentasi ketertelusuran kebutuhan dan bukti pengujian BDD.
