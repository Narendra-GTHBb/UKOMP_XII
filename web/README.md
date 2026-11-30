# 🏕️ OpenTrip - Sistem Pendaftaran & Pembayaran Open Trip

[![Laravel](https://img.shields.io/badge/Laravel-12.x-red.svg)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2+-blue.svg)](https://php.net)
[![Kotlin](https://img.shields.io/badge/Android-Kotlin%20%2B%20Compose-7F52FF.svg)]()
[![Status](https://img.shields.io/badge/Status-Backend%20Ready-green.svg)]()

> Sistem pendaftaran dan pembayaran open trip: **Android App untuk User** + **Web Admin** + **REST API**, dengan payment gateway terintegrasi.

---

## 📋 Deskripsi

OpenTrip adalah platform pendaftaran perjalanan yang memungkinkan peserta memilih trip, mengisi data manifest, dan membayar melalui **Midtrans Snap**. Admin mengelola paket trip, kuota, peserta, koordinasi, dan status perjalanan melalui **panel web**.

### Arsitektur

| Komponen | Teknologi | Fungsi |
|----------|-----------|--------|
| Android App | Kotlin + Jetpack Compose | Interface user: katalog, pendaftaran, pembayaran, riwayat, profil, e-tiket |
| Web User & Admin | Laravel 12 + Blade | Interface user dan admin: pemesanan web serta pengelolaan trip, peserta, status, koordinasi, dashboard |
| REST API | Laravel 12 + Sanctum | Backend yang dikonsumsi Android App |
| Database | MySQL 8.x | Sesuai ERD |

### Fitur Utama:
- 🏕️ **Katalog Trip** - Browse trip per kategori, filter, dan pencarian
- 📅 **Pendaftaran** - Anti-overbooking dengan validasi kuota (`lockForUpdate`)
- 💳 **Payment Gateway** - Midtrans Snap untuk pembayaran penuh
- 🪪 **Manifest Peserta** - NIK diketik dan disimpan terenkripsi
- 🎟️ **E-Tiket** - Tersedia di web dan dapat dibuka dari detail pendaftaran di APK setelah pembayaran lunas
- 👤 **Profil & Keamanan** - Nama dan nomor HP dapat dikelola; akun tanpa password dapat mengaturnya lewat OTP di web atau APK
- 📢 **Koordinasi Trip** - Titik kumpul, PIC, WhatsApp, dan pengumuman
- 📊 **Admin Dashboard** - Statistik pendapatan, peserta, dan okupansi
- 🔐 **API Terstandar** - Envelope JSON konsisten, error handling JSON, token Sanctum

---

## 🚀 Quick Start

### Prerequisites
- PHP 8.2+ (XAMPP)
- MySQL 8.x
- Composer
- Node.js & NPM
- Android Studio (untuk app)

### Installation

```bash
# 1. Masuk folder backend
cd C:\laragon\www\opentrip_ukomp\web

# 2. Install dependencies
composer install
npm install

# 3. Setup environment
copy .env.example .env
php artisan key:generate

# 4. Konfigurasi database di .env
DB_DATABASE=opentrip
DB_USERNAME=root
DB_PASSWORD=

# 5. Migrate & seed database demo (termasuk personal_access_tokens)
# Seeder demo otomatis dilewati saat APP_ENV=production.
php artisan migrate --seed

# 6. Build frontend assets
npm run build

# 7. Start server
php artisan serve --host=0.0.0.0 --port=8765
```

### Default Accounts

| Role | Email | Password |
|------|-------|----------|
| **Admin** | Lihat seeder | — |
| **User** | Login melalui OTP | — |

---

## 📱 Android App

Project Android ada di folder `apk/`. Kontrak API dan alur aplikasi dijelaskan di [`docs/OpenTrip_PRD.md`](docs/OpenTrip_PRD.md).

Base URL dari emulator: `http://10.0.2.2:8765/api/`.
Untuk HP fisik, jalankan server dengan host `0.0.0.0` dan gunakan IPv4 LAN komputer di `apk/local.properties`, misalnya `http://192.168.x.x:8765/api/`.
Build release mewajibkan HTTPS dan signing di luar source control; detail:
[`../apk/README.md`](../apk/README.md).
Tipografi web dan APK memakai Plus Jakarta Sans lokal agar keluarga font serta bobot Regular, Medium, SemiBold, Bold, dan ExtraBold konsisten dan tidak bergantung pada Google Fonts untuk teks. Berkas web ada di `web/public/fonts/`, font Android di `apk/app/src/main/res/font/`, dan lisensi SIL Open Font License disertakan bersama masing-masing aset.

### Login Google di Android

1. Di Google Cloud Console, buat OAuth Client ID tipe **Android** untuk package `com.basecamp.app`. Ambil SHA-1 debug dengan menjalankan `.\gradlew.bat signingReport` dari folder `apk`.
2. Buat OAuth Client ID tipe **Web application**. Gunakan client ID Web yang sama untuk verifikasi token Android dan konfigurasi OAuth web.
3. Isi nilai berikut secara lokal; jangan kirim atau commit client secret:
   - `web/.env`: `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET`. Atur `GOOGLE_REDIRECT_URI` agar sama persis dengan URI callback yang didaftarkan di Google Cloud untuk login web.
   - `apk/local.properties`: `google.webClientId=<Web application client ID>`.
4. Jalankan `php artisan migrate` dan `php artisan config:clear` dari folder `web`, lalu restart server dan build ulang APK.

Pengguna dapat masuk dengan akun Google yang sudah terdaftar atau mendaftar dengan akun Google baru. Setiap login Google di web dan APK memerlukan verifikasi OTP email; akun baru atau tautan Google baru hanya disimpan setelah OTP benar. Client secret hanya untuk server web dan tidak boleh dimasukkan ke aplikasi Android.

Web user dan APK memakai backend serta data akun yang sama. Sesi login tetap terpisah per platform; tampilan dan autentikasi dapat mengikuti pola masing-masing, sementara pendaftaran, pembayaran, profil, dan status pesanan menggunakan aturan backend yang sama. APK memulihkan token Sanctum tersimpan saat dibuka kembali; login ulang diperlukan setelah logout atau token ditolak server.

---

## ⚙️ Konfigurasi Midtrans (Payment Gateway)

1. **Register Midtrans Sandbox:** https://dashboard.sandbox.midtrans.com/register
2. **Ambil keys:** Login → Settings → Access Keys (Server Key & Client Key)
3. **Update `.env`:**
   ```env
   MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxxxx
   MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxxxx
   MIDTRANS_IS_PRODUCTION=false
   MIDTRANS_MERCHANT_ID=Gxxxxxxxxxx
   MIDTRANS_NOTIFICATION_URL=https://your-ngrok-url.ngrok-free.app/api/payment/callback
   PAYMENT_SIMULATION_ENABLED=false
   ```
4. **Setup Webhook (testing):**
   - `ngrok http 8765`
   - Notification URL: `https://your-ngrok-url.ngrok-free.app/api/payment/callback`

Signature webhook **selalu diverifikasi** (tidak ada toggle). Jika signature tidak valid,
status diambil dari Midtrans Status API; payload pemanggil tidak dipercaya. Konfigurasi
Midtrans di atas berlaku untuk Sandbox; webhook wajib dapat dijangkau server Midtrans
melalui URL publik seperti ngrok.

Untuk production, gunakan HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, dan
`PAYMENT_SIMULATION_ENABLED=false`. Checklist lengkap:
[`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).

---

## 📚 Dokumentasi

| Dokumen | Deskripsi |
|---------|-----------|
| [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) | Checklist deployment production & keamanan |
| [`docs/OpenTrip_PRD.md`](docs/OpenTrip_PRD.md) | Product Requirements & rancangan data |
| [`docs/OpenTrip_Task_Breakdown.md`](docs/OpenTrip_Task_Breakdown.md) | Task Tahap 1 dan Tahap 2 |
| [`docs/OpenTrip_UI_Guideline.md`](docs/OpenTrip_UI_Guideline.md) | Design system & komponen UI |
| [`docs/Laporan_UAT_Pengujian.md`](docs/Laporan_UAT_Pengujian.md) | Hasil UAT dan bug fixing |
| [`docs/Panduan_Demo_UKK.md`](docs/Panduan_Demo_UKK.md) | Skenario demo UKK |
| [`docs/OpenTrip_Postman_Collection.json`](docs/OpenTrip_Postman_Collection.json) | Koleksi REST API OpenTrip |
| [`docs/postman/`](docs/postman/) | Postman collection & environment |

---

## 🏗️ Tech Stack

### Backend:
- **Framework:** Laravel 12
- **Database:** MySQL 8.x
- **Authentication:** Laravel Sanctum (API) + Session/Breeze (Admin web)
- **Payment Gateway:** Midtrans PHP SDK
- **PHP:** 8.2+
- **Testing:** PHPUnit 11

### Web Admin:
- **Template Engine:** Blade
- **CSS Framework:** Tailwind CSS v4
- **JavaScript:** Alpine.js
- **Build Tool:** Vite

### Android App:
- **Language:** Kotlin
- **UI:** Jetpack Compose (Material 3)
- **Networking:** Retrofit + OkHttp
- **Async:** Coroutines + ViewModel
- **Storage:** DataStore

---

## 🗂️ Project Structure

```
OPENTRIP/
├── web/                                  # Backend Laravel
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   ├── AdminController.php   # Admin CRUD & booking management
│   │   │   │   ├── UserController.php    # (testing manual saja)
│   │   │   │   └── Api/                  # REST API untuk Android
│   │   │   │       ├── AuthController.php
│   │   │   │       ├── CategoryController.php
│   │   │   │   ├── TripController.php
│   │   │   │   └── RegistrationController.php
│   │   │   ├── Resources/                # API Resources
│   │   │   └── Middleware/
│   │   ├── Models/
│   │   └── Services/
│   │       ├── RegistrationService.php   # ⭐ Kuota & pendaftaran
│   │       └── PaymentService.php        # ⭐ Payment + signature
│   ├── database/                         # Migrations, seeders, factories
│   ├── resources/views/                  # admin/ (Blade), user/ (testing)
│   ├── routes/
│   │   ├── web.php                       # Web routes (admin + user testing)
│   │   └── api.php                       # REST API routes (19)
│   ├── tests/Feature/Api/                # ⭐ Feature tests API
│   └── docs/                             # ⭐ Dokumentasi lengkap
└── apk/                                  # Android App (Kotlin + Compose)
```

---

## ✅ Implementation Status

### Backend & API:
- ✅ Database & Models sesuai ERD
- ✅ REST API: auth (Sanctum), katalog, booking, payment, admin
- ✅ Envelope JSON konsisten + global error handling JSON
- ✅ Verifikasi signature webhook Midtrans
- ✅ NIK terenkripsi + hanya tampil pada area admin/manifest
- ✅ Booking Engine anti-overlap
- ✅ Admin Panel (CRUD trip, peserta, koordinasi, dashboard)
- ✅ Feature tests web dan API

### Pending validation:
- ⚠️ Uji pembayaran Midtrans Sandbox melalui webhook/ngrok dan perangkat Android nyata
- 💡 Push notification Firebase (opsional sesuai PRD)

---

## 🧪 Testing

### Automated:
```bash
cd web
php artisan test
php vendor/bin/pint     # cek gaya kode
```

### Manual (database lokal saja):
```bash
# Jangan jalankan migrate:fresh pada database aktif/production.
php artisan migrate:fresh --seed
php artisan serve --host=0.0.0.0 --port=8765
```
📖 **UAT:** [`docs/Laporan_UAT_Pengujian.md`](docs/Laporan_UAT_Pengujian.md)

### Postman:
Import `docs/OpenTrip_Postman_Collection.json` + environment bila diperlukan.

---

## 🔐 Security Features

- ✅ Password hashing (bcrypt)
- ✅ CSRF protection untuk web; API stateless dengan Sanctum token
- ✅ Role-based access (middleware `role.admin`/`role.user`) + ability token (`ability:admin`)
- ✅ NIK terenkripsi dan hanya ditampilkan pada area admin/manifest
- ✅ Database transaction + pessimistic locking (anti-overlap)
- ✅ Midtrans signature validation (`sha512`) di webhook; signature tidak valid
  tidak pernah dipercaya dan status diambil dari Midtrans Status API
- ✅ Kode OTP tidak ditulis ke log + rate limit per IP/endpoint
- ✅ Simulasi pembayaran default nonaktif dan selalu ditolak di production

---

## 🐛 Troubleshooting

### Problem: "SQLSTATE connection refused"
**Solusi:** Nyalakan MySQL di XAMPP Control Panel.

### Problem: "Class 'Midtrans\Config' not found"
**Solusi:** `composer install`

### Problem: `Target class [ability] does not exist`
**Solusi:** Alias middleware Sanctum harus didaftarkan di `bootstrap/app.php` (sudah diset di repo ini).

### Problem: `createToken` error / token login hilang
**Solusi:** Pastikan migration `personal_access_tokens` jalan: `php artisan migrate`.

### Problem: Snap Embedded tidak muncul
**Solusi:** Cek `MIDTRANS_CLIENT_KEY`, jalankan `php artisan config:clear`, cek console browser.

### Problem: Webhook tidak dipanggil
**Solusi:** Pastikan ngrok jalan & Notification URL di dashboard Midtrans benar.

---

## 📊 Database Schema (ERD)

Schema dan rancangan ERD berada di bagian database pada [`docs/OpenTrip_PRD.md`](docs/OpenTrip_PRD.md).

**Tabel utama:**
- `users` - User & Admin accounts
- `categories` - Kategori trip
- `trip_packages` - Paket open trip
- `trip_registrations` - Pendaftaran peserta
- `transactions` - Payment records (Midtrans)
- `trip_announcements` - Pengumuman trip
- `personal_access_tokens` - Sanctum API tokens

---

## 📝 License

Project ini dibuat untuk keperluan UKK SMK Rekayasa Perangkat Lunak.

---

## 🎓 Credits

**Project:** OpenTrip - Sistem Pendaftaran & Pembayaran Open Trip
**Technology:** Laravel 12 + Sanctum + Midtrans + Android (Kotlin/Compose)
**Development Period:** Agustus - September 2026
**Purpose:** Ujian Kompetensi Kejuruan (UKK) - SMK RPL

---

**Status:** 🟡 Web, API, dan APK debug terbangun; uji pembayaran perangkat nyata masih diperlukan
**Next Milestone:** Validasi Android end-to-end dengan Midtrans Sandbox
**Final Target:** UKK Submission Ready

---

Made with ❤️ for outdoor enthusiasts 🏕️⛰️📸
