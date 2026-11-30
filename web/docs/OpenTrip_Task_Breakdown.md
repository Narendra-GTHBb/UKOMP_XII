# OpenTrip — Development Task Breakdown

> **Project:** OpenTrip — Sistem Pendaftaran & Pembayaran Open Trip
> **Rujukan:** `OpenTrip_PRD.md` (data, status, route) dan `OpenTrip_UI_Guideline.md` (tampilan)
> **Menggantikan:** `Basecamp_Task_Breakdown.md` dan `Basecamp_Architecture_Update.md`

---

## Legend

| Simbol | Arti |
|---|---|
| 🔴 | Critical path, memblokir task setelahnya |
| ⚠️ | Perlu ketelitian ekstra |
| 💡 | Nice to have, boleh ditunda |
| ♻️ | Sudah ada dari pekerjaan sebelumnya (Kiro); **verifikasi dan sesuaikan**, jangan tulis ulang |

**Kesulitan:** `Easy` · `Medium` · `Hard`

---

## Aturan Kerja (berlaku untuk semua task)

1. **Jangan hapus** `apk/`, `app/Http/Controllers/Api/*`, Sanctum, route `/api/*`. Itu aset Tahap 2.
2. **Logika bisnis di Service class** (`OtpService`, `TripService`, `RegistrationService`, `PaymentService`). Controller tipis.
3. Peninggalan Basecamp (`equipments`, `deposit`, `booking_returns`, serah-terima) **diganti** sesuai PRD OpenTrip, bukan dibiarkan berdampingan.
4. Login User = OTP email. Login Admin = email + password di `/admin/login`.
5. Bayar penuh sekali. Satu pendaftaran = satu peserta.
6. **Tidak ada upload foto KTP/KK.** NIK diketik peserta dan disimpan terenkripsi.
7. **Respons OTP selalu seragam**, apa pun status emailnya. Jangan membocorkan apakah email terdaftar, nonaktif, atau milik admin.
8. Pembayaran `settlement` yang terlambat tidak boleh dibuang (lihat 7.10).

---

## Ringkasan

### Tahap 1 — Web Admin + Android User + REST API (semester ini)

| Fase | Task | Jam |
|---|---|---|
| 1 — Penyesuaian Fondasi | 6 | ~4h |
| 2 — Autentikasi (OTP + Admin) | 8 | ~8h |
| 3 — Database & Model | 8 | ~5h |
| 4 — Admin: Kategori & Paket Trip | 7 | ~8h |
| 5 — Web Publik: Katalog & Detail Trip (read-only) | 3 | ~3h |
| 6 — REST API Layer | 8 | ~8h |
| 7 — Pendaftaran & Kuota (via API) | 7 | ~7h |
| 8 — Pembayaran Midtrans (via API) | 10 | ~11h |
| 9 — Admin: Peserta & Status Trip | 7 | ~8h |
| 10 — Koordinasi (Info, WhatsApp, Pengumuman via API) | 5 | ~4h |
| 11 — Android App | 10 | ~18h |
| 12 — Dashboard, Laporan | 4 | ~4h |
| 13 — UI Polish (Admin + Android) | 5 | ~6h |
| 14 — Testing | 6 | ~7h |
| 15 — Persiapan UKK | 6 | ~5h |
| **Total Tahap 1** | **100** | **~106h** |

### Tahap 2 — Web Admin + Web User Blade Lengkap (semester depan)

| Fase | Task | Jam |
|---|---|---|
| 16 — Web User: Login OTP & Autentikasi (Blade) | 4 | ~5h |
| 17 — Web User: Pendaftaran & Pembayaran (Blade) | 6 | ~6h |
| 18 — Web User: Riwayat, Koordinasi & Profil (Blade) | 4 | ~4h |
| 19 — Push Notification 💡 | 2 | ~4h |
| 20 — Testing & UKK Tahap 2 | 4 | ~5h |
| **Total Tahap 2** | **20** | **~24–28h** |

---

# TAHAP 1 — Web Admin + Android User + REST API

## Fase 1 — Penyesuaian Fondasi

> Tujuan: proyek `web/` siap untuk domain OpenTrip. Karena proyek sudah berjalan, banyak task di sini berupa verifikasi.

- [x] **1.1 ♻️ Verifikasi project Laravel 12 jalan** 🔴 — `Easy`, 20 menit
- [x] **1.2 Ubah identitas aplikasi** 🔴 — `APP_NAME=OpenTrip`, `APP_TIMEZONE=Asia/Jakarta`, locale `id`. `Easy`, 20 menit
- [x] **1.3 Konfigurasi SMTP** 🔴 ⚠️ — Mailtrap untuk development; siapkan Gmail SMTP (app password) untuk demo. Kirim email uji. `Medium`, 60 menit
- [x] **1.4 Konfigurasi Tailwind + token warna baru** 🔴 — Desain Ocean Horizon SaaS di blok `@theme` (Tailwind v4). `Medium`, 60 menit
- [x] **1.5 Setup storage** 🔴 — `storage:link`; folder foto sampul trip di disk publik. Tidak perlu disk privat KTP. `Easy`, 20 menit
- [x] **1.6 Audit sisa Basecamp** — Sisa Basecamp dibersihkan dan diganti total ke domain OpenTrip. `Easy`, 30 menit

## Fase 2 — Autentikasi

> Tujuan: user login OTP email; admin login password.

- [x] **2.1 Migration kolom `users`** 🔴 — `password` nullable, `role`, `is_active`, `phone`. `Easy`, 20 menit
- [x] **2.2 Migration + model `otp_codes`** 🔴 — Sesuai PRD. `Easy`, 20 menit
- [x] **2.3 OtpService: buat & kirim kode** 🔴 ⚠️ — 6 digit acak, simpan hash, expiry 5 menit, kirim email. Email berrole admin atau akun `is_active = false`: jangan kirim apa pun, respons ke user tetap sama dengan email biasa. `Medium`, 105 menit
- [x] **2.4 OtpService: verifikasi & rate limit** 🔴 ⚠️ — Maks 5 percobaan, kode sekali pakai, jeda kirim ulang 60 detik, maks 5 permintaan/jam. Buat akun user baru saat sukses. `Hard`, 120 menit
- [x] **2.5 Halaman login user (email → OTP)** 🔴 — Dua langkah, komponen `<x-otp-input>`, hitung mundur kirim ulang. (Web User & Android).
- [x] **2.6 Login admin terpisah** 🔴 — `/admin/login`, email + password; akun admin dari seeder; throttle 5 percobaan/menit; regenerate session. `Medium`, 75 menit
- [x] **2.7 Middleware role & route group** 🔴 — User tidak bisa masuk route admin, dan sebaliknya. `Medium`, 45 menit
- [x] **2.8 Logout & redirect sesuai role** — `Easy`, 25 menit

## Fase 3 — Database & Model

> Tujuan: seluruh tabel PRD bagian 10 tersedia.

- [x] **3.1 Migration `categories`** 🔴 — `Easy`, 15 menit
- [x] **3.2 Migration `trip_packages`** 🔴 — Semua kolom koordinasi dan `status`, `is_published`. `Medium`, 40 menit
- [x] **3.3 Migration `trip_registrations`** 🔴 — NIK bertipe `text` (terenkripsi cast `encrypted`), tanpa kolom foto KTP. Termasuk `expires_at`, `refund_status`. Tambah indeks PRD. `Medium`, 45 menit
- [x] **3.4 Migration `transactions`** 🔴 — `Easy`, 25 menit
- [x] **3.5 Migration `trip_announcements`** — `Easy`, 15 menit
- [x] **3.6 Migration `activity_logs`** 💡 — `Easy`, 15 menit
- [x] **3.7 Model & relasi Eloquent** 🔴 — `Category`, `TripPackage`, `TripRegistration`, `Transaction`, `TripAnnouncement`. Cast enum, cast `encrypted` untuk `nik`, scope `published()`, `open()`. `Medium`, 60 menit
- [x] **3.8 Seeder** — Admin, 4 kategori, trip sampel (Bromo, Karimunjawa, Jogja Heritage) dengan data koordinasi lengkap. `Easy`, 60 menit

## Fase 4 — Admin: Kategori & Paket Trip

> Referensi layout: Stitch Ocean Horizon SaaS (`manajemen_open_trip` & `form_tambah_open_trip`).

- [x] **4.1 Layout admin + sidebar** 🔴 — Sesuai Stitch Ocean Horizon SaaS. `Medium`, 60 menit
- [x] **4.2 CRUD kategori** 🔴 — Cegah hapus kategori yang masih dipakai paket trip. `Easy`, 45 menit
- [x] **4.3 TripService: hitung sisa slot** 🔴 ⚠️ — Rumus PRD FR-REG-03 (terdaftar + menunggu_bayar yang belum lewat `expires_at` + 5 menit). `Medium`, 60 menit
- [x] **4.4 Form tambah/ubah trip** 🔴 ⚠️ — Desain kartu terstruktur: data utama, jadwal & kuota, koordinasi lapangan, upload foto sampul. `Medium`, 90 menit
- [x] **4.5 Daftar paket trip (grid kartu)** 🔴 — Foto sampul, judul, kategori, tanggal, harga, sisa slot, status pill, menu aksi. `Medium`, 75 menit
- [x] **4.6 Publish/unpublish trip** — Cegah hapus trip yang punya pendaftaran aktif. `Easy`, 30 menit
- [x] **4.7 Validasi form trip** — Tanggal pulang ≥ berangkat, kuota ≥ 1 dan tidak di bawah slot terpakai, harga ≥ 0, ukuran gambar. `Easy`, 40 menit

## Fase 5 — Web Publik: Katalog & Detail Trip (read-only)

> Tujuan: ada tampilan web untuk melihat trip tanpa harus login. Aksi user (login, daftar, bayar) semuanya via Android.

- [x] **5.1 Layout user + navbar (minimal)** 🔴 — Logo, link Katalog, info "Download App". Tidak ada menu Avatar/login. `Easy`, 30 menit
- [x] **5.2 Katalog: grid + filter kategori + pencarian (read-only)** 🔴 — Hanya trip published berstatus `dibuka`. Tombol "Daftar Sekarang" mengarah ke info download app Android, bukan form daftar. `Medium`, 60 menit
- [x] **5.3 Komponen `<x-trip-card>` & `<x-slot-indicator>`** 🔴 — Tiga kondisi slot (normal, hampir penuh, penuh). `Medium`, 45 menit
- [x] **5.4 Halaman detail trip (read-only)** 🔴 — Itinerary, info koordinasi dasar, CTA mengarah ke app Android. `Medium`, 45 menit

## Fase 6 — REST API Layer

> Tujuan: seluruh endpoint API siap dipakai Android. Wajib selesai sebelum atau bersamaan dengan pengerjaan Android.

- [x] **6.1 Sanctum + endpoint OTP** 🔴 ⚠️ — `/api/auth/otp/request`, `/verify` (kembalikan token), `/logout`. Memakai `OtpService` yang sama. `Medium`, 90 menit
- [x] **6.2 Endpoint trip & kategori** 🔴 — `GET /api/trips` (filter, search, sisa slot), `GET /api/trips/{id}`, `GET /api/categories`. URL foto sampul absolut. `Easy`, 60 menit
- [x] **6.3 Endpoint pendaftaran** 🔴 ⚠️ — `POST /api/registrations` (JSON, tanpa upload), `GET` riwayat dan detail, `POST .../cancel`. Memakai `RegistrationService`. `Medium`, 60 menit
- [x] **6.4 Endpoint pembayaran** 🔴 — `POST /api/registrations/{id}/pay` (kembalikan Snap token), `POST .../check-payment`. Memakai `PaymentService`. `Medium`, 60 menit
- [x] **6.5 Endpoint pengumuman & profil** — `GET /api/trips/{id}/announcements` (hanya peserta terdaftar), `GET/PUT /api/profile`. `Easy`, 45 menit
- [x] **6.6 Format respons standar + koleksi Postman** 🔴 — API Resource, error konsisten, uji semua endpoint. `Medium`, 90 menit

## Fase 7 — Pendaftaran & Kuota (via API)

> Tujuan: Android dapat mendaftarkan user tanpa risiko overbooking.

- [x] **7.1 RegistrationService: buat pendaftaran** 🔴 ⚠️ — `DB::transaction()` + `lockForUpdate()` pada baris trip, hitung sisa slot, tolak jika penuh/trip tidak `dibuka`/tanggal lewat, cegah pendaftaran ganda per user per trip. `Hard`, 120 menit
- [x] **7.2 Kode pendaftaran unik** 🔴 — Format `OT-YYYYMMDD-XXXX`. `Easy`, 30 menit
- [x] **7.3 Validasi & enkripsi NIK** 🔴 — Validasi 16 digit angka, cast `encrypted` pada model, pastikan NIK tidak ikut tercatat di log. `Easy`, 40 menit
- [x] **7.4 Batalkan pendaftaran (menunggu_bayar)** — Slot langsung terlepas. `Easy`, 40 menit
- [x] **7.5 Pengecekan kedaluwarsa saat dibaca** ⚠️ — Pendaftaran `menunggu_bayar` yang `expires_at`-nya sudah lewat 5 menit dianggap tidak menahan slot, dan status dirapikan menjadi `kadaluarsa` saat diakses. `Medium`, 60 menit
- [x] **7.6 Unit test kuota** 🔴 ⚠️ — Dua pendaftaran untuk slot terakhir: hanya satu berhasil. `Medium`, 60 menit

## Fase 8 — Pembayaran Midtrans (via API)

> Tujuan: bayar penuh via Snap dari Android; status berubah otomatis lewat webhook.

- [x] **8.1 Akun Midtrans Sandbox + kunci di `.env`** 🔴 — `Easy`, 30 menit
- [x] **8.2 Install SDK Midtrans** 🔴 — `Easy`, 15 menit
- [x] **8.3 PaymentService: buat Snap token** 🔴 ⚠️ — `gross_amount` = harga (integer rupiah), `expiry` 60 menit, `order_id` unik per percobaan; simpan ke `transactions`. `Medium`, 90 menit
- [x] **8.4 Webhook `/payment/callback`** 🔴 ⚠️ — Validasi `signature_key` memakai `gross_amount` string persis dari payload; kecualikan dari CSRF. `Hard`, 90 menit
- [x] **8.5 Update status + idempotensi** 🔴 ⚠️ — `settlement` → `terdaftar` + `paid_at`; `expire/cancel/deny` → `kadaluarsa`/`dibatalkan`; callback ganda tidak mengubah data dua kali. `Hard`, 90 menit
- [x] **8.6 Uji dengan ngrok** — Agar webhook sandbox menjangkau lokal. `Easy`, 40 menit
- [x] **8.7 Uji skenario gagal** ⚠️ — Expire, deny, bayar ulang setelah gagal (order_id baru). `Medium`, 60 menit
- [x] **8.8 Cek status pembayaran (Midtrans Status API)** ⚠️ — `PaymentService::syncStatus()`. Penyelamat saat webhook/ngrok bermasalah. `Medium`, 60 menit
- [x] **8.9 Pembayaran terlambat** 🔴 ⚠️ — `settlement` untuk pendaftaran `kadaluarsa`/`dibatalkan`: pulihkan jadi `terdaftar` jika slot ada; jika tidak, `refund_status = perlu_refund`. `Hard`, 75 menit

## Fase 9 — Admin: Peserta & Status Trip

> Referensi layout: Parking — All Bookings dan Booking Detail.

- [x] **9.1 Daftar pendaftar per trip** 🔴 — Tabel, filter status multi-select, pencarian nama/kode. `Medium`, 90 menit
- [x] **9.2 Detail pendaftaran** 🔴 — Step progress, data peserta (termasuk NIK), informasi pembayaran, tombol catat refund. `Medium`, 90 menit
- [x] **9.3 Daftar pendaftar global** 🔴 — `/admin/registrations`: lintas trip, filter status multi-select + filter trip, pencarian nama/kode. Dipakai menu sidebar "Pendaftar" dan badge `menunggu_bayar`. `Medium`, 60 menit
- [x] **9.4 Halaman cetak daftar peserta** 🔴 — Print CSS, memuat NIK; hanya admin, tanpa layout sidebar. `Medium`, 60 menit
- [x] **9.5 Status trip & jadwal** 🔴 — Status bisnis `dibuka → berlangsung → selesai` atau `dibatalkan`; status jadwal tampilan dihitung dari tanggal + jam berangkat/pulang (`departure_time`/`return_time`) tanpa scheduler. `Medium`, 50 menit
- [x] **9.6 Pembatalan trip → tandai refund** 🔴 ⚠️ — Semua pendaftaran `terdaftar` menjadi `perlu_refund`; admin dapat mencatat `sudah_refund`. Pendaftaran `menunggu_bayar` pada trip itu otomatis `dibatalkan`. `Medium`, 75 menit
- [x] **9.7 Export CSV peserta** 💡 — NIK ditulis sebagai teks; escape sel berawalan `=`, `+`, `-`, `@`. `Easy`, 40 menit

## Fase 10 — Koordinasi (via API)

- [x] **10.1 Info koordinasi di detail trip (API)** 🔴 — Titik kumpul, jam, barang bawaan, PIC sudah ada di `GET /api/trips/{id}`. `Easy`, 20 menit
- [x] **10.2 Link WhatsApp bersyarat (API)** 🔴 — Hanya tampil jika `terdaftar` dan trip tidak dibatalkan (di response `/api/registrations/{id}`). `Easy`, 30 menit
- [x] **10.3 Pengumuman: CRUD admin** — Form per trip, diakses dari menu aksi trip. `Medium`, 60 menit
- [x] **10.4 Pengumuman tampil ke peserta (API)** — Endpoint `GET /api/trips/{id}/announcements`, hanya peserta `terdaftar`. `Easy`, 30 menit

## Fase 11 — Android App

> Warna dan komponen mengikuti UI Guideline bagian 14.

- [x] **11.1 Setup project, Retrofit/OkHttp, penyimpanan token** 🔴 — Interceptor `Authorization: Bearer`. `Medium`, 75 menit
- [x] **11.2 Tema Material 3 (Ocean Horizon primary/tertiary)** — `Easy`, 45 menit
- [x] **11.3 Layar login: email → OTP** 🔴 — Enam kotak, hitung mundur kirim ulang. `Medium`, 120 menit
- [x] **11.4 Layar katalog + filter kategori** 🔴 — `Medium`, 120 menit
- [x] **11.5 Layar detail trip** 🔴 — Itinerary, slot, CTA daftar. `Medium`, 90 menit
- [x] **11.6 Layar form pendaftaran** 🔴 — Nama, NIK (16 digit numerik), HP, kontak darurat; validasi sisi klien, kirim JSON. `Medium`, 100 menit
- [x] **11.7 Layar ringkasan & pembayaran (WebView Snap)** 🔴 ⚠️ — Muat ulang status setelah kembali; tombol Cek Status. `Hard`, 150 menit
- [x] **11.8 Layar Trip Saya + panel koordinasi** 🔴 — Status, link WhatsApp, pengumuman. `Medium`, 120 menit
- [x] **11.9 Loading, error, dan empty state** — `Medium`, 75 menit
- [x] **11.10 Layar Profil** — Nama, email (hanya tampil), no. HP, tombol Keluar. `Easy`, 60 menit

## Fase 12 — Dashboard & Laporan

- [x] **12.1 Kartu statistik** 🔴 — Pendapatan bersih bulan ini, trip akan berangkat, total peserta terdaftar, trip hampir penuh. `Medium`, 75 menit
- [x] **12.2 Widget Okupansi & Peringatan Kuota** 🔴 — Tampilan progress bar okupansi kuota sesuai desain Ocean Horizon. `Medium`, 75 menit
- [x] **12.3 Tabel pendaftar terbaru** — 6 pendaftar terbaru realtime dengan status label. `Easy`, 40 menit
- [x] **12.4 Kelola user (aktif/nonaktif)** — Halaman `/admin/users` untuk toggle status akun. `Easy`, 45 menit

## Fase 13 — UI Polish

- [x] **13.1 Terapkan design system menyeluruh (Admin)** 🔴 — Tema Ocean Horizon SaaS (Plus Jakarta Sans, Material Symbols, layered container). `Medium`, 90 menit
- [x] **13.2 Komponen status badge & quick filters** — Badge pill terdaftar, menunggu bayar, dibatalkan, kadaluarsa. `Easy`, 45 menit
- [x] **13.3 Cek responsif mobile (Web katalog publik)** — Seluruh halaman publik di layar HP. `Medium`, 45 menit
- [x] **13.4 Empty state & loading state (Admin)** — Icon empty state dan fallback data kosong. `Easy`, 40 menit
- [x] **13.5 Pesan error/validasi Bahasa Indonesia** 🔴 — `Easy`, 45 menit

## Fase 14 — Testing

- [x] **14.1 Feature test: alur penuh via API** 🔴 ⚠️ — OTP login → daftar (isi NIK) → bayar (webhook palsu) → terdaftar → lihat link WhatsApp. `Hard`, 90 menit
- [x] **14.2 Feature test: OTP** 🔴 — Kedaluwarsa, salah 5 kali, kirim ulang terlalu cepat; email admin/nonaktif tidak menerima kode. `Medium`, 60 menit
- [x] **14.3 Feature test: kuota & kedaluwarsa** 🔴 — Termasuk pembayaran terlambat dan trip dibatalkan saat ada `menunggu_bayar`. `Medium`, 75 menit
- [x] **14.4 Feature test: otorisasi API & Admin Web** — Role user vs admin, NIK terenkripsi di print manifest, proteksi route admin. `Medium`, 50 menit
- [ ] **14.5 Uji Android end-to-end di perangkat nyata** 🔴 — Belum tuntas: build debug + smoke test emulator (launch & API lokal) lolos; login OTP/Google, pembayaran Snap, dan instalasi di HP fisik belum diuji. Build release masih unsigned. `Medium`, 90 menit
- [x] **14.6 UAT manual semua user story** — Sesuai lembar pengujian `Laporan_UAT_Pengujian.md`. `Medium`, 90 menit
- [x] **14.7 Bug fixing sprint** ⚠️ — Alur Google OAuth, OTP login/register, dan Web Midtrans payment tuntas. `Medium`, 90 menit

## Fase 15 — Persiapan UKK

- [x] **15.1 Seeder demo** 🔴 — Trip di berbagai status, pendaftar di berbagai status, 1 trip hampir penuh. `Easy`, 45 menit
- [x] **15.2 README** 🔴 — Instalasi, `.env`, seeder, cara menjalankan web & Android. `Easy`, 60 menit
- [x] **15.3 Uji email OTP di akun demo** 🔴 ⚠️ — Pastikan email sampai (cek spam) di jaringan tempat ujian. `Easy`, 30 menit
- [x] **15.4 Skrip demo 10 menit** 🔴 — Login OTP via Android → daftar → bayar sandbox → admin lihat peserta → cetak → ubah status trip. `Easy`, 45 menit
- [x] **15.5 Jawaban pertanyaan juri** — Siapkan jawaban: kenapa NIK dikumpulkan dan bagaimana diamankan, kenapa Android dulu, bagaimana kuota dijaga. `Easy`, 30 menit
- [x] **15.6 Slide presentasi** 💡 — Tersedia di `web/docs/Slide_Presentasi_UKK.md`. `Easy`, 60 menit

---

# TAHAP 2 — Web User Blade Lengkap + Penyempurnaan

> Prasyarat: Tahap 1 stabil. Seluruh logika bisnis sudah ada di Service. Web User Blade Tahap 2 hanya menambah lapisan tampilan — logika tetap dari Service yang sama yang dipakai Android.

## Fase 16 — Web User: Autentikasi & Profil (Blade)

- [x] **16.1 Route & middleware user web** 🔴 — `/login`, `/logout`, `/profile`, middleware `auth` untuk user. `Medium`, 45 menit
- [x] **16.2 Halaman login OTP (Blade)** 🔴 — Dua langkah (email → OTP), komponen `<x-otp-input>`, hitung mundur kirim ulang. Memakai `OtpService` yang sama. `Medium`, 90 menit
- [x] **16.3 Halaman Profil user (Blade)** — `/profile`: ubah nama dan no. HP, email hanya tampil. `Easy`, 40 menit

## Fase 17 — Web User: Pendaftaran & Pembayaran (Blade)

- [x] **17.1 Form pendaftaran (Blade)** 🔴 — Alur 3 langkah (Pilih trip → Data peserta → Ringkasan & bayar). Memakai `RegistrationService`. `Medium`, 75 menit
- [x] **17.2 Halaman ringkasan & Snap popup (Blade)** 🔴 — Ringkasan pembayaran, penghitung waktu, tombol bayar, tombol "Cek Status". Memakai `PaymentService`. `Medium`, 75 menit
- [x] **17.3 Batalkan pendaftaran via web** — `Easy`, 30 menit

## Fase 18 — Web User: Riwayat & Koordinasi (Blade)

- [x] **18.1 Halaman "Trip Saya" (Blade)** 🔴 — Daftar pendaftaran, step progress, banner status. `Medium`, 75 menit
- [x] **18.2 Link WhatsApp & pengumuman (Blade)** — Hanya peserta `terdaftar`. `Easy`, 45 menit
- [x] **18.3 Cek responsif mobile Web User** 🔴 — Seluruh alur daftar di layar HP. `Medium`, 60 menit

## Fase 19 — Push Notification 💡

- [ ] **19.1 Integrasi Firebase Cloud Messaging di Android** 💡 — `Medium`, 120 menit
- [ ] **19.2 Kirim notifikasi saat admin membuat pengumuman** 💡 — `Medium`, 120 menit

## Fase 20 — Testing & UKK Tahap 2

- [x] **20.1 Feature test: alur penuh Web User Blade** 🔴 — Login OTP web → daftar → bayar → terdaftar. `Hard`, 90 menit
- [x] **20.2 Perbaikan bug** — `Medium`, 90 menit
- [x] **20.3 Skrip demo: admin web + Android user + web user** 🔴 — `Easy`, 45 menit
- [x] **20.4 Pembaruan README dan slide** — `Easy`, 60 menit

---

## Critical Path — Tahap 1

```
1.2 → 1.3 → 1.5
→ 2.1 → 2.2 → 2.3 → 2.4 → 2.6 → 2.7
→ 3.1 → 3.2 → 3.3 → 3.4 → 3.7
→ 4.1 → 4.3 → 4.4 → 4.5
→ 5.2 → 5.3 → 5.4              (web katalog publik)
→ 6.1 → 6.2 → 6.3 → 6.4 → 6.6 (API layer)
→ 7.1 → 7.2 → 7.3 → 7.4 → 7.6 (pendaftaran via API)
→ 8.3 → 8.4 → 8.5 → 8.9       (pembayaran via API)
→ 9.1 → 9.2 → 9.5 → 9.6       (admin peserta)
→ 11.3 → 11.4 → 11.5 → 11.6 → 11.7 → 11.8 (Android)
→ 12.1 → 12.2
→ 14.1 → 14.5 → 14.6
→ 15.1 → 15.4
```

---

## Titik Rawan

| Task | Risiko | Solusi |
|---|---|---|
| 2.4 OTP | Brute force kode 6 digit | Maks 5 percobaan, rate limit, kode sekali pakai |
| 1.3 / 15.3 SMTP | Email telat atau masuk spam saat demo | Siapkan Gmail SMTP, uji di jaringan ujian, siapkan akun cadangan |
| 7.1 Kuota | Dua orang merebut slot terakhir | `DB::transaction()` + `lockForUpdate()`, test 7.6 |
| 7.5 Kedaluwarsa | Slot tertahan oleh pendaftaran yang tidak dibayar | Hitung slot dengan `expires_at`; `expiry` Snap 60 menit |
| 8.4–8.5 Webhook | Sandbox tidak menjangkau localhost; callback ganda | ngrok; signature + idempotensi |
| 7.3 NIK | Data identitas bocor | Tanpa foto KTP; NIK terenkripsi; hanya terlihat admin; jangan ganti `APP_KEY` setelah ada data |
| 8.9 Pembayaran terlambat | Uang masuk tetapi pendaftaran sudah `kadaluarsa` | Masa tenggang 5 menit; pulihkan jika slot ada, selain itu `perlu_refund` |
| 2.3 / 2.4 OTP | Kebocoran status email | Respons seragam; email admin/nonaktif ditolak senyap |
| 11.7 Android Snap | WebView tidak kembali dengan benar setelah bayar | Gunakan tombol "Cek Status" sebagai fallback |

---

## Yang Bisa Ditunda (💡)

Tahap 1: 9.7 (CSV), 15.6 (slide, tetap disarankan dibuat sederhana).
Tahap 2: Fase 19 (push notification).

---

## Rencana Mingguan

### Tahap 1 (10 minggu)

| Minggu | Fokus | Fase |
|---|---|---|
| 1 | Fondasi + autentikasi OTP & admin | 1, 2 |
| 2 | Database + admin kategori & trip + web katalog publik | 3, 4, 5 |
| 3 | REST API layer (OTP, trip, pendaftaran, pembayaran) | 6 |
| 4 | Logika pendaftaran & kuota (Service) + Midtrans | 7, 8 |
| 5 | Admin peserta, status trip, koordinasi | 9, 10 |
| 6 | Dashboard + mulai Android (setup, login, katalog) | 12, 11.1–11.4 |
| 7 | Android lanjutan (detail, daftar, bayar, trip saya) | 11.5–11.10 |
| 8 | UI Polish | 13 |
| 9 | Testing dan perbaikan bug | 14 |
| 10 | Persiapan UKK | 15 |

### Tahap 2 (semester depan, ±4–5 minggu)

| Minggu | Fokus | Fase |
|---|---|---|
| 1–2 | Web User Blade (login, daftar, bayar, riwayat) | 16, 17, 18 |
| 3 | Push notification 💡 | 19 |
| 4–5 | Testing, persiapan UKK Tahap 2 | 20 |

---

*Estimasi bersifat perkiraan. Sesuaikan jalannya sambil bekerja; yang ditandai 💡 aman dilewati bila waktu mepet.*
