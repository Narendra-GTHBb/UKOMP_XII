# Handoff — Perbaikan P1 & P2 (Tripwise Web Admin)

> Dokumen ini merangkum pekerjaan perbaikan yang sudah selesai beserta cara memverifikasinya.
> Tanggal: 13 Desember 2026. Lingkup: **Web Admin** (`web/`) — APK tidak diubah.

---

## Status Ringkas

| Item | Pekerjaan | Status |
|---|---|---|
| P1.1 | Bersih-bersih sisa kode Basecamp (14 file) | ✅ Selesai |
| P1.2 | Halaman Profil & Ganti Password Admin | ✅ Selesai |
| P2.3 | Audit trail (ActivityLog) + halaman Log Aktivitas | ✅ Selesai |
| P2.4 | Laporan pendapatan per trip / periode + export CSV | ✅ Selesai |
| P2.5 | Aksi massal "Tandai Sudah Refund" | ✅ Selesai |
| P3.1 | QR e-tiket + halaman verifikasi publik (Web) | ✅ Selesai |
| P3.2 | QR e-tiket di APK Android (ZXing) | ✅ Selesai |
| P3.4 | Keystore + APK release bertanda tangan | ✅ Selesai |
| P3.5 | Uji APK: debug fungsional via IPv4 + release instalasi & tanda tangan | ✅ Selesai |
| P3.6 | Perbaikan kendala: mailer OTP, data demo, queue, git hygiene, dependency, bulk cek pembayaran | ✅ Selesai |
| P3.3 | Polesan web admin: halaman Kelola Pengguna + label sidebar + fix overflow layout | ✅ Selesai |

**Metrik:** test backend **137 → 213** (986 assertions), route **103 → 112**, unit test APK **15** (7 di antaranya baru).
Semua perubahan **belum di-commit** (sesuai aturan project: jangan commit otomatis).

---

## 1. P1.1 — Kode mati Basecamp dihapus

Dihapus (semua ter-track git, jadi bisa dikembalikan dengan `git checkout -- <path>`):

- Controller: `app/Http/Controllers/AdminController.php`, `UserController.php`, `Auth/LoginController.php`, `Auth/RegisterController.php`, `Auth/LogoutController.php`
- Factory: `database/factories/BookingFactory.php`, `EquipmentFactory.php`
- Seeder: `database/seeders/EquipmentSeeder.php` (memanggil `App\Models\Equipment` yang tidak ada)
- View: `admin/bookings`, `admin/booking-detail`, `admin/equipments`, `admin/equipment-form`
- Komponen: `booking-card`, `qr-display` (domain sewa lapangan futsal)

Dibiarkan (bukan sisa Basecamp, masih bisa dipakai ulang): `card`, `data-table`, `icon`, `modal`, `nav-link`, `sidebar-item`, `stat-card`, `page-header`, `alert`, dll.

**Efek samping positif:** CSS hasil build turun dari 114 KB → ~102 KB karena class Basecamp yang tak terpakai hilang.

---

## 2. P1.2 — Profil & Ganti Password Admin

- File baru: `app/Http/Controllers/Admin/ProfileController.php`, `resources/views/admin/profile.blade.php`, `tests/Feature/AdminProfileTest.php`
- Route: `GET /admin/profile` (`admin.profile`), `PUT /admin/profile` (`admin.profile.update`), `PUT /admin/profile/password` (`admin.profile.password`)
- Sidebar: blok profil di footer (desktop + drawer mobile) kini bisa diklik menuju halaman profil.
- Aturan: **email tidak dapat diubah** (identitas login); ganti password wajib password lama, minimal 8 karakter dengan huruf besar/kecil + angka + simbol, dan menolak password yang sama dengan sebelumnya. Session diregenerasi setelah password berubah.

---

## 3. P2.3 — Audit trail

- File baru: `app/Services/ActivityLogService.php`, `app/Http/Controllers/Admin/ActivityLogController.php`, `resources/views/admin/activity/index.blade.php`, `tests/Feature/AdminActivityLogTest.php`
- Route: `GET /admin/activity` (`admin.activity.index`), menu sidebar **Log Aktivitas** (ikon `history`).
- 27 jenis aksi terdaftar di `ActivityLogService::ACTIONS`. Titik pencatatan:
  - `Admin\AuthController` → login sukses, logout
  - `Admin\ProfileController` → ubah profil, ganti password
  - `Admin\TripController` → create/update/status/delete/duplicate + galeri
  - `Admin\CategoryController`, `Admin\AnnouncementController`, `Admin\TourGuideController`, `Admin\UserController`
  - `Admin\RegistrationController` → pendaftaran manual, update peserta, refund (single & massal)
  - `Services\PaymentService` → lunas, pembayaran terlambat dipulihkan, perlu refund, kedaluwarsa
  - `Services\RegistrationService` → pembatalan oleh peserta
- **Anti-gagal:** kegagalan menulis log ditangkap dan hanya masuk `storage/logs/laravel.log`; aksi bisnis tidak pernah batal (ada test khusus).
- **Privasi:** NIK dan data sensitif tidak pernah ditulis ke deskripsi log.
- Halaman: kartu total hari ini/total, filter jenis aksi + pencarian + rentang tanggal, pagination 25/halaman, empty state.

---

## 4. P2.4 — Laporan Pendapatan

- File baru: `app/Http/Controllers/Admin/ReportController.php`, `resources/views/admin/reports/index.blade.php`, `tests/Feature/AdminReportTest.php`
- Route: `GET /admin/reports` (`admin.reports.index`), `GET /admin/reports/export` (`admin.reports.export`), menu sidebar **Laporan Pendapatan** (ikon `monitoring`).
- Rumus:
  - Kotor = `SUM(amount)` pendaftaran `terdaftar` dengan `paid_at` di rentang
  - Refund = `SUM(amount)` dengan `refund_status = sudah_refund` dan `refunded_at` di rentang
  - Bersih = kotor − refund (tidak pernah negatif); Okupansi = `pax_count` / kuota
  - Status `menunggu_bayar` / `dibatalkan` / `kadaluarsa` **tidak** dihitung
- Filter: preset Bulan Ini / Bulan Lalu / Tahun Ini, rentang manual (otomatis ditukar bila terbalik), per paket trip.
- CSV: BOM UTF-8 (aman di Excel) + escape formula injection (`=`, `+`, `-`, `@`).
- Tren 6 bulan dikelompokkan **di PHP** (bukan `DATE_FORMAT`) agar portabel MySQL & SQLite.

---

## 5. P2.5 — Refund massal

- Route: `POST /admin/registrations/bulk-refund` (`admin.registrations.bulk-refund`)
- Method: `RegistrationController::bulkMarkRefunded()`
- Hanya baris `refund_status = perlu_refund` yang diproses; `refunded_at` lama tidak ditimpa.
- UI: checkbox per baris + pilih semua, bar aksi massal (muncul saat ada yang dipilih), konfirmasi sebelum kirim, filter baru `?refund_status=perlu_refund|sudah_refund`.
- Dicatat ke Log Aktivitas sebagai satu entri ringkasan (jumlah, total Rp, contoh 5 kode).

---

## 6. P3.1 — QR e-tiket + verifikasi publik

- Dependensi baru: `bacon/bacon-qr-code: ^3.1` (pure PHP, output SVG — tidak butuh ekstensi GD/Imagick yang tidak tersedia di mesin ini).
- File baru:
  - `app/Services/TicketQrService.php` — `signature()`, `verificationUrl()`, `isValidSignature()`, `svg()`, `svgForRegistration()`
  - `app/Http/Controllers/PublicTicketController.php` — halaman verifikasi publik
  - `resources/views/public/ticket-verify.blade.php` — tampilan hasil pindai (mobile-first)
  - `tests/Feature/TicketQrTest.php` — 10 test
- Route publik: `GET /t/{code}?sig=...` (`tickets.verify`, throttle 60/menit).
- **Cara kerja**: QR berisi URL `/t/<kode>?sig=<HMAC>`; tanda tangan = `hash_hmac('sha256', 'ticket|<kode>', APP_KEY)` dipotong 24 karakter. Validasi memakai `hash_equals` (waktu-konstan). Tanpa tanda tangan sah → 404, sehingga kode tiket tidak bisa dienumerasi.
- **Status yang ditampilkan**: hijau "Tiket Valid" (terdaftar), kuning "Belum Lunas" (menunggu_bayar), merah "Tiket Dibatalkan", abu "Tiket Kedaluwarsa".
- **Privasi**: halaman verifikasi **tidak** menampilkan NIK, kontak darurat, maupun nomor HP peserta (ada test khusus yang memastikannya). Yang tampil: kode, nama peserta utama, jumlah pax, paket trip, jadwal, titik kumpul, dan kontak koordinator lapangan.
- Titik pemasangan QR: `resources/views/user/ticket.blade.php` (kartu "QR check-in peserta") dan `resources/views/admin/registrations/show.blade.php` (blok "QR Verifikasi Tiket" + tautan buka halaman verifikasi).

**Catatan:** `composer audit` melaporkan advisory pada `guzzlehttp/guzzle`, `laravel/framework`, `laravel/pint`, dan `nesbot/carbon` — semuanya dependensi bawaan project (bukan dari bacon-qr-code) dan belum ditindaklanjuti.

---

## 7. P3.2 — QR e-tiket di APK Android

- Dependensi baru: `com.google.zxing:core:3.5.3` lewat **version catalog** (`gradle/libs.versions.toml` → `zxing-core`), bukan string mentah di `build.gradle.kts`. Versi Gradle/AGP/SDK tidak diubah.
- Backend: `TripRegistrationResource` kini mengirim dua field (hanya saat `status = terdaftar`, selain itu `null`):
  - `ticket_verify_url` — URL absolut memakai `APP_URL` (untuk web/produksi)
  - `ticket_verify_path` — path relatif `/t/<kode>?sig=<hmac>`
- APK memakai **`ticket_verify_path` + host API aktif** (`BuildConfig.API_BASE_URL`), sehingga QR tetap terbuka di emulator (`10.0.2.2`), HP fisik (IP LAN), maupun produksi (HTTPS). Tanda tangan tetap 100% dari server — **tidak ada HMAC di Kotlin**.
- File baru/diubah di APK:
  - `app/src/main/java/com/basecamp/app/util/TicketLink.kt` — `apiRoot()` + `absoluteUrl()` (fungsi murni)
  - `app/src/test/java/com/basecamp/app/util/TicketLinkTest.kt` — 7 unit test
  - `app/src/main/java/com/basecamp/app/ui/components/QrCode.kt` — `TicketQrCode` (ZXing → `BitMatrix` → Compose `Canvas`, hitam-putih, quiet zone 2 modul, tanpa internet/WebView) + `buildQrMatrix()`
  - `data/remote/dto/Dtos.kt` — `ticketVerifyUrl`, `ticketVerifyPath`
  - `ui/booking/RegistrationDetailScreen.kt` — QR 200.dp di blok e-tiket + caption; fallback teks bila URL kosong
- Test backend baru (3): field ada & tanda tangan valid saat lunas, `null` saat belum bayar, response tidak memuat NIK penuh.

### Cara build APK yang benar (penting)

```powershell
cd C:\laragon\www\opentrip_ukomp\apk
$env:JAVA_HOME="C:\Program Files\Android\Android Studio\jbr"   # JDK 21
.\gradlew.bat testDebugUnitTest
.\gradlew.bat assembleDebug
```

**JDK default mesin ini adalah JDK 24 dan itu membuat task unit test gagal** dengan error `Could not create task ':app:testDebugUnitTest' ... Type T not present`. Pakai `JAVA_HOME` ke JBR (JDK 21) seperti di atas; `assembleDebug` sendiri tetap jalan di JDK 24, tapi lebih aman pakai JDK 21 untuk keduanya.

---

## 8. P3.3 — Polesan konsistensi web admin

- `resources/views/admin/users/index.blade.php` ditulis ulang memakai token Ocean Horizon (`bg-surface-container-lowest`, `border-outline-variant/20`, `text-on-surface-variant`, `rounded-2xl`, `shadow-xs`). Struktur data, filter, dan aksi **tidak berubah** (hanya tampilan). Tambahan: header + kartu "Total Akun", avatar inisial, empty state, dan tombol aksi berikon.
- Nama/email/HP panjang kini dipotong `truncate` + `title` (tooltip), sehingga tabel tidak melebar walau ada data nama sangat panjang.
- `layouts/admin.blade.php`: label sidebar **"Pemesanan & Reservasi" → "Pemesanan"** (sebelumnya terpotong ellipsis karena badge notifikasi).
- **Temuan penting (bug layout lama):** tabel lebar di halaman admin membuat **seluruh halaman melebar** di layar HP (`document.scrollWidth` 1311px pada viewport 420px). Penyebabnya wrapper konten admin tidak punya `min-w-0`. Ditambahkan `min-w-0` pada `<div class="flex-1 min-w-0 md:pl-64 ...">` di `layouts/admin.blade.php`.
  Hasil pengukuran setelah perbaikan (viewport 420px): `/admin/users`, `/admin/registrations`, `/admin/reports` semuanya `scrollWidth = 420` (sebelumnya 1311 / 990 / 420), dan tabel kini di-scroll di dalam kartunya sendiri.

**Catatan data demo:** ada satu akun dengan nama `Tester OpenTrip3201019999990001081299887766Tester` dan kolom HP berisi teks `Keluarga Tester`. Itu data uji manual lama, bukan bug layout — perlu diputuskan apakah dibersihkan sebelum demo UKK.

---

## 10. Uji APK (P3.5)

### Debug APK — fungsional penuh (SUDAH diuji)

Diuji di emulator `Pixel_9a` dengan server lokal + Mailpit: login password+OTP → katalog → Tab **Trip Saya** → **Detail Reservasi** → **Lihat E-Tiket** → **QR tampil utuh** → URL QR dibuka di emulator → halaman **"Tiket Valid"**. Screenshot: `shots/apk-ticket-qr.png`, `shots/apk-ticket-verify.png`.

### Release APK — instalasi & tanda tangan (SUDAH diuji)

| Pemeriksaan | Hasil |
|---|---|
| Install release di atas debug | **Gagal sesuai dugaan** `INSTALL_FAILED_UPDATE_INCOMPATIBLE` (bukti signature release berbeda dari debug) |
| Install release setelah uninstall | **Success** |
| Signature di perangkat | `signatures=... version:2` |
| Flag aplikasi | **tidak** `DEBUGGABLE` (benar untuk release) |
| Launch aplikasi | Terbuka normal, layar login tampil, **0 crash** di logcat, proses hidup |
| minSdk / targetSdk | 24 / 36 |

Screenshot: `shots/apk-release-launch.png`.

### Konfigurasi jaringan saat ini (IPv4)

`apk/local.properties` → `opentrip.api.baseUrl=http://192.168.1.14:8765/api/` (IP LAN mesin per 13 Des 2026).
Server harus jalan dengan `--host=0.0.0.0`. Kalau IP mesin berubah (pindah Wi-Fi), ubah baris itu lalu `assembleDebug` ulang.

### Debug APK lewat IPv4 — fungsional penuh (SUDAH diuji)

| Langkah | Hasil |
|---|---|
| Emulator membuka `http://192.168.1.14:8765/api/trips` | JSON `{"success":true,...}` tampil → IPv4 terjangkau |
| Aplikasi login (password + OTP) | Server menerima `/api/auth/login` lalu `/api/auth/otp/verify` dari perangkat |
| Setelah OTP | Katalog tampil ("Pagi, Rina" + daftar trip), tanpa error koneksi |

Screenshot: `shots/apk-lan-check.png` (JSON di emulator), `shots/apk-ipv4-login.png` (katalog setelah login).

### Keystore & release (P3.4)

- File: `apk/keystore/tripwise-release.jks` · alias `tripwise` · PKCS12 · RSA 2048 · berlaku s/d **30 Apr 2054**
- Sertifikat SHA-256 (setelah rotasi): `DE:C7:36:1E:16:DA:EA:34:56:AA:B5:2B:E2:EB:26:DC:54:C6:81:00:B9:83:DA:52:FA:71:E0:4B:A2:22:E4:F1`
- Password & petunjuk: `apk/keystore/CREDENTIALS.txt` — **jangan dicetak/di-commit** (folder `apk/keystore/` sudah di-`.gitignore`)
- **Rotasi:** keystore pertama (23:02) dihapus dan dibuat ulang karena password-nya tanpa sengaja tercetak di log terminal. Belum pernah didistribusikan, jadi aman.
- Artefak: `apk/app/build/outputs/apk/release/app-release.apk` (**16 MB**, bertanda tangan)
- Hash — release: `DC5C058108D1FF4C5E13BC1CB9EEF9A4B8D6734BDCE5566AE6262BE7929867C0` · debug: `E4DC3DFAE2CCB5542B0D21E7485B4231311CD8DD59473A50ED08AEE4BA1D929D`

### Belum diuji (butuh HTTPS nyata)

Uji fungsional **release** (login/daftar/bayar/QR) belum bisa dilakukan karena `opentrip.api.baseUrl.release` masih `https://domain-anda.example/api/`.

**Prasyarat untuk melanjutkan:**
1. Domain HTTPS yang mengarah ke server Laravel, **atau**
2. Tunnel HTTPS. Catatan: `ngrok` ada di `C:\laragon\bin\ngrok\ngrok.exe` (v3.35.0) tapi **belum punya authtoken** (`ngrok config check` → config tidak ada). ngrok v3 wajib akun + authtoken.

Langkah setelah HTTPS tersedia:
```powershell
# 1. set domain di apk/local.properties
opentrip.api.baseUrl.release=https://domain-anda.example/api/
# 2. build + install
cd apk; $env:JAVA_HOME="C:\Program Files\Android\Android Studio\jbr"
.\gradlew.bat assembleRelease
adb install -r app\build\outputs\apk\release\app-release.apk
# 3. uji manual: login OTP -> Trip Saya -> Detail -> Lihat E-Tiket (QR)
```

---

## 11. P3.6 — Perbaikan kendala yang ditemukan saat audit

### a. Email OTP (BLOCKER) — diperbaiki

`POST /api/auth/login` sebelumnya gagal 422 "Kode OTP gagal dikirim" karena sandi aplikasi Gmail di `.env` tidak valid lagi.

- `.env` sekarang memakai **Mailpit** bawaan Laragon: `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`, `MAIL_ENCRYPTION=null`, tanpa autentikasi, `MAIL_FROM_ADDRESS=no-reply@tripwise.test`.
- Verifikasi: login → 202, OTP masuk Mailpit (`http://127.0.0.1:8025`), `POST /api/auth/otp/verify` → 200 + token + user.
- `.env.example` dan `README.md` ikut diperbarui (Mailpit sebagai opsi utama, Gmail sebagai opsi kedua).
- **Penting:** sandi aplikasi Gmail lama sempat tercetak di log terminal → **wajib dicabut/dibuat ulang** di akun Google bila ingin memakai Gmail lagi. Nilainya sudah dihapus dari `.env`.

### b. Webhook Midtrans di localhost — dimitigasi

Fitur baru: **aksi massal "Cek Status Pembayaran"** di `/admin/registrations`.

- Route `POST /admin/registrations/bulk-sync` (`admin.registrations.bulk-sync`).
- Hanya memproses pendaftaran berstatus `menunggu_bayar`, memanggil `PaymentService::syncStatus()` per baris, lalu mencatat `registration.paid` ke log aktivitas bila ada yang lunas.
- Tombol ada di bar aksi massal (bersama tombol refund); memakai `formaction` sehingga satu form melayani dua aksi.
- 7 test baru di `tests/Feature/AdminBulkSyncTest.php`.

### c. Data demo & konfigurasi

- Akun rusak (`Tester OpenTrip320101…`, HP `Keluarga Tester`) dihapus beserta OTP-nya → user demo tinggal 10.
- `QUEUE_CONNECTION=database` → **`sync`** (tidak ada job/queue yang dipakai, jadi tidak perlu worker).
- Tabel `activity_logs` dikosongkan agar demo mulai bersih.

### d. Kebersihan git

- `web/.gitignore` ditambah pola runtime: session, cache views, `logs/*.log`.
- 94 file session dikeluarkan dari tracking (`git rm -r --cached`), file di disk tetap ada → `git ls-files web/storage/framework/sessions` = 0.

### e. Dependency & advisory Composer

| Paket | Sebelum | Sesudah |
|---|---|---|
| laravel/framework | v12.74.0 | **v12.77.0** |
| guzzlehttp/guzzle | 7.17.0 | **7.18.0** |
| nesbot/carbon | 3.15.1 | **3.15.2** |
| laravel/pint | v1.29.3 | v1.30.4 |

- Advisory turun dari **5 → 1**. Semua test tetap hijau setelah upgrade (182 → 189).
- **Sisa 1 advisory di `laravel/pint`** (dev-only, arbitrary file write). Tidak bisa diperbaiki: perbaikannya butuh `pint >= 1.32.2` yang mensyaratkan **PHP >= 8.3**, sedangkan project di PHP 8.2.27. Risiko rendah karena pint hanya dijalankan manual oleh developer, tidak ikut ke produksi.

---

## 12. Audit Keamanan (P1–P6)

Audit menyeluruh web admin + APK user. Rincian deployment ada di `CHECKLIST_KEAMANAN_PRODUKSI.md`.

### Sudah kuat sejak awal (terverifikasi di kode)
- NIK terenkripsi di DB (`eyJpdiI6...`, 228 char) dan hanya dikirim sebagai `nik_masked` lewat API.
- Webhook Midtrans: signature SHA-512 + `hash_equals`; signature gagal → verifikasi ulang ke Status API, payload pemanggil tidak pernah dipercaya.
- IDOR: 6 method portal user cek `user_id !== Auth::id()`; API `index` discope `where('user_id', ...)`.
- SQL injection: hanya `selectRaw` statis + binding `?` + cast `(int)`. Tidak ada input user masuk string SQL.
- XSS: hanya 2 `{!! !!}` di seluruh view, keduanya SVG QR buatan server.
- OTP: `Hash::make`, expiry 10 menit, maks 5 percobaan, dihapus setelah dipakai.
- Rate limit: OTP 5/menit + 30/jam, login APK 5/menit + 50/jam, login admin 5/60s per IP+email, verifikasi tiket 60/menit.
- Turnstile fail-closed; password policy `min(8)+mixedCase+numbers+symbols`; ganti password mencabut semua token.

### Yang diperbaiki

| # | Temuan | Perbaikan |
|---|---|---|
| P1 | Tidak ada security header | `app/Http/Middleware/SecurityHeaders.php` + `config/security.php`: X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, CSP (allowlist Midtrans/Turnstile/Google Fonts/jsDelivr), HSTS hanya saat HTTPS |
| P2 | `SANCTUM_TOKEN_EXPIRATION=null`; akun nonaktif tetap punya akses | Token 30 hari; middleware `account.active` di grup API, portal user, dan admin (token & session dicabut saat `is_active=false`) |
| P3 | Unggahan menerima SVG (vektor stored XSS) | `mimes:jpg,jpeg,png,webp` pada 7 aturan validasi cover & galeri |
| P4 | WebView APK longgar | `allowFileAccess=false`, `allowContentAccess=false`, geolocation off; jembatan `Android.onResult` hanya menerima host `app*.midtrans.com` |
| P5 | CORS default `*` | `config/cors.php` dibatasi ke `APP_URL` / `CORS_ALLOWED_ORIGINS`, cookie lintas origin dimatikan |
| P6 | Belum ada panduan produksi | `web/docs/CHECKLIST_KEAMANAN_PRODUKSI.md` |

### Catatan saat mengeksekusi
- PowerShell `Get-Content | Set-Content -Encoding UTF8` sempat merusak emoji di komentar `routes/web.php` & `routes/api.php` (5 + 2 baris). Sudah diperbaiki dengan penulisan lewat PHP (tanpa BOM, UTF-8 asli). **Jangan pakai pola itu lagi untuk file non-ASCII.**
- CSP tetap memuat `'unsafe-inline'` pada `script-src` karena halaman admin memakai blok `<script>` inline. Tahap lanjut: migrasi ke CSP nonce.
- Token APK masih disimpan plaintext di DataStore; `allowBackup=false` + aturan `data_extraction_rules` sudah mengecualikan `datastore/`.

### Bukti uji
- Test keamanan baru: `SecurityHeadersTest` (10), `InactiveAccountTest` (5), `ImageUploadSecurityTest` (4), `CorsPolicyTest` (4).
- Total suite: **189 → 213 test** (986 assertions), route tetap 112.
- Verifikasi browser: header muncul di `/`, `/admin/login`, `/admin/dashboard`; halaman verifikasi tiket (Tailwind CDN + Google Fonts) tetap tampil normal tanpa console error.
- APK rilis dibangun ulang: `BUILD SUCCESSFUL`, `allowBackup=false`, `usesCleartextTraffic=false`, cert SHA-256 `DE:C7:36:1E:...`, SHA-256 APK `82B36C7AC11F3D63...`.

### Uji emulator setelah hardening WebView (14 Des 2026)
Skenario penuh di `Pixel_9a` dengan APK debug (HTTP LAN `192.168.40.53:8765`):
1. Login `peserta@opentrip.test` → OTP dibaca dari Mailpit → berhasil masuk.
2. Trip Saya → tab **Menunggu** → detail `OT-UJI-SNAP01` → **Bayar Sekarang** → pilih QRIS → **Bayar Rp 450.000**.
3. Halaman **Midtrans Snap tampil penuh** di WebView yang sudah di-hardening (GoPay, order ID, tombol *Pay now*, ribbon TEST). Tidak ada crash.
4. Tombol **Cek Status Pembayaran** memicu `POST /api/registrations/{id}/check-payment` → status tetap diverifikasi server, bukan dari jembatan JS.

Catatan log WebView: ada pesan CSP dari **halaman Snap sendiri** (`app.sandbox.midtrans.com/snap/v4/popup`) yang memblokir inline script miliknya. Itu berasal dari Midtrans, bukan dari `SecurityHeaders` aplikasi (CSP tidak merambat ke iframe), dan tidak menggagalkan render.

Data uji dibersihkan: registrasi `OT-UJI-SNAP01` + 1 transaksinya dihapus → kembali 15 pendaftaran. `turnstile.siteKey` di `apk/local.properties` sudah diaktifkan lagi.

---

## Cara Verifikasi

```powershell
cd web
php artisan test                        # harus 169 passed (842 assertions)
npm run build                           # wajib setelah mengubah class Tailwind
php artisan serve --host=127.0.0.1 --port=8765
```

Halaman yang bisa dicek manual (login `admin@opentrip.test` / `password123`, akun demo):

1. `/admin/profile` — ubah nama/HP, ganti password (uji dengan password salah → pesan error).
2. `/admin/activity` — filter jenis aksi, cari, rentang tanggal.
3. `/admin/reports` — preset periode, filter trip, tombol Export CSV.
4. `/admin/registrations?refund_status=perlu_refund` — pilih beberapa baris → "Tandai Sudah Refund".
5. QR e-tiket (web): buka detail pendaftaran admin → blok "QR Verifikasi Tiket" → klik "Buka halaman verifikasi", atau pindai QR pada e-tiket peserta.
6. QR e-tiket (APK): login peserta → tab **Trip Saya** → pilih reservasi **Lunas** → **Detail Reservasi** → **Lihat E-Tiket** → QR muncul di dalam kartu e-tiket.

Screenshot bukti ada di `shots/`: `admin-profile-2.png`, `admin-activity.png`, `admin-reports-2.png`, `admin-bulk-refund.png`, `ticket-web-qr.png`, `ticket-verify.png`, `apk-ticket-qr.png` (QR di APK), `apk-ticket-verify.png` (halaman verifikasi terbuka dari emulator).

---

## Catatan Penting untuk Sesi Berikutnya

1. **`npm run build` wajib** setiap menambah class Tailwind baru. Saat P1.2, `lg:grid-cols-2` belum ada di CSS build sehingga layout sempat menumpuk.
2. **Uji browser headless + Turnstile:** login admin gagal karena CAPTCHA. Solusi yang dipakai: jalankan dev server dengan environment variable proses `TURNSTILE_ENABLED=false` (`.env` tidak diubah).
3. **Temuan repo (belum diperbaiki):** 94 file session ter-commit di `web/storage/framework/sessions`. Sebaiknya di-`.gitignore`-kan dan dikeluarkan dengan `git rm -r --cached web/storage/framework/sessions` — perlu persetujuan pemilik repo.
4. **Test yang menyentuh service:** `PaymentService` dan `RegistrationService` sekarang menerima `ActivityLogService` di constructor. Test yang membuat objek manual (`PaymentWebhookTest`, `PaymentSyncTest`) sudah disesuaikan.
5. **Data demo sudah dikembalikan** ke kondisi awal (kategori 4, tanpa baris `refund_status`, tabel `activity_logs` kosong).
6. **Uji APK di emulator (resep yang sudah terbukti):**
   - AVD tersedia: `Pixel_9a`. Jalankan: `emulator -avd Pixel_9a -no-snapshot-save -no-audio -no-boot-anim -gpu swiftshader_indirect`
   - Login butuh OTP. Mailpit Laragon aktif di port **1025** (SMTP) dan **8025** (API/UI). Jalankan server dengan `MAIL_MAILER=smtp MAIL_HOST=127.0.0.1 MAIL_PORT=1025`, lalu baca OTP dari `http://127.0.0.1:8025/api/v1/messages`.
   - CAPTCHA Turnstile di APK menghalangi login otomatis. Untuk uji lokal: backup `apk/local.properties`, hapus baris `turnstile.siteKey=`, build, uji, lalu **kembalikan file-nya** dan rebuild.
   - Build uji untuk emulator: `-Popentrip.api.baseUrl=http://10.0.2.2:8765/api/` (jangan ubah `local.properties` permanen).
   - Screenshot: `adb shell screencap -p /sdcard/x.png` lalu `adb pull` — **jangan** `adb exec-out screencap > file` di PowerShell (biner rusak).
   - Navigasi UI tanpa mata: `adb shell uiautomator dump /sdcard/ui.xml` → `adb shell cat`, lalu hitung koordinat tengah dari `bounds`. Dump ulang setiap kali keyboard muncul/tutup karena posisi bergeser.

---

## Sisa Pekerjaan (P3 — opsional)

| Item | Catatan |
|---|---|
| Push notification FCM | Fase 19 di `OpenTrip_Task_Breakdown.md`; butuh Firebase project + service account |
| Uji fungsional APK **release** | Butuh domain HTTPS (atau ngrok authtoken). Instalasi + launch + signature sudah terbukti |
| Uji APK di HP fisik | Butuh perangkat nyata di jaringan yang sama |
| (temuan) data demo akun "Tester OpenTrip..." | Nama & HP tampak hasil uji manual; putuskan apakah dibersihkan sebelum demo |
