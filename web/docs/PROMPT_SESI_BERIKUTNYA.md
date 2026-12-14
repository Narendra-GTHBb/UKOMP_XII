# Prompt Sesi Berikutnya — Tripwise (OpenTrip UKK)

> Berkas ini dibuat 13 Desember 2026 untuk melanjutkan pekerjaan di sesi baru.
> Cara pakai: buka sesi baru di folder `C:\laragon\www\opentrip_ukomp`, lalu tempel
> isi blok **"PROMPT SIAP TEMPEL"** di bawah ini.

---

## PROMPT SIAP TEMPEL

```
Lanjutkan pekerjaan Tripwise (Laravel 12 + Android Compose) di C:\laragon\www\opentrip_ukomp.

Baca dulu web/docs/HANDOFF_PERBAIKAN_P1_P2.md dan web/docs/PROMPT_SESI_BERIKUTNYA.md
di repo ini. Pekerjaan P1 (bersih-bersih kode mati + profil admin), P2 (activity log,
laporan pendapatan, refund massal), dan P3.1 (QR e-tiket versi web) SUDAH SELESAI dan
terverifikasi (179 test pass). Jangan mengulang atau menulis ulang pekerjaan itu.

Tugas saya sekarang: TAMBAHKAN QR E-TIKET DI APLIKASI ANDROID (apk/), karena versi web
sudah punya QR + halaman verifikasi publik.

Rincian yang saya inginkan:
1. APK menampilkan QR code pada e-tiket di layar detail pendaftaran
   (apk/app/src/main/java/com/basecamp/app/ui/booking/RegistrationDetailScreen.kt,
   bagian ticketVisible / "Lihat E-Tiket").
2. QR berisi URL verifikasi yang SAMA dengan versi web:
   <baseUrl-tanpa-/api/>/t/<kode>?sig=<hmac>
   Tanda tangan & URL tidak boleh dibuat ulang di Kotlin — ambil dari API supaya
   tidak ada duplikasi logika. Tambahkan field baru pada response detail pendaftaran
   (mis. "ticket_qr_url" atau "ticket_verify_url") di
   app/Http/Resources/TripRegistrationResource.php, lalu pakai di APK.
3. Untuk merender QR di Compose, gunakan ZXing (com.google.zxing:core) yang digambar
   manual ke Canvas — JANGAN pakai library yang butuh koneksi internet atau WebView.
4. Ikuti AGENTS.md: analisis dulu, beri rencana (file yang diubah + risiko + strategi
   test), TUNGGU persetujuan saya sebelum implementasi. Bahasa Indonesia.

Batasan penting:
- Jangan ubah logika pembayaran, kuota, atau enkripsi NIK.
- Jangan ubah versi Gradle/AGP/SDK. Root project ada di apk/ (pakai .\gradlew.bat).
- Verifikasi wajib: php artisan test (harus tetap 179+ pass), .\gradlew.bat assembleDebug
  sukses, dan screenshot e-tiket APK kalau memungkinkan.

Kalau menurutmu ada urutan yang lebih aman, jelaskan dulu sebelum coding.
```

---

## Kondisi Project Saat Ini (ringkasan)

| Area | Status |
|---|---|
| Web Admin (Laravel) | Lengkap + tambahan P1/P2 |
| Web User (Blade) | Lengkap (login OTP, daftar, bayar, e-tiket + QR) |
| REST API (Sanctum) | 26+ endpoint, sudah termasuk `ticket_verify_url`? **belum** |
| APK Android (Compose) | Fitur lengkap, **belum ada QR**, release masih unsigned |
| Test backend | **179 passed (870 assertions)** |
| Route web+api | 111 |

---

## Pekerjaan yang Tersisa (prioritas)

### 1. QR e-tiket di APK  ← tugas utama sesi berikutnya

Langkah yang saya sarankan (belum disetujui, perlu persetujuan user):

1. **Backend (kecil, aman)**
   - `app/Http/Resources/TripRegistrationResource.php`: tambahkan
     `'ticket_verify_url' => fn () => app(\App\Services\TicketQrService::class)->verificationUrl($this->resource)`
     (dikembalikan hanya jika `status === 'terdaftar'`, selain itu `null`).
   - Test baru: response API memuat `ticket_verify_url` yang valid + tidak memuat NIK.
2. **APK**
   - `data/remote/dto/Dtos.kt`: tambah `@SerializedName("ticket_verify_url") val ticketVerifyUrl: String?`
     pada DTO detail pendaftaran.
   - `ui/booking/RegistrationDetailScreen.kt`: di blok e-tiket, render QR dari
     `ticketVerifyUrl` memakai ZXing `QRCodeWriter` → `BitMatrix` → Compose `Canvas`
     (hitam-putih, tanpa background gambar).
   - `apk/app/build.gradle.kts`: tambah `implementation("com.google.zxing:core:3.5.3")`.
   - Tambahkan teks di bawah QR: "Tunjukkan QR ini ke koordinator di titik kumpul."
3. **Verifikasi**
   - `php artisan test` tetap hijau.
   - `cd apk; .\gradlew.bat assembleDebug` sukses → APK di `apk/app/build/outputs/apk/debug/`.
   - Jalankan emulator, buka detail pendaftaran yang lunas, cek QR terlihat.

### 2. Item lain yang belum selesai

| Item | Catatan |
|---|---|
| Push notification FCM | Fase 19 di `web/docs/OpenTrip_Task_Breakdown.md`; butuh Firebase project + google-services.json |
| Uji APK di HP fisik + signing release | Task 14.5; butuh keystore & jaringan nyata |
| Rapikan `web/resources/views/admin/users/index.blade.php` | Masih memakai class lama `stone-*` / `primary-500`, belum seragam Ocean Horizon |
| Sidebar "Pemesanan & Reservasi" terpotong ellipsis | Karena badge notifikasi; bisa dipendekkan jadi "Pemesanan" |
| `composer audit` masih 5 advisory | `guzzlehttp/guzzle`, `laravel/framework`, `laravel/pint`, `nesbot/carbon` (bawaan project) |
| 94 file session ter-commit di git | `web/storage/framework/sessions`; perlu `git rm -r --cached` + `.gitignore` (butuh persetujuan) |

---

## Hal Penting yang Sudah Diketahui (jangan diulang)

1. **`npm run build` wajib** setiap menambah class Tailwind baru di Blade. Pernah kejadian `lg:grid-cols-2` tidak ada di CSS build sehingga layout menumpuk.
2. **Login admin di browser headless gagal karena Cloudflare Turnstile.** Solusi: jalankan dev server dengan env proses `TURNSTILE_ENABLED=false` (jangan ubah `.env`):
   ```powershell
   cmd /c "set TURNSTILE_ENABLED=false&& php artisan serve --host=127.0.0.1 --port=8765"
   ```
3. **Tidak ada ekstensi PHP `gd`/`imagick`** di mesin ini → jangan pakai library QR yang butuh GD. Yang dipakai: `bacon/bacon-qr-code` (SVG, pure PHP).
4. **`PaymentService` dan `RegistrationService` sekarang menerima `ActivityLogService`** di constructor. Test yang membuat objek manual (`PaymentWebhookTest`, `PaymentSyncTest`) sudah disesuaikan — jangan dibalikkan.
5. **PowerShell, bukan bash:** argumen `@e1` gaya agent-browser harus dikutip (`"@e6"`), dan `tinker --execute="..."` jangan memakai tanda kutip ganda di dalam string.
6. **Akun demo:** admin `admin@opentrip.test` / `password123`; peserta `peserta@opentrip.test` (login OTP).
7. **Agent Drive** berisi salinan handoff: `/opentrip_ukomp/handoff/HANDOFF_PERBAIKAN_P1_P2.md`.

---

## Perintah Verifikasi Cepat

```powershell
cd C:\laragon\www\opentrip_ukomp\web
php artisan test                 # harus 179+ passed
npm run build                    # setelah ubah view/class Tailwind

cd ..\apk
.\gradlew.bat assembleDebug      # hasil: app/build/outputs/apk/debug/app-debug.apk
```

---

## Ringkasan Fitur yang Sudah Ada (untuk konteks)

**Web Admin:** dashboard, CRUD kategori/trip/batch/guide, galeri foto, pengumuman per trip,
pendaftar global & per trip (filter status/trip/refund, search, pagination), detail peserta
+ NIK terenkripsi, cetak manifest, export CSV, refund satuan & **massal**, pembatalan trip
otomatis menandai refund, **profil & ganti password admin**, **Log Aktivitas (audit trail 27 aksi)**,
**Laporan Pendapatan** (per trip, per periode, tren 6 bulan, export CSV), demo objek SQL.

**Web User:** login OTP, register, lupa password, katalog, detail trip, daftar peserta,
pembayaran Midtrans Snap, Trip Saya, **e-tiket + QR check-in**, profil, ganti password.

**APK:** splash/auto-login, login OTP, register, lupa password, Google Sign-In, Turnstile,
complete profile, katalog (search+filter+pull-refresh), detail trip, form pendaftaran,
pembayaran WebView Snap + cek status, Trip Saya, detail pendaftaran + e-tiket teks,
pengumuman, profil.

**Publik baru:** `GET /t/{code}?sig=<hmac>` — halaman verifikasi tiket hasil pindai QR
(tanpa login, tanpa NIK/HP peserta).
