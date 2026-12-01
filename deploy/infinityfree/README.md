# Deploy CargoTrace ke InfinityFree (gratis)

Panduan ini sudah disesuaikan dengan aturan resmi InfinityFree (PHP 8.2+, web root
selalu `htdocs`, file maksimal 10 MB, tanpa SSH/Composer/Artisan di server).

## Isi folder ini

| Item | Ukuran | Fungsi |
| ---- | ------ | ------ |
| `htdocs/` | ~42 MB, 6.458 file | Project Laravel siap upload (vendor sudah `--no-dev`, asset sudah di-build, `.htaccess` root sudah ada) |
| `env.production.example` | 1 KB | Template `.env` produksi — isi lalu simpan sebagai `htdocs/.env` |
| `cargotrace-uas.sql` | 84 KB | Dump database berisi data demo (26 shipment, 133 tracking event, dll.) |

> Saya tidak bisa masuk ke akun InfinityFree Anda (butuh kredensial), jadi tiga langkah
> panel di bawah harus Anda lakukan sendiri. Semua file sudah disiapkan.

---

## 1. Buat akun + subdomain

1. Daftar di <https://www.infinityfree.com>, lalu **Create Account**.
2. Pilih subdomain gratis, misal `cargotrace.infinityfreeapp.com`.
3. Tunggu aktivasi, buka **Control Panel**.

## 2. Pastikan PHP 8.2 atau lebih baru

Control Panel → **PHP Configuration / Select PHP Version** → pilih versi tertinggi
(minimal 8.2, karena Laravel 12 mewajibkannya). Forum InfinityFree per November 2026
menunjukkan PHP 8.2.29/8.4 tersedia.

## 3. Buat database MySQL

Control Panel → **MySQL Databases** → **Create Database** (nama bebas, mis. `cargotrace`).

Catat empat nilai ini (contoh format):

```
Host      : sqlXXX.infinityfree.com
Database  : if0_XXXXXXXX_cargotrace
Username  : if0_XXXXXXXX
Password  : (password yang Anda set)
```

## 4. Upload project lewat FTP

Control Panel → **FTP Details** (host biasanya `ftpupload.net`, port 21).

Pakai **FileZilla**:

1. Connect dengan host/username/password dari panel.
2. Masuk ke folder remote **`/htdocs`**. Hapus file bawaan (mis. `index2.html`) bila ada.
3. Dari folder lokal `deploy/infinityfree/htdocs/`, **pilih semua isinya**
   (`app`, `bootstrap`, `config`, `database`, `public`, `resources`, `routes`, `storage`,
   `vendor`, `artisan`, `composer.json`, `composer.lock`, `.htaccess`, `.env.example`)
   dan drag ke `/htdocs`. Jangan upload folder `htdocs` itu sendiri.
4. Tunggu sampai 6.458 file selesai. Jangan tutup FileZilla sebelum antrean kosong.

Catatan: batas InfinityFree adalah **10 MB per file**, bukan per upload. Semua file
vendor di bawah 10 MB, jadi upload direktori lewat FTP aman. Jangan membuat satu ZIP
besar — hasilnya >10 MB dan akan ditolak.

## 5. Buat file `.env`

Di folder `/htdocs` (sejajar dengan `artisan`), buat file bernama `.env` berisi isi
`env.production.example`, lalu lengkapi:

- `APP_KEY` — generate di komputer Anda:
  ```bash
  cd "C:/Users/USER/Documents/Qoder/2026-12-01/bf5d350f/cargotrace"
  C:/xampp/php/php.exe artisan key:generate --show
  ```
  Salin hasil `base64:...` ke `.env`.
- `APP_URL` — `https://subdomain-anda.infinityfreeapp.com`
- `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` — dari langkah 3
  (`DB_DATABASE` memakai nama **lengkap** `if0_..._cargotrace`).
- `GEOCODING_USER_AGENT` — ganti dengan email Anda (syarat Nominatim).

Pastikan file disimpan sebagai UTF-8 **tanpa BOM** (Notepad: Encoding → UTF-8;
EditPlus/VS Code: UTF-8 no BOM).

## 6. Import database

Control Panel → **phpMyAdmin** → pilih database Anda → tab **Import** →
upload `cargotrace-uas.sql` → **Go**.

Hasil yang benar: 12 tabel dan data demo. Cek cepat di tab SQL:

```sql
SELECT COUNT(*) FROM shipments;       -- 26
SELECT COUNT(*) FROM tracking_events; -- 133
```

## 7. Aktifkan HTTPS lalu tes

1. Control Panel → **SSL Certificates** → request sertifikat gratis untuk subdomain.
2. Buka `https://subdomain-anda.infinityfreeapp.com`.
3. Login akun demo (password `password`):
   - `admin@cargotrace.test`
   - `operator@cargotrace.test`
   - `customer@cargotrace.test`

`SESSION_SECURE_COOKIE=false` sengaja dipakai agar login tidak loop selama SSL belum
aktif. Setelah HTTPS stabil, boleh diganti `true`.

## 8. REST API

Base URL: `https://subdomain-anda.infinityfreeapp.com/api`

```bash
curl -X POST https://subdomain-anda.infinityfreeapp.com/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@cargotrace.test","password":"password"}'
```

Postman collection di `docs/postman/` bisa diarahkan ke base URL ini (ubah variabel
`baseUrl`).

---

## Deploy otomatis lewat GitHub Actions (opsional, lebih cepat)

Repo punya workflow `.github/workflows/deploy.yml`. Setiap push ke `main` (atau
**Run workflow** manual) GitHub akan:

1. `composer install --no-dev` dan `npm ci && npm run build` di server GitHub.
2. Menyusun folder deploy (tanpa `.env`, tanpa `tests/`, tanpa `docs/`).
3. Meng-upload ke `/htdocs` lewat FTPS memakai `lftp` dengan retry otomatis.

Upload dikerjakan jaringan GitHub, jadi tidak terganggu koneksi rumah dan tidak perlu
menunggu FileZilla. Setup sekali saja:

1. Buat repo GitHub kosong (tanpa README), lalu push project dari folder `cargotrace`.
   `vendor/`, `node_modules/`, dan `public/build/` tidak ikut karena `.gitignore`.
2. Repo → **Settings → Secrets and variables → Actions → New repository secret**:
   - `FTP_SERVER` = `ftpupload.net`
   - `FTP_USERNAME` = `if0_43577302`
   - `FTP_PASSWORD` = password FTP dari panel (jangan ditulis di kode)
3. Tab **Actions** → pilih **Deploy to InfinityFree** → **Run workflow**.
4. Sebelum run pertama, hentikan antrean FileZilla supaya tidak bentrok.
5. Workflow **tidak** membuat `.env`. Buat `.env` sekali di server (langkah 5 di atas).

---

## Troubleshooting

| Gejala | Penyebab & solusi |
| ------ | ----------------- |
| **500 Internal Server Error** | Sementara set `APP_DEBUG=true` di `.env`, buka lagi, baca pesan/`storage/logs/laravel.log`. Penyebab umum: `.env` ber-BOM, `APP_KEY` kosong, kredensial DB salah, atau folder `storage/` tidak writable |
| **CSS/JS tidak termuat (tampilan polos)** | Pastikan `.htaccess` root ikut ter-upload dan `public/build/` lengkap. Cek juga `APP_URL` sudah `https://` |
| **Login berhasil tapi kembali ke halaman login** | `SESSION_SECURE_COOKIE=false`, hapus cookie, atau SSL belum aktif sementara `APP_URL` sudah https |
| **"File size limit" saat upload** | Jangan upload ZIP >10 MB; gunakan FTP per file (langkah 4) |
| **`vendor/autoload.php` not found** | Upload vendor belum selesai; lanjutkan antrean FileZilla |
| **Cuaca tidak muncul** | InfinityFree hanya membuka port 80/443/587. Open-Meteo & Nominatim memakai 443, jadi normalnya jalan. Jika sedang diblokir, halaman tetap bekerja (fallback "weather unavailable") |
| **Postman dapat halaman tantangan/403** | Sistem keamanan InfinityFree menolak sebagian trafik non-browser. Tambahkan header `User-Agent` seperti browser, atau uji API lewat browser/collection baru |
| **404 di semua halaman** | `mod_rewrite` memakai `.htaccess` root; pastikan file itu ada di `/htdocs/.htaccess` (bukan hanya `public/.htaccess`) |

## Batasan hosting gratis (sudah diperhitungkan)

- **Tanpa SSH/Composer/Artisan.** Karena itu vendor, asset, dan `APP_KEY` disiapkan
  lokal; database diimpor lewat phpMyAdmin. Tidak ada `php artisan migrate` di server.
- **Tanpa queue worker / scheduler.** Aplikasi tidak memakainya (`QUEUE_CONNECTION=sync`).
- **Tanpa symlink `storage:link`.** Aplikasi ini tidak menyimpan upload file, jadi
  tidak dibutuhkan.
- **Kuota:** 5 GB disk, ~6.453 file project ini aman; batas hit harian gratis cukup
  untuk demo UAS.
- `.env` **tidak** ikut repository. File itu hanya ada di server.

## Update aplikasi nanti

1. Ubah kode di komputer, jalankan `npm run build` bila mengubah CSS/JS,
   `composer install --no-dev --optimize-autoloader` bila mengubah dependency.
2. Upload ulang file yang berubah lewat FTP (biasanya `app/`, `resources/views/`,
   `routes/`, `public/build/`).
3. Jika ada migrasi baru, jalankan SQL-nya manual lewat phpMyAdmin (tidak ada Artisan).
