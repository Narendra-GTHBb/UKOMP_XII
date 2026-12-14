# Tripwise — Sistem Pendaftaran & Pembayaran Open Trip

> 🧭 **Penilai: mulai dari sini → [PANDUAN_PENILAIAN.md](PANDUAN_PENILAIAN.md)**
> Satu halaman berisi link live, akun demo, peta fitur → lokasi kode, dan hasil pengujian.

**Proyek UKOMP XII** — Aplikasi manajemen dan pendaftaran perjalanan wisata **Tripwise** berbasis **Laravel 12 (Web Admin Blade & REST API)** dan **Android Jetpack Compose (Kotlin)** dengan integrasi pembayaran aman **Midtrans Snap Payment Gateway**.

---

## ⚡ Ringkasan Cepat 

**Kebutuhan:** PHP ≥ 8.2, Composer, Node.js ≥ 18, MySQL/MariaDB (Laragon), Android Studio (opsional, hanya untuk APK).

### Menjalankan Web Admin

```bash
cd web
composer install
copy .env.example .env          # Windows  (Linux/macOS: cp .env.example .env)
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve --host=0.0.0.0 --port=8765
```

Buka:
- Katalog publik: **http://127.0.0.1:8765**
- Panel admin: **http://127.0.0.1:8765/admin/login**

**Akun demo:**
| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@opentrip.test` | `password123` |
| Peserta | `peserta@opentrip.test` | `password123` (lalu verifikasi OTP) |

**Kode OTP email saat demo lokal:** buka **http://127.0.0.1:8025** (Mailpit bawaan Laragon).
Kalau Mailpit belum jalan, jalankan `C:\laragon\bin\mailpit\mailpit.exe`, atau ganti `.env` ke SMTP lain (lihat bagian [Konfigurasi Environment](#1-konfigurasi-environment-webenv)).

### Menjalankan Aplikasi Android

1. Buka folder `apk/` di Android Studio.
2. Isi `apk/local.properties` (tidak ikut repo):
   ```properties
   opentrip.api.baseUrl=http://10.0.2.2:8765/api/   # emulator
   # atau http://<IP-LAN-KOMPUTER>:8765/api/       # HP fisik
   ```
3. Run 'app', lalu login dengan `peserta@opentrip.test` + OTP dari Mailpit.
4. Build APK: `cd apk; .\gradlew.bat assembleDebug` → `apk/app/build/outputs/apk/debug/app-debug.apk`.

### Ringkasan teknis

| Aspek | Nilai |
|---|---|
| Test backend | **213 test, 986 assertion** (`cd web; php artisan test`) |
| Unit test APK | 15 test (`cd apk; .\gradlew.bat testDebugUnitTest`) |
| Route | 112 (26 API, 48 admin, 15 user, sisanya publik) |
| Keamanan | Security headers + CSP, token Sanctum 30 hari, akun nonaktif langsung dicabut, NIK terenkripsi & dimasking, upload hanya jpg/png/webp, webhook Midtrans terverifikasi signature |
| Dokumen | [`web/docs/`](web/docs) — panduan demo, penilaian keterampilan, alur logika, laporan UAT, checklist keamanan produksi |

---

## 🌟 Arsitektur & Lingkup Pengembangan

- **Tahap 1 (Semester Ini):**
  - **Web Admin (Laravel 12 Blade + Tailwind CSS v4):** Mengadopsi sistem desain *Ocean Horizon SaaS* dari Stitch, kelola kategori, paket trip, verifikasi kuota, logistik koordinasi, print manifest peserta KTP/NIK aman terenkripsi, status pembayaran, dan pengumuman.
  - **REST API (Laravel Sanctum):** 16 endpoint lengkap untuk autentikasi kode OTP email, katalog publik, pendaftaran JSON terenkripsi, pembayaran Midtrans Snap, sinkronisasi webhook status bayar, riwayat, dan profil.
  - **Android User (Kotlin + Jetpack Compose + Material 3):** Aplikasi mobile untuk peserta; login OTP tanpa password (6 digit email), jelajah katalog, detail itinerary & slot, formulir pendaftaran (nama, NIK, HP, kontak darurat), pembayaran langsung via WebView Midtrans Snap, Trip Saya (akses grup WhatsApp & pengumuman), dan profil.
- **Tahap 2 (Semester Depan):**
  - Web User Blade lengkap (pendaftaran & pembayaran via web browser).

---

## 🛠️ Persyaratan Sistem Detail

- PHP >= 8.2 (dengan ekstensi `pdo_mysql`, `openssl`, `mbstring`, `curl`)
- Composer >= 2.x
- Node.js >= 18.x & NPM
- MySQL >= 8.0 atau MariaDB >= 10.4 (Laragon disarankan)
- Android Studio Ladybug / Koala atau JDK 17+ & Android SDK 36 (untuk build APK Android)

---

## 🚀 Panduan Instalasi & Menjalankan Web Backend

### 1. Konfigurasi Environment (`web/.env`)
Salin file `.env.example` atau buat `.env` di dalam direktori `web/`:
```bash
cd web
cp .env.example .env
```
Pastikan pengaturan database dan Midtrans Sandbox terisi:
```dotenv
APP_NAME=Tripwise
APP_ENV=local
APP_KEY=base64:...
APP_DEBUG=true
APP_TIMEZONE="Asia/Jakarta"
APP_URL=http://127.0.0.1:8765

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=opentrip
DB_USERNAME=root
DB_PASSWORD=

# Konfigurasi Midtrans Sandbox
MIDTRANS_SERVER_KEY="SB-Mid-server-XXXXX"
MIDTRANS_CLIENT_KEY="SB-Mid-client-XXXXX"
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true

# Email Driver
# Opsi 1 (disarankan, bisa offline): Mailpit bawaan Laragon.
#   OTP muncul di http://127.0.0.1:8025 (SMTP port 1025, tanpa autentikasi).
# Opsi 2: SMTP Gmail — isi MAIL_USERNAME + sandi aplikasi, MAIL_PORT=587,
#   MAIL_ENCRYPTION=tls.
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="no-reply@tripwise.test"
MAIL_FROM_NAME="Tripwise"
```

### 2. Install Dependensi & Generate Key
```bash
composer install
npm install
php artisan key:generate
php artisan storage:link
```

### 3. Migrasi & Seeding Database
```bash
php artisan migrate --seed
```
> Untuk reset database **lokal** saja, `migrate:fresh --seed` boleh dipakai.
> Jangan pernah menjalankannya pada database aktif/production.

*Akun bawaan seeder (KHUSUS demo lokal):*
- **Admin Web:** `admin@opentrip.test` / Password: `password123`
- **User Peserta Demo:** `peserta@opentrip.test` / (Login via OTP 6 digit email)

> Seeder demo otomatis dilewati saat `APP_ENV=production`. Jangan memakai
> akun/password demo di production dan jangan menjalankan
> `migrate:fresh --seed` pada database aktif. Checklist lengkap:
> [`web/docs/DEPLOYMENT.md`](web/docs/DEPLOYMENT.md).

### 4. Build Aset Frontend & Jalankan Server
```bash
npm run build
php artisan serve --host=0.0.0.0 --port=8765
```
Buka browser:
- **Katalog Publik Web:** `http://127.0.0.1:8765`
- **Panel Admin Tripwise:** `http://127.0.0.1:8765/admin/login`

---

## 📱 Panduan Menjalankan Aplikasi Android (`apk/`)

1. Buka folder `apk/` di **Android Studio**.
2. Konfigurasikan lewat `apk/local.properties` (tidak di-commit) atau `-P`,
   bukan dengan mengedit source code:
   - Emulator: `opentrip.api.baseUrl=http://10.0.2.2:8765/api/`
   - HP fisik: `opentrip.api.baseUrl=http://<IP-LAN-AKTIF>:8765/api/`
   - Release: `opentrip.api.baseUrl.release=https://domain-anda.example/api/`
   - `midtrans.clientKey` dan `google.webClientId` bila fitur tersebut dipakai.
3. Jalankan aplikasi via tombol **Run 'app'** pada emulator atau perangkat fisik.
4. Build APK debug (development/demo):
   `cd apk; .\gradlew.bat assembleDebug`
   Hasil: `apk/app/build/outputs/apk/debug/app-debug.apk`.
5. Detail konfigurasi IP, HTTPS release, dan signing: [`apk/README.md`](apk/README.md).

> Build release mewajibkan URL HTTPS dan keystore yang disediakan di luar
> source control. Tanpa keystore, APK release tetap **unsigned** dan tidak
> layak didistribusikan; APK debug bukan APK production.

---

## 🧪 Menjalankan Automated Testing

Backend telah dilengkapi dengan PHPUnit test untuk validasi kuota anti-overbooking, enkripsi NIK, login OTP, otorisasi role, print manifest, signature webhook pembayaran, dan gate simulasi pembayaran:
```bash
cd web
php artisan test
```
*Hasil terakhir: 54 Tests, 397 Assertions (All PASS).*

---

## 📦 Koleksi Postman API

File koleksi Postman tersedia di:
`web/docs/OpenTrip_Postman_Collection.json`
Import file tersebut ke aplikasi Postman untuk mencoba 16 endpoint REST API OpenTrip secara interaktif.
