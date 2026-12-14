# Panduan Penilaian — Tripwise (UKOMP XII)

Satu halaman untuk penilai. Tidak perlu membaca dokumen lain.

**Tripwise** adalah aplikasi open trip dengan dua platform:
1. **Web** (Laravel 12 + Blade + Tailwind) — katalog publik, portal peserta, panel admin.
2. **Android** (Kotlin + Jetpack Compose) — aplikasi peserta: login OTP, katalog, pendaftaran, pembayaran, e-tiket QR.

---

## 1. Cara menilai (pilih salah satu, ±1 menit)

### Opsi A — Buka link live
> https://discounted-forgotten-hosted-acquire.trycloudflare.com
>
> Link ini menyala selama laptop pengembang hidup. Kalau sudah mati, pakai Opsi B.

| Halaman | URL |
|---|---|
| Katalog publik | `/` |
| Login peserta | `/login` |
| **Panel admin** | `/admin/login` |

**Akun demo:**

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@opentrip.test` | `password123` |
| Peserta | `peserta@opentrip.test` | `password123` |

Login peserta memakai **verifikasi OTP 2 langkah**. Saat demo lokal, kode OTP dibaca di
**http://127.0.0.1:8025** (Mailpit bawaan Laragon), bukan di email sungguhan.

### Opsi B — Jalankan sendiri di lokal (5 menit)

```bash
cd web
composer install
copy .env.example .env      # Linux/macOS: cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve --host=0.0.0.0 --port=8765
```
Kebutuhan: PHP ≥ 8.2, Composer, Node.js ≥ 18, MySQL/MariaDB (Laragon).
Sudah diuji di database kosong: `migrate --seed` menghasilkan 4 user (1 admin), 4 trip, 4 kategori.

### Opsi C — Tonton video demo (±70 detik)

🎬 **https://github.com/Narendra-GTHBb/UKOMP_XII/releases/download/v1.0.0/Tripwise_Demo.mp4**

Alur yang direkam: katalog publik → detail trip → login admin → dashboard → pemesanan →
laporan pendapatan → pengguna → log aktivitas → login peserta 2 langkah → trip saya →
verifikasi e-tiket → e-tiket QR & pembayaran Midtrans di aplikasi Android.
Video ini kumpulan tangkapan layar asli aplikasi, bukan animasi hasil AI.

### Opsi D — Coba APK Android
Unduh di tab **Releases** repo ini (`app-release.apk`, sudah ditandatangani), atau build sendiri:
```bash
cd apk
.\gradlew.bat assembleDebug
```
Detail konfigurasi API ada di [`apk/README.md`](apk/README.md).

---

## 2. Peta fitur → lokasi kode

| Fitur yang dinilai | Lokasi kode | Bukti uji |
|---|---|---|
| Login OTP email (hash, kedaluwarsa 10 menit, maks 5 percobaan) | `web/app/Services/OtpService.php` | `web/tests/Feature/*Otp*` |
| NIK peserta terenkripsi + hanya dikirim termasking | `web/app/Models/TripRegistration.php`, `api/Http/Resources/TripRegistrationResource.php` | `NikEncryptionTest` |
| Anti-overbooking kuota | `web/app/Services/RegistrationService.php` | `QuotaTest` |
| Pembayaran Midtrans + verifikasi signature webhook | `web/app/Services/PaymentService.php` | `PaymentWebhookTest`, `PaymentSyncTest` |
| E-tiket QR bertanda tangan (HMAC) | `web/app/Services/TicketQrService.php` | `TicketQrTest` |
| Laporan pendapatan + ekspor CSV | `web/app/Http/Controllers/Admin/ReportController.php` | `AdminReportTest` |
| Log aktivitas admin | `web/app/Services/ActivityLogService.php` | `AdminActivityLogTest` |
| Keamanan: header + CSP, token 30 hari, akun nonaktif langsung dicabut, upload tanpa SVG | `web/app/Http/Middleware/`, `web/config/security.php` | `SecurityHeadersTest`, `InactiveAccountTest`, `ImageUploadSecurityTest` |
| QR e-tiket di aplikasi Android | `apk/app/src/main/java/com/basecamp/app/ui/components/QrCode.kt` | 15 unit test APK |
| WebView pembayaran yang di-hardening | `apk/.../ui/payment/PaymentScreen.kt` | diuji di emulator |

---

## 3. Hasil pengujian

| Uji | Hasil |
|---|---|
| Backend (`cd web; php artisan test`) | **213 test, 987 assertion — semua lulus** |
| Unit test APK (`cd apk; .\gradlew.bat testDebugUnitTest`) | **15 test lulus** |
| UAT manual (web + APK) | `web/docs/Laporan_UAT_Pengujian.md` |
| Alur logika & relasi database | `web/docs/ALUR_LOGIKA.md` |
| Checklist keamanan produksi | `web/docs/CHECKLIST_KEAMANAN_PRODUKSI.md` |

---

## 4. Keterbatasan yang saya akui (bukan tersembunyi)

1. **Midtrans memakai mode sandbox** (uang tidak nyata). Webhook otomatis butuh URL HTTPS publik, jadi saat demo lokal status pembayaran dicek lewat tombol **"Cek Status Pembayaran"** — mekanisme ini juga yang dipakai di aplikasi Android.
2. **Link live bersifat sementara** karena memakai Cloudflare Tunnel gratis; URL berubah bila dijalankan ulang.
3. **APK rilis** hanya bisa menghubungi API lewat **HTTPS** (HTTP hanya untuk build debug), jadi APK rilis disiapkan untuk demo lewat link di atas.
4. **Token login di APK** disimpan di penyimpanan aplikasi (backup dimatikan), belum memakai enkripsi perangkat.
5. Fitur **notifikasi push (FCM)** belum dikerjakan — berada di rencana tahap berikutnya.

---

## 5. Struktur folder

```
web/    → aplikasi web Laravel (admin, portal peserta, REST API)
apk/    → aplikasi Android (Kotlin + Jetpack Compose)
web/docs/ → dokumen pendukung (alur logika, UAT, keamanan, panduan demo)
README.md → ringkasan cepat instalasi
```
