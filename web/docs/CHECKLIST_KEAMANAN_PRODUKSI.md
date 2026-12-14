# Checklist Keamanan Produksi — Tripwise

Dokumen ini dipakai saat aplikasi naik dari `local` ke server sungguhan.
Semua item di bawah **wajib** dicek ulang; sebagian sudah otomatis, sebagian
bergantung pada konfigurasi server.

Terakhir diperbarui: audit keamanan web admin + APK user (P1–P6).

---

## 1. Konfigurasi dasar `.env`

| Variabel | Nilai produksi | Risiko bila salah |
|---|---|---|
| `APP_ENV` | `production` | Halaman debug aktif |
| `APP_DEBUG` | `false` | **Stack trace + isi env (termasuk server key Midtrans) bocor ke publik** |
| `APP_URL` | `https://domain-anda.com` | Link QR tiket & redirect salah |
| `SESSION_SECURE_COOKIE` | `true` | Cookie session bisa dikirim lewat HTTP |
| `SESSION_ENCRYPT` | `true` (opsional) | Isi session terbaca bila file session bocor |
| `SANCTUM_TOKEN_EXPIRATION` | `43200` (30 hari) | Token APK berlaku selamanya |
| `LOG_LEVEL` | `warning` | Log membengkak & menyimpan data sensitif |
| `QUEUE_CONNECTION` | `sync` (atau `database` + worker) | Job menumpuk tanpa diproses |
| `TURNSTILE_ENABLED` | `true` | CAPTCHA mati → brute force |
| `MIDTRANS_IS_PRODUCTION` | `true` + kredensial produksi | Pembayaran masuk sandbox |

Perintah setelah mengubah `.env`: `php artisan config:clear`.

## 2. HTTPS & cookie

- [ ] Sertifikat TLS terpasang (Let's Encrypt / Cloudflare).
- [ ] HTTP dialihkan paksa ke HTTPS (di web server, bukan di aplikasi).
- [ ] `SESSION_SECURE_COOKIE=true`.
- [ ] Header HSTS otomatis aktif saat request sudah HTTPS (lihat `config/security.php`).
- [ ] Update `CORS_ALLOWED_ORIGINS` ke domain produksi.
- [ ] `apk/local.properties` → `opentrip.api.baseUrl=https://domain-anda.com/api/`, lalu build ulang APK rilis.

## 3. Kunci & rahasia

- [ ] `APP_KEY` **tidak boleh diganti setelah ada data** — NIK peserta terenkripsi dengan kunci ini. Jika terpaksa diganti, jalankan dekripsi dengan kunci lama lalu enkripsi ulang.
- [ ] `APP_KEY` hasil `php artisan key:generate` di server, bukan menyalin dari lokal.
- [ ] Midtrans `server_key` & `client_key` produksi hanya di `.env`, tidak di repo.
- [ ] Kunci Turnstile produksi (site key dibedakan per domain).
- [ ] Sandi aplikasi email/SMTP disimpan di `.env`, bukan di kode.
- [ ] `chmod 600 .env` dan `chown` ke user aplikasi.
- [ ] Rotasi kredensial yang pernah tercetak di log/terminal.

## 4. Basis data

- [ ] Backup harian + simpan terenkripsi di luar server.
- [ ] User database aplikasi **bukan** `root`; hanya privilege `SELECT/INSERT/UPDATE/DELETE` pada schema aplikasi.
- [ ] Migrasi dijalankan dengan `php artisan migrate --force` setelah backup.
- [ ] Stored procedure & trigger (`sp_ringkasan_trip`, `fn_sisa_kuota`) ikut dibuat di server produksi.

## 5. Berkas & unggahan

- [ ] `php artisan storage:link` dijalankan.
- [ ] Unggahan hanya `jpg/jpeg/png/webp` (sudah dibatasi validasi; SVG ditolak karena bisa berisi script).
- [ ] Direktori `storage/` dan `bootstrap/cache/` dapat ditulis, tetapi **tidak** dapat dieksekusi sebagai PHP.
- [ ] `.env`, `vendor/`, `storage/logs` tidak dapat diakses lewat URL.

## 6. Fitur demo — matikan sebelum produksi

- [ ] Pembayaran simulasi: pastikan `PAYMENT_SIMULATION_ENABLED=false` (route `/simulate-pay` menjadi 404).
- [ ] Halaman `/admin/sql-demo` sebaiknya dihapus/dinonaktifkan dari route setelah penilaian.
- [ ] Data demo (trip contoh, akun demo) dihapus atau diganti data asli.
- [ ] Mailpit tidak dipakai; arahkan `MAIL_*` ke SMTP produksi.

## 7. Pemeriksaan rutin

```bash
composer audit                  # advisory keamanan dependency
php artisan about               # pastikan env & debug benar
php artisan test                # regresi
```

- [ ] Sisa 1 advisory `laravel/pint` (dev-only) tidak dapat diperbaiki di PHP 8.2; hilang otomatis bila server memakai PHP ≥ 8.3.
- [ ] Pantau `storage/logs/laravel.log` untuk `registration.paid` yang tidak wajar (log aktivitas admin tersedia di `/admin/activity`).

## 8. APK rilis

- [ ] Build `assembleRelease`, bukan `assembleDebug`.
- [ ] `allowBackup=false`, `usesCleartextTraffic=false` (sudah otomatis lewat manifest placeholder).
- [ ] Keystore `apk/keystore/tripwise-release.jks` disimpan aman + backup; **jangan** masuk repo (sudah di-`.gitignore`).
- [ ] Bila dipublikasikan ke Play Store, aktifkan **Play App Signing**.
- [ ] Verifikasi akhir:

```powershell
apksigner verify --print-certs app-release.apk
aapt2 dump xmltree --file AndroidManifest.xml app-release.apk | Select-String "Cleartext|allowBackup|debuggable"
```

---

## Ringkasan temuan audit yang sudah diperbaiki

| Temuan | Perbaikan | Bukti |
|---|---|---|
| Tidak ada security header | `SecurityHeaders` middleware + `config/security.php` | `tests/Feature/SecurityHeadersTest.php` (10 test) |
| Token APK berlaku selamanya | `SANCTUM_TOKEN_EXPIRATION=43200` | `tests/Feature/InactiveAccountTest.php` |
| Akun nonaktif tetap punya akses | Middleware `account.active` di API, portal user, dan admin | idem |
| Unggahan menerima SVG | Validasi `mimes:jpg,jpeg,png,webp` pada cover & galeri | `tests/Feature/ImageUploadSecurityTest.php` |
| CORS terbuka (`*`) | `config/cors.php` dibatasi ke origin aplikasi | `tests/Feature/CorsPolicyTest.php` |
| WebView APK longgar | Akses berkas dimatikan, jembatan JS dibatasi ke host Midtrans | build rilis terverifikasi |
