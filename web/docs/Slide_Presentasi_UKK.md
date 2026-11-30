# 📊 Slide Presentasi Uji Kompetensi Keahlian (UKK) RPL 2026

**Judul Proyek:** OpenTrip — Sistem Pendaftaran & Pembayaran Open Trip Berbasis Web & Mobile  
**Penyusun:** Siswa Rekayasa Perangkat Lunak  
**Teknologi:** Laravel 12 · MySQL · Midtrans Snap · REST API · Tailwind CSS v4 · Kotlin Jetpack Compose  

---

## 🖥️ Slide 1: Judul & Identitas
* **Nama Sistem:** OpenTrip
* **Sub-judul:** Platform Digital Manajemen, Pendaftaran, dan Pembayaran Open Trip Terintegrasi Payment Gateway & Enkripsi Data
* **Keunggulan Utama:**
  - Desain Modern Berstandar Industri (*Ocean Horizon SaaS*)
  - Integrasi Pembayaran Aman Midtrans Snap
  - Pencegahan *Overbooking* dengan *Pessimistic Database Locking*
  - Perlindungan Privasi Peserta (Enkripsi AES-256 NIK KTP)
  - Arsitektur *API-First* (Mendukung Web Portal & Aplikasi Mobile Android)

---

## 🎯 Slide 2: Latar Belakang Masalah
1. **Pencatatan Manual:** Panitia open trip sering mencatat pendaftaran lewat chat WhatsApp, memicu resiko *human-error* dan kehilangan data.
2. **Rawan Overbooking:** Dua peserta transfer bersamaan saat sisa kuota tinggal 1, menyebabkan komplain dan kerugian operasional.
3. **Risiko Kebocoran Data:** Banyak sistem meminta upload foto fisik KTP peserta tanpa enkripsi, melanggar prinsip perlindungan data pribadi (UU PDP).
4. **Verifikasi Pembayaran Lambat:** Panitia harus mengecek mutasi rekening bank secara manual satu per satu.

---

## 💡 Slide 3: Solusi yang Dibangun (OpenTrip)
* **Otomatisasi Pembayaran:** Terintegrasi resmi dengan Midtrans Snap SDK (Virtual Account BCA/Mandiri/BRI, QRIS, e-Wallet). Status lunas terdeteksi realtime via Webhook SHA-512.
* **Algoritma Anti-Overbooking:** Mengunci baris kuota di database secara atomik (`lockForUpdate`), memastikan kursi yang terjual tidak melebihi kapasitas.
* **Enkripsi NIK AES-256:** Data 16 digit NIK peserta terenkripsi di database; hanya admin resmi yang dapat melihat manifest untuk asuransi dan izin Taman Nasional.
* **Akses Koordinasi Otomatis:** Tautan grup WhatsApp keberangkatan terkunci otomatis dan hanya dapat diakses peserta yang telah lunas.

---

## 🏗️ Slide 4: Arsitektur Sistem (API-First)
```
                  ┌─────────────────────────────────────────┐
                  │            KLASIFIKASI KLIEN            │
                  │   [ Web Browser ]     [ Android APK ]   │
                  └────────────┬──────────────────┬─────────┘
                               │                  │
                HTTP / Blade   │                  │  REST API (Sanctum)
                               ▼                  ▼
             ┌──────────────────────────────────────────────────┐
             │            LARAVEL 12 SERVICE LAYER              │
             │  • OtpService           • TripService            │
             │  • RegistrationService  • PaymentService         │
             └─────────────────────────┬────────────────────────┘
                                       │
                    ┌──────────────────┴──────────────────┐
                    ▼                                     ▼
       ┌────────────────────────┐            ┌────────────────────────┐
       │   Database MySQL 8.x   │            │  Midtrans Payment SDK  │
       │  (Pessimistic Locking) │            │   (Snap & Webhooks)    │
       └────────────────────────┘            └────────────────────────┘
```

---

## 📱 Slide 5: Fitur Sisi Pengguna (User Experience)
1. **Autentikasi Cepat & Aman:** Login via OTP Email 6-digit tanpa repot mengingat password, atau menggunakan pemilih akun Google 1-klik.
2. **Katalog & Detail Trip:** Informasi komprehensif mencakup jadwal, itinerary hari per hari, perlengkapan wajib bawa, dan monitor sisa kuota realtime.
3. **Pendaftaran Ringkas:** Formulir data manifest peserta terstruktur dengan validasi instan.
4. **Pembayaran Snap:** Popup transaksi yang mudah dan aman di dalam aplikasi web maupun mobile.
5. **Dashboard "Pendaftaran Saya" & E-Tiket Boarding Pass:** Riwayat tiket perjalanan, status verifikasi, akses grup WhatsApp koordinasi, dan E-Tiket resmi dengan tombol langsung hubungi WhatsApp Tour Leader.

---

## 🛡️ Slide 6: Fitur Sisi Pengelola (Admin Dashboard)
1. **Dashboard Statistik Ocean Horizon:** Monitoring pendapatan bersih, total peserta terdaftar, dan grafik okupansi kuota.
2. **CRUD Paket Open Trip:** Kelola rute perjalanan, penyesuaian kuota, tanggal trip, serta unggah media sampul.
3. **Manajemen Tour Guide Berlisensi HPI:** Penugasan pemandu lapangan, otomasi status tugas (tersedia ↔ bertugas), dan modal riwayat penugasan trip.
4. **Penerbitan Pengumuman:** Informasi penting lapangan yang otomatis tersinkronisasi ke dashboard peserta.
5. **Cetak Manifest Resmi (Print View):** Kop resmi berlisensi HPI, data NIK didekripsi, kontak darurat, dan kolom tanda tangan Tour Leader.
6. **Export Data CSV:** Rekapitulasi peserta dengan metadata Tour Guide dan sanitasi karakter pencegah *CSV Injection*.

---

## 🔒 Slide 7: Keamanan & Integritas Data
| Aspek | Ancaman | Solusi OpenTrip |
|---|---|---|
| **Kuota Tiket** | Rebutan slot terakhir bersamaan | *Pessimistic Locking* atomik + masa kedaluwarsa 60 menit |
| **Data NIK** | Pencurian data identitas | Cast Eloquent `encrypted` (AES-256-CBC) bawaan Laravel |
| **Transaksi** | Webhook palsu / manipulasi nominal | Validasi tanda tangan SHA-512 + *Idempotent Handling* |
| **Brute Force OTP** | Percobaan tebak kode 6 digit | Limit maks 5 percobaan + throttle kirim ulang 60 detik |

---

## 🧪 Slide 8: Hasil Pengujian Otomatis (Automated Test)
Eksekusi unit test & feature test:
```bash
php artisan test
```
* **Total Pengujian:** 16 Test Suite
* **Total Assertions:** 121 Assertions
* **Status:** **100% ALL PASS** (0 Failure, 0 Error)
* **Cakupan Tes:**
  - Otentikasi OTP & Google OAuth
  - Transaksi pendaftaran & isolasi kuota
  - Pembayaran Midtrans Snap & simulasi lunas
  - Hak akses otorisasi role Admin vs User
  - Enkripsi dan dekripsi manifest NIK
  - Manajemen Tour Guide, siklus status otomatis, dan cetak manifest resmi

---

## 🚀 Slide 9: Rencana Pengembangan Lanjutan (Roadmap)
1. Integrasi Push Notification Firebase Cloud Messaging (FCM).
2. Sistem *Loyalty Points* & Voucher Diskon bagi peserta tetap.
3. Pilihan DP (*Down Payment*) bertahap dan pelunasan otomatis.

---

## 💬 Slide 10: Sesi Tanya Jawab (Q&A)
*Terima kasih kepada Dewan Penguji & Pembimbing.*  
**OpenTrip — Solusi Digital Perjalanan Wisata Indonesia.**
