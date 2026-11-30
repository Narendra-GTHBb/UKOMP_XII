# OpenTrip — Product Requirements Document

**Sistem Pendaftaran & Pembayaran Open Trip Online**

| | |
|---|---|
| **Versi** | v1.1.0 — Draft |
| **Tanggal** | Oktober 2026 |
| **Proyek** | UKK SMK Rekayasa Perangkat Lunak |
| **Stack** | Laravel 12 · MySQL · Midtrans Snap · Laravel Sanctum · Kotlin (Tahap 1) |
| **Pengganti** | Seluruh dokumen Basecamp (disimpan sebagai arsip, tidak dipakai lagi) |

> Nama "OpenTrip" adalah nama kerja. Bisa diganti kapan saja tanpa mengubah isi dokumen.

---

## 0. Catatan Wajib untuk AI Agent (Kiro)

Bagian ini dibaca pertama. Aturan ini mengalahkan asumsi apa pun.

1. **Tema sudah berubah** dari sewa alat (Basecamp) menjadi **open trip**. Jangan menyisakan istilah `equipments`, `deposit`, `booking_returns`, `handover`, atau alur serah-terima/pengembalian alat.
2. **Pengerjaan dua tahap:**
   - **Tahap 1 (semester ini):** Web Admin + **Android User** (Kotlin, mengonsumsi REST API) + Web User katalog publik saja (tanpa login/daftar/bayar via web).
   - **Tahap 2 (semester berikutnya):** Web Admin + **Web User lengkap** (Laravel Blade, login OTP, daftar, bayar) + penyempurnaan Android.
3. **REST API (Sanctum) harus selesai penuh di Tahap 1** karena Android User bergantung pada API untuk semua fitur (login OTP, katalog, pendaftaran, pembayaran). Folder `apk/`, `app/Http/Controllers/Api/*`, Sanctum, dan route `/api/*` adalah komponen utama Tahap 1, **bukan** aset cadangan.
4. **Logika bisnis wajib berada di Service class**, bukan di controller: `RegistrationService`, `PaymentService`, `OtpService`, `TripService`. Controller web (Tahap 1) dan controller API (Tahap 2) hanya memanggil service yang sama. Jangan menulis logika yang sama dua kali.
5. **Login User = OTP via email saja** (tanpa password). **Login Admin = email + password** lewat halaman terpisah `/admin/login`.
6. **Pembayaran = bayar penuh sekali** via Midtrans Snap. DP + pelunasan masuk daftar pengembangan lanjutan, jangan diimplementasikan.
7. **Satu pendaftaran = satu peserta.** Pendaftaran multi-peserta di luar scope.
8. **Tidak ada** QR, tracking lokasi, chat real-time, notifikasi push (Tahap 1), refund otomatis, atau automated scheduler.
9. **Tidak ada upload foto KTP/KK.** Sistem hanya menyimpan NIK yang diketik peserta, **terenkripsi** (cast `encrypted`). NIK hanya tampil di halaman admin dan halaman cetak.
10. Seluruh label UI memakai Bahasa Indonesia. Kode, tabel, dan kolom memakai Bahasa Inggris.
11. **Respons OTP seragam.** Permintaan kode OTP selalu mendapat respons yang sama, apa pun status emailnya (terdaftar, belum terdaftar, nonaktif, atau milik admin). Jangan pernah membocorkan status email.
12. **Pembayaran terlambat harus ditangani** (FR-PAY-07). Jangan membuang pembayaran `settlement` hanya karena pendaftaran sudah `kadaluarsa`.

---

## 1. Executive Summary

OpenTrip adalah sistem pendaftaran dan pembayaran open trip domestik (gunung, pantai, kota & budaya, dan lainnya). Penyelenggara trip menginput paket trip, peserta mendaftar dan membayar secara online, lalu sistem mencatat data peserta lengkap dengan NIK untuk keperluan manifest perjalanan.

Sistem **hanya mengurus sisi online**: katalog, kuota, pendaftaran, pembayaran, data peserta, dan informasi koordinasi. Pelaksanaan perjalanan di lapangan (kumpul, transport, pemandu, penginapan) tetap dijalankan manusia.

### 1.1 Ringkasan Proyek

| | |
|---|---|
| **Nama Proyek** | OpenTrip |
| **Jenis** | Web Admin + Android User + REST API (Tahap 1) → Web User lengkap (Tahap 2) |
| **Database** | MySQL 8.x |
| **Framework** | Laravel 12, Blade |
| **Auth User** | OTP 6 digit via email |
| **Auth Admin** | Email + password (halaman terpisah) |
| **Payment** | Midtrans Snap (Sandbox), bayar penuh |
| **Timezone** | Asia/Jakarta |

### 1.2 Pembagian Tahap

| Komponen | Tahap 1 (Semester ini) | Tahap 2 (Semester depan) |
|---|---|---|
| Web Admin (Blade) | ✅ Dikerjakan penuh | ✅ Tetap dipakai, penyempurnaan |
| Web User (Blade) | ⚠️ Katalog publik saja (tanpa login/daftar/bayar) | ✅ Dikerjakan penuh |
| REST API + Sanctum | ✅ Dikerjakan penuh (wajib untuk Android) | ✅ Disempurnakan dan dites (Postman) |
| Android User (Kotlin) | ✅ Dikerjakan penuh | ✅ Penyempurnaan |
| Push notification (Firebase) | — | 💡 Opsional |

### 1.3 Fitur Utama

| # | Fitur | Prioritas |
|---|---|---|
| 1 | Katalog paket trip dengan filter kategori, pencarian, dan indikator sisa kuota | MUST |
| 2 | Login OTP email untuk user | MUST |
| 3 | Pendaftaran trip + data peserta (termasuk NIK yang diketik) | MUST |
| 4 | Validasi kuota anti-rebutan slot | MUST |
| 5 | Pembayaran penuh via Midtrans + webhook | MUST |
| 6 | Admin: CRUD kategori dan paket trip | MUST |
| 7 | Admin: daftar peserta (global dan per trip) + halaman cetak | MUST |
| 8 | Admin: ubah status trip (Dibuka → Berlangsung → Selesai / Dibatalkan) | MUST |
| 9 | Info koordinasi di detail trip (titik kumpul, jam, barang bawaan, PIC) | MUST |
| 10 | Link grup WhatsApp (tampil hanya untuk peserta yang sudah bayar) | MUST |
| 11 | Dashboard admin + grafik pendapatan | MUST |
| 12 | Pengumuman per trip | SHOULD |
| 13 | Export daftar peserta ke CSV | SHOULD |
| 14 | Activity log | 💡 NICE |
| 15 | Profil user (ubah nama dan no. HP) | SHOULD |

---

## 2. Problem Statement

Penyelenggara open trip skala kecil umumnya masih mengelola pendaftaran lewat chat WhatsApp, rekap peserta di spreadsheet, dan verifikasi pembayaran lewat bukti transfer satu per satu.

| No | Masalah | Dampak |
|---|---|---|
| 1 | Pendaftaran lewat chat, tidak terstruktur | Peserta sulit dilacak, data sering tercecer |
| 2 | Kuota dihitung manual | Slot kelewat kuota (overbooking) |
| 3 | Pembayaran dicek manual lewat bukti transfer | Rawan salah catat dan penipuan bukti |
| 4 | Data identitas peserta dikumpulkan lewat chat | Tidak rapi dan sulit disiapkan untuk manifest/asuransi |
| 5 | Informasi trip tersebar di banyak pesan | Peserta ketinggalan info titik kumpul atau perubahan jadwal |
| 6 | Tidak ada laporan pendapatan | Rekap manual, rawan human error |

**Pernyataan masalah:** Bagaimana membangun sistem yang membuat peserta dapat mendaftar dan membayar trip secara online dengan kuota yang terkontrol, sekaligus memberi penyelenggara data peserta yang rapi dan informasi koordinasi yang terpusat?

---

## 3. Goals

| ID | Goal | Metrik |
|---|---|---|
| BG-01 | Pendaftaran otomatis | Waktu daftar < 3 menit dari pilih trip sampai bayar |
| BG-02 | Tidak ada overbooking | 0 kasus peserta terdaftar melebihi kuota |
| BG-03 | Pembayaran tercatat digital | 100% pembayaran punya status dari Midtrans |
| BG-04 | Data peserta siap manifest | Daftar peserta (nama, NIK, kontak) dapat dicetak per trip |
| BG-05 | Informasi terpusat | Titik kumpul, jam kumpul, pengumuman, dan link WhatsApp ada di satu halaman trip |

---

## 4. User Roles & Akses

| Role | Cara Login | Tahap 1 | Tahap 2 |
|---|---|---|---|
| **User (Peserta)** | OTP email | **Android** (utama) + web katalog publik saja | Web lengkap (Blade) + Android tetap ada |
| **Admin (Penyelenggara)** | Email + password, `/admin/login` | Web (Blade) | Web (Blade) |

| Permission | User | Admin |
|---|:-:|:-:|
| Browse katalog & detail trip (publik) | ✓ | ✓ |
| Login OTP | ✓ | — |
| Daftar trip (isi data peserta + NIK) | ✓ | — |
| Bayar via Midtrans | ✓ | — |
| Lihat riwayat trip sendiri | ✓ | — |
| Ubah profil sendiri (nama, no. HP) | ✓ | — |
| Lihat info koordinasi, pengumuman, link WA (setelah bayar) | ✓ | ✓ |
| CRUD kategori & paket trip | — | ✓ |
| Lihat daftar peserta + NIK | — | ✓ |
| Ubah status trip | — | ✓ |
| Buat pengumuman | — | ✓ |
| Catat refund manual | — | ✓ |
| Dashboard & laporan | — | ✓ |
| Kelola akun user (aktif/nonaktif) | — | ✓ |

Akun admin dibuat via seeder, bukan self-register.

---

## 5. Scope

### 5.1 Dalam Scope
- Autentikasi OTP (user) dan password (admin)
- CRUD kategori dan paket trip
- Katalog, pencarian, filter, dan indikator kuota
- Pendaftaran dengan data peserta + NIK (diketik, terenkripsi)
- Profil user sederhana (nama, no. HP)
- Pembayaran penuh Midtrans Snap + webhook
- Informasi koordinasi, link WhatsApp, pengumuman
- Daftar peserta per trip (tampil, cetak, CSV)
- Dashboard admin
- Refund manual untuk trip yang dibatalkan (dicatat statusnya)

### 5.2 Luar Scope
- DP + pelunasan (pengembangan lanjutan)
- Pendaftaran multi-peserta dalam satu transaksi
- Refund otomatis lewat Midtrans API
- Absensi digital, tracking lokasi, QR
- Chat real-time, forum, komentar
- Notifikasi email otomatis selain OTP
- Multi-penyelenggara (satu admin = satu penyelenggara)
- Pembelian tiket transport/penginapan
- Upload foto KTP/KK atau verifikasi identitas otomatis
- Pembatalan oleh user setelah pembayaran (hanya lewat pembatalan trip oleh admin)
- Mendaftarkan orang lain memakai satu akun pada trip yang sama (satu user = satu pendaftaran aktif per trip)

### 5.3 Dipertahankan dan Diselesaikan di Tahap 1 (jangan diabaikan)
- Folder `apk/` (project Android) — dikerjakan penuh Tahap 1
- `app/Http/Controllers/Api/*` — dikerjakan penuh Tahap 1
- Laravel Sanctum dan route `/api/*` — dikerjakan penuh Tahap 1
- Seluruh Service class
- Kolom dan tabel yang dibutuhkan Android (semuanya sudah ada di ERD)

### 5.4 Web User (Blade) — Dibatasi di Tahap 1
- Tahap 1: hanya halaman **katalog publik** (`/`) dan **detail trip** (`/trips/{slug}`) — tanpa login, daftar, bayar via web.
- Seluruh aksi user (login OTP, daftar, bayar, riwayat, profil) dikerjakan di **Android**.
- Tahap 2: Web User dilengkapi penuh (login OTP, daftar, bayar, riwayat, profil via Blade).

---

## 6. User Stories

### 6.1 User
| ID | Cerita | Prioritas |
|---|---|---|
| US-01 | Sebagai peserta, saya ingin masuk dengan kode OTP yang dikirim ke email agar tidak perlu mengingat password. | MUST |
| US-02 | Sebagai peserta, saya ingin melihat daftar trip beserta kategori, tanggal, harga, dan sisa slot. | MUST |
| US-03 | Sebagai peserta, saya ingin melihat detail trip (itinerary, fasilitas, titik kumpul) sebelum mendaftar. | MUST |
| US-04 | Sebagai peserta, saya ingin mengisi data diri (nama, NIK, kontak darurat) saat mendaftar. | MUST |
| US-05 | Sebagai peserta, saya ingin membayar lewat VA/QRIS dan status langsung berubah setelah bayar. | MUST |
| US-06 | Sebagai peserta, saya ingin melihat riwayat trip dan statusnya. | MUST |
| US-07 | Sebagai peserta yang sudah bayar, saya ingin melihat link grup WhatsApp dan pengumuman trip. | MUST |
| US-08 | Sebagai peserta, saya ingin membatalkan pendaftaran yang belum dibayar. | SHOULD |
| US-16 | Sebagai peserta, saya ingin mengubah nama dan no. HP di profil saya. | SHOULD |

### 6.2 Admin
| ID | Cerita | Prioritas |
|---|---|---|
| US-09 | Sebagai admin, saya ingin mengelola paket trip (tambah, ubah, publish/unpublish). | MUST |
| US-10 | Sebagai admin, saya ingin melihat daftar peserta per trip beserta NIK dan kontak daruratnya. | MUST |
| US-11 | Sebagai admin, saya ingin mencetak daftar peserta untuk dibawa ke lapangan. | MUST |
| US-12 | Sebagai admin, saya ingin mengubah status trip menjadi Berlangsung atau Selesai. | MUST |
| US-13 | Sebagai admin, saya ingin membatalkan trip dan menandai peserta yang perlu refund. | MUST |
| US-14 | Sebagai admin, saya ingin membuat pengumuman untuk peserta suatu trip. | SHOULD |
| US-15 | Sebagai admin, saya ingin melihat dashboard pendapatan dan trip mendatang. | MUST |

---

## 7. Functional Requirements

### 7.1 Autentikasi
| ID | Requirement |
|---|---|
| FR-AUTH-01 | User memasukkan email (tanpa field nama). Sistem selalu menampilkan respons yang sama ("Jika email valid, kode telah dikirim"), baik email terdaftar, belum terdaftar, nonaktif, maupun milik admin. |
| FR-AUTH-02 | Kode OTP disimpan **ter-hash**, berlaku **5 menit**, maksimal **5 kali salah**, dan hanya sekali pakai. |
| FR-AUTH-03 | Kirim ulang kode hanya boleh setelah jeda **60 detik**; maksimal 5 permintaan per email per jam. |
| FR-AUTH-04 | Akun user baru dibuat **setelah** kode terverifikasi, dengan role `user` dan `password` kosong. Nama sementara diambil dari bagian sebelum `@` pada email; user mengubahnya di halaman Profil. |
| FR-AUTH-05 | Admin login dengan email + password di `/admin/login`. Akun user tidak dapat masuk lewat halaman admin, dan sebaliknya. |
| FR-AUTH-06 | Setelah login, user diarahkan ke katalog/riwayat; admin ke `/admin/dashboard`. |
| FR-AUTH-07 | OTP **tidak dikirim** (dan verifikasi selalu gagal) untuk email akun berrole `admin` atau akun user `is_active = false`. Respons ke pengguna tetap sama dengan email biasa. |
| FR-AUTH-08 | Login admin dibatasi 5 percobaan per menit per email + IP; session di-regenerate setelah login berhasil. |

### 7.2 Kategori & Paket Trip
| ID | Requirement |
|---|---|
| FR-TRIP-01 | Admin CRUD kategori (Gunung, Pantai, Kota & Budaya, Lainnya). |
| FR-TRIP-02 | Admin CRUD paket trip dengan field: judul, kategori, destinasi, deskripsi, itinerary, tanggal berangkat, tanggal pulang, harga, kuota, foto sampul, titik kumpul, jam kumpul, barang bawaan, nama PIC, kontak PIC, link grup WhatsApp. |
| FR-TRIP-03 | Paket trip memiliki `is_published`. Trip yang belum dipublish tidak tampil di katalog. |
| FR-TRIP-04 | Katalog publik menampilkan trip published berstatus `dibuka` dan tanggal berangkat hari ini atau setelahnya, dengan filter kategori, pencarian, dan urutan tanggal berangkat. |
| FR-TRIP-05 | Setiap kartu trip menampilkan **sisa slot**. Sisa slot ≤ 20% kuota diberi penanda "Hampir penuh"; 0 diberi penanda "Penuh" dan tombol daftar dinonaktifkan. |
| FR-TRIP-06 | Trip yang sudah memiliki pendaftaran aktif tidak boleh dihapus; hanya di-unpublish atau dibatalkan. |
| FR-TRIP-07 | Kuota tidak boleh diubah menjadi lebih kecil dari jumlah slot yang sedang terpakai (terdaftar + menunggu_bayar). |

### 7.3 Pendaftaran & Kuota
| ID | Requirement |
|---|---|
| FR-REG-01 | User yang sudah login mengisi: nama peserta, NIK, no. HP, nama dan no. HP kontak darurat. NIK berupa 16 digit angka. **Tidak ada upload dokumen**; NIK disimpan terenkripsi. |
| FR-REG-02 | Sistem membuat kode pendaftaran unik, mis. `OT-20261115-0001`. |
| FR-REG-03 | **Sisa slot** = `kuota − (pendaftaran berstatus terdaftar + pendaftaran menunggu_bayar yang belum kedaluwarsa)`. Slot ditahan selama jendela pembayaran. Pendaftaran `menunggu_bayar` baru dianggap kedaluwarsa setelah `expires_at` + **5 menit** (masa tenggang untuk webhook yang telat). |
| FR-REG-04 | Pengecekan kuota dan pembuatan pendaftaran dilakukan dalam `DB::transaction()` dengan `lockForUpdate()` pada baris trip, supaya dua orang tidak merebut slot terakhir. |
| FR-REG-05 | Satu user tidak boleh memiliki dua pendaftaran aktif (menunggu_bayar atau terdaftar) pada trip yang sama. |
| FR-REG-06 | User dapat membatalkan pendaftaran selama masih `menunggu_bayar`. Slot langsung terlepas. Setelah `terdaftar`, user tidak dapat membatalkan sendiri; pembatalan hanya lewat pembatalan trip oleh admin. |
| FR-REG-07 | Pendaftaran tidak dapat dibuat untuk trip yang statusnya bukan `dibuka` atau yang tanggal berangkatnya sudah lewat. |
| FR-REG-08 | Slot ditahan sejak pendaftaran dibuat (saat user mengirim form data peserta), bukan saat form dibuka. Timer 60 menit mulai pada saat itu. |

### 7.4 Pembayaran (Midtrans)
| ID | Requirement |
|---|---|
| FR-PAY-01 | `PaymentService` membuat transaksi Snap dengan `gross_amount` = harga trip dalam **bilangan bulat rupiah** (tanpa desimal). Pendaftaran berstatus `menunggu_bayar` dan memiliki `expires_at` = sekarang + 60 menit (diteruskan ke parameter `expiry` Snap). |
| FR-PAY-02 | `order_id` Midtrans dibuat unik per percobaan bayar (kode pendaftaran + timestamp) agar user bisa mencoba bayar ulang setelah gagal. |
| FR-PAY-03 | Endpoint `POST /payment/callback` memvalidasi `signature_key` (sha512 dari order_id + status_code + gross_amount + server key). Nilai `gross_amount` yang dipakai adalah string persis seperti yang dikirim Midtrans, bukan angka database yang diformat ulang. Callback tanpa signature valid ditolak. |
| FR-PAY-04 | `settlement` → pendaftaran menjadi `terdaftar`, `paid_at` diisi. `expire`/`cancel`/`deny` → pendaftaran menjadi `kadaluarsa` (atau `dibatalkan`), slot terlepas. |
| FR-PAY-05 | Callback bersifat **idempoten**: callback ganda untuk order yang sama tidak mengubah data dua kali. |
| FR-PAY-06 | Jika trip dibatalkan admin, setiap pendaftaran `terdaftar` ditandai `refund_status = perlu_refund`, dan setiap pendaftaran `menunggu_bayar` pada trip itu otomatis menjadi `dibatalkan`. Admin mencatat `sudah_refund` secara manual setelah mentransfer. |
| FR-PAY-07 | Jika `settlement` diterima untuk pendaftaran yang sudah `kadaluarsa` atau `dibatalkan`, `PaymentService` memprosesnya dalam `DB::transaction()` + `lockForUpdate()` pada trip. Jika trip masih `dibuka` dan slot tersedia, pendaftaran dipulihkan menjadi `terdaftar`. Jika tidak, status tetap, `paid_at` diisi, dan `refund_status = perlu_refund`. |
| FR-PAY-08 | Tombol "Cek Status Pembayaran" memanggil Midtrans Status API lewat `PaymentService::syncStatus()` dengan alur update yang sama dengan webhook (idempoten). Halaman redirect "finish" Snap **bukan** bukti lunas. |
| FR-PAY-09 | Pembayaran hanya dapat dimulai untuk trip berstatus `dibuka` dan pendaftaran berstatus `menunggu_bayar`. |

### 7.5 Koordinasi
| ID | Requirement |
|---|---|
| FR-KOORD-01 | Halaman detail trip menampilkan titik kumpul, jam kumpul, barang bawaan, dan kontak PIC. |
| FR-KOORD-02 | Link grup WhatsApp hanya ditampilkan di halaman "Trip Saya" untuk pendaftaran berstatus `terdaftar` pada trip yang tidak dibatalkan. |
| FR-KOORD-03 | Admin membuat pengumuman (judul, isi) per trip. Pengumuman hanya terlihat oleh peserta berstatus `terdaftar` pada trip tersebut. |
| FR-KOORD-04 | Jika trip dibatalkan atau berubah, halaman peserta menampilkan banner status yang jelas. |

### 7.6 Admin — Peserta, Status Trip, Dashboard
| ID | Requirement |
|---|---|
| FR-ADMIN-01 | Daftar pendaftar global (`/admin/registrations`) dan per trip (`/admin/trips/{id}/registrations`) dengan filter status (multi-select), filter trip (hanya global), dan pencarian nama/kode. |
| FR-ADMIN-02 | Halaman detail pendaftaran: data peserta (termasuk NIK), riwayat pembayaran, status, dan tombol catat refund. |
| FR-ADMIN-03 | Halaman **cetak daftar peserta** (print CSS) berisi nama, NIK, no. HP, kontak darurat. Halaman hanya untuk admin dan tanpa layout sidebar. |
| FR-ADMIN-04 | Export daftar peserta ke CSV. NIK ditulis sebagai teks (agar tidak menjadi notasi ilmiah di Excel) dan sel yang diawali `=`, `+`, `-`, `@` di-escape (cegah formula injection). |
| FR-ADMIN-05 | Ubah status bisnis trip: `dibuka → berlangsung → selesai`, atau `dibatalkan`. Admin juga dapat mengoreksi status bisnis secara manual. Status jadwal yang tampil ke user (`akan_berangkat`, `berlangsung`, `selesai`) dihitung dari tanggal + jam berangkat/pulang, bukan dari scheduler. |
| FR-ADMIN-06 | Dashboard: pendapatan bersih bulan ini (pembayaran `settlement` dikurangi pendaftaran yang `refund_status`-nya terisi), jumlah trip akan berangkat, total peserta terdaftar, trip hampir penuh, serta grafik pendapatan per bulan (Chart.js). |
| FR-ADMIN-07 | Kelola akun user: lihat daftar, aktifkan/nonaktifkan. |

### 7.7 Profil User

| ID | Requirement |
|---|---|
| FR-PROFIL-01 | User dapat melihat dan mengubah nama dan no. HP di halaman Profil. Email hanya tampil (tidak dapat diubah). Admin tidak memakai halaman ini. |

---

## 8. Non-Functional Requirements

| Kategori | Requirement |
|---|---|
| Performance | Katalog dan dashboard dimuat < 2 detik dengan 100+ data seed |
| Usability | Alur daftar maksimal 3 langkah; responsif di HP |
| Security | OTP ter-hash; rate limit OTP; throttle login admin; CSRF; NIK terenkripsi; signature webhook |
| Reliability | Kuota dijaga dengan transaksi + `lockForUpdate()`; webhook idempoten |
| Maintainability | Logika di Service class; controller tipis; nama kode Bahasa Inggris |
| Localization | Timezone Asia/Jakarta; format tanggal dan Rupiah Indonesia |
| Email | SMTP dikonfigurasi sejak awal; Mailtrap (development), Gmail SMTP app password (demo) |

---

## 9. Alur Sistem

### 9.1 Login OTP
```
[User] → masukkan email
  ↓
[OtpService] → cek rate limit → (email admin/nonaktif: tidak dikirim, respons tetap sama)
  → buat kode 6 digit → simpan hash (exp 5 menit) → kirim email
  ↓
[User] → masukkan kode
  ↓
[OtpService] → cocok & belum kedaluwarsa & percobaan ≤ 5 ?
  ↓ ya                                   ↓ tidak
 buat akun jika baru → login           tambah percobaan → tampilkan error
```

### 9.2 Pendaftaran & Pembayaran
```
[User] → pilih trip → "Daftar"
  ↓
[User] → isi data peserta (nama, NIK, HP, kontak darurat)
  ↓
[RegistrationService] → transaksi + lock trip → hitung sisa slot
  ↓ ada slot                              ↓ penuh
 buat pendaftaran (menunggu_bayar,       tampilkan "Slot penuh"
 expires_at +60 menit)
  ↓
[PaymentService] → buat Snap token → user bayar (VA/QRIS)
  ↓
[Midtrans] → webhook /payment/callback
  ↓
[PaymentService] → validasi signature → idempoten
  ↓ settlement                            ↓ expire / cancel / deny
 status: terdaftar                       status: kadaluarsa → slot terlepas
```

**Pembayaran terlambat:** jika `settlement` datang setelah pendaftaran `kadaluarsa`, `PaymentService` mengunci trip dan memeriksa slot. Slot ada → pulihkan jadi `terdaftar`. Slot habis → status tetap `kadaluarsa`, `paid_at` diisi, `refund_status = perlu_refund`.

### 9.3 Status

**Pendaftaran:**
```
menunggu_bayar ──(settlement)──▶ terdaftar
      │
      ├──(user batal)───────────▶ dibatalkan
      └──(expire/deny)──────────▶ kadaluarsa
```

**Trip** (diubah manual oleh admin):
```
dibuka ──▶ berlangsung ──▶ selesai
   └──────────────▶ dibatalkan   (peserta terdaftar → refund_status = perlu_refund)
```

Status bisnis trip (`status`) tetap milik **trip**, bukan pendaftaran. Di sisi user, riwayat menampilkan gabungan status pendaftaran + status trip.

**Status jadwal (D-lite, tanpa scheduler):** tanggal dan jam `departure_time`/`return_time` membentuk `departure_at` dan `return_at`. Status tampilan dihitung saat halaman dibaca:
```
sebelum departure_at  → akan_berangkat
departure_at s/d sebelum return_at → berlangsung
return_at atau setelahnya → selesai
status dibatalkan/selesai → mengikuti status bisnis
```
Jika jam kosong, fallback berangkat `00:00:00` dan pulang `23:59:59`. `syncTripStatuses()` memakai batas waktu yang sama dan tetap dipanggil saat halaman dibuka, sehingga tidak memerlukan cron.

---

## 10. Database Design

| Tabel | Fungsi |
|---|---|
| `users` | Akun user dan admin |
| `otp_codes` | Kode OTP login user |
| `categories` | Kategori trip |
| `trip_packages` | Paket trip |
| `trip_registrations` | Pendaftaran peserta |
| `transactions` | Percobaan pembayaran Midtrans |
| `trip_announcements` | Pengumuman per trip |
| `activity_logs` | Catatan aktivitas penting (opsional) |

### users
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| name | string | |
| email | string unique | |
| phone | string nullable | |
| password | string nullable | Hanya diisi untuk admin |
| role | enum('user','admin') | Default `user` |
| is_active | boolean | Default true |
| timestamps | | |

### otp_codes
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| email | string, index | |
| code_hash | string | Hash dari kode 6 digit |
| attempts | tinyint | Default 0 |
| expires_at | timestamp | +5 menit |
| used_at | timestamp nullable | |
| created_at | timestamp | Dipakai untuk rate limit |

### categories
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| name | string | |
| slug | string unique | |

### trip_packages
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| category_id | FK → categories | |
| title | string | |
| slug | string unique | |
| destination | string | |
| description | text | |
| itinerary | text | Teks per hari |
| departure_date | date | |
| departure_time | time nullable | Jam berangkat; fallback `00:00:00` |
| return_date | date | |
| return_time | time nullable | Jam pulang; fallback `23:59:59` |
| price | decimal(12,2) | Per peserta |
| quota | unsigned int | |
| cover_image | string nullable | |
| meeting_point | string nullable | |
| meeting_time | time nullable | |
| bring_list | text nullable | |
| pic_name | string nullable | |
| pic_phone | string nullable | |
| whatsapp_group_link | string nullable | Hanya tampil ke peserta terdaftar |
| status | enum('dibuka','berlangsung','selesai','dibatalkan') | Default `dibuka` |
| is_published | boolean | Default false |
| created_by | FK → users | |
| timestamps | | |

### trip_registrations
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| registration_code | string unique | mis. `OT-20261115-0001` |
| user_id | FK → users | |
| trip_package_id | FK → trip_packages | |
| participant_name | string | |
| nik | text | Terenkripsi (cast `encrypted`); tidak dapat dicari; divalidasi 16 digit angka sebelum dienkripsi |
| phone | string | |
| emergency_name | string | |
| emergency_phone | string | |
| amount | decimal(12,2) | Salinan harga saat mendaftar |
| status | enum('menunggu_bayar','terdaftar','dibatalkan','kadaluarsa') | |
| expires_at | timestamp nullable | Batas bayar |
| paid_at | timestamp nullable | |
| refund_status | enum('perlu_refund','sudah_refund') nullable | Diisi saat trip dibatalkan, atau saat pembayaran terlambat tidak bisa dipulihkan |
| refunded_at | timestamp nullable | |
| timestamps | | |

### transactions
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| trip_registration_id | FK → trip_registrations | |
| midtrans_order_id | string unique | Unik per percobaan bayar |
| snap_token | string nullable | |
| gross_amount | decimal(12,2) | Dikirim ke Midtrans sebagai integer rupiah |
| payment_method | string nullable | VA / QRIS |
| status | enum('pending','settlement','expire','cancel','deny') | |
| paid_at | timestamp nullable | |
| timestamps | | |

### trip_announcements
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| trip_package_id | FK → trip_packages | |
| title | string | |
| body | text | |
| created_by | FK → users | |
| timestamps | | |

### activity_logs (opsional)
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| user_id | FK nullable | |
| trip_registration_id | FK nullable | |
| action | string | mis. `trip_status_changed` |
| description | text | |
| created_at | timestamp | |

### Indeks yang disarankan
- `trip_registrations (trip_package_id, status)` untuk perhitungan sisa slot
- `trip_registrations (user_id, trip_package_id)` untuk cek pendaftaran ganda
- `otp_codes (email, created_at)` untuk rate limit

---

## 11. ERD

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email UK
        string phone
        string password
        enum role
        boolean is_active
    }
    OTP_CODES {
        bigint id PK
        string email
        string code_hash
        tinyint attempts
        timestamp expires_at
        timestamp used_at
    }
    CATEGORIES {
        bigint id PK
        string name
        string slug UK
    }
    TRIP_PACKAGES {
        bigint id PK
        bigint category_id FK
        string title
        string destination
        date departure_date
        time departure_time
        date return_date
        time return_time
        decimal price
        int quota
        string meeting_point
        time meeting_time
        string whatsapp_group_link
        enum status
        boolean is_published
        bigint created_by FK
    }
    TRIP_REGISTRATIONS {
        bigint id PK
        string registration_code UK
        bigint user_id FK
        bigint trip_package_id FK
        string participant_name
        string nik
        decimal amount
        enum status
        timestamp expires_at
        enum refund_status
    }
    TRANSACTIONS {
        bigint id PK
        bigint trip_registration_id FK
        string midtrans_order_id UK
        decimal gross_amount
        enum status
    }
    TRIP_ANNOUNCEMENTS {
        bigint id PK
        bigint trip_package_id FK
        string title
        text body
    }

    USERS ||--o{ TRIP_REGISTRATIONS : "mendaftar"
    CATEGORIES ||--o{ TRIP_PACKAGES : "mengelompokkan"
    TRIP_PACKAGES ||--o{ TRIP_REGISTRATIONS : "diikuti"
    TRIP_REGISTRATIONS ||--o{ TRANSACTIONS : "dibayar lewat"
    TRIP_PACKAGES ||--o{ TRIP_ANNOUNCEMENTS : "memiliki"
```

`otp_codes` sengaja tidak punya relasi FK, karena OTP dikaitkan lewat email sebelum akun dibuat.

---

## 12. Arsitektur & Service Layer

```
Tahap 1:  Browser ─▶ Web Controller ─┐
           Android ─▶ API Controller ─┼─▶ Service ─▶ Model ─▶ MySQL
                                      │               └──▶ Midtrans / SMTP
Tahap 2:  Browser ─▶ Web Controller ─┘  (Web User Blade dilengkapi)
```

| Service | Tanggung jawab |
|---|---|
| `OtpService` | Buat dan kirim OTP, validasi, rate limit, buat akun saat verifikasi, tolak email admin/nonaktif secara senyap |
| `TripService` | Hitung sisa slot, filter katalog, ubah status trip, tandai refund saat dibatalkan |
| `RegistrationService` | Buat pendaftaran dalam transaksi + lock, cek duplikat, batal, kode unik |
| `PaymentService` | Buat Snap token, proses webhook, idempotensi, update status, sinkron status (Status API), pembayaran terlambat |

Aturan: controller hanya validasi request, memanggil service, dan mengembalikan view/JSON.

---

## 13. Route

### 13.1 Web (Tahap 1 — Admin + Katalog Publik saja)
| Method | Path | Deskripsi | Akses |
|---|---|---|---|
| GET | `/` | Katalog trip (publik) | Publik |
| GET | `/trips/{slug}` | Detail trip (publik) | Publik |
| GET/POST | `/admin/login` | Login admin | Guest |
| GET | `/admin/dashboard` | Dashboard | Admin |
| Resource | `/admin/categories` | CRUD kategori | Admin |
| Resource | `/admin/trips` | CRUD trip | Admin |
| POST | `/admin/trips/{id}/status` | Ubah status trip | Admin |
| GET | `/admin/trips/{id}/registrations` | Daftar peserta | Admin |
| GET | `/admin/trips/{id}/registrations/print` | Halaman cetak | Admin |
| GET | `/admin/trips/{id}/registrations/export` | CSV | Admin |
| GET | `/admin/registrations` | Daftar pendaftar global | Admin |
| GET | `/admin/registrations/{id}` | Detail pendaftaran | Admin |
| POST | `/admin/registrations/{id}/refund` | Catat refund manual | Admin |
| Resource | `/admin/trips/{id}/announcements` | Pengumuman | Admin |
| GET | `/admin/users` | Kelola user | Admin |
| POST | `/payment/callback` | Webhook Midtrans | Publik (signature) |

> Catatan: Route user web seperti `/login`, `/my-trips`, `/profile`, `/trips/{slug}/register`, dan pembayaran via web **ditunda ke Tahap 2**. Di Tahap 1, semua aksi user dilakukan via Android.

### 13.2 API (Tahap 1, Sanctum — wajib selesai untuk Android)
| Method | Path | Deskripsi |
|---|---|---|
| POST | `/api/auth/otp/request` | Minta kode OTP |
| POST | `/api/auth/otp/verify` | Verifikasi, kembalikan token |
| POST | `/api/auth/logout` | Cabut token |
| GET | `/api/trips` | Katalog (filter, search) |
| GET | `/api/trips/{id}` | Detail trip |
| GET | `/api/categories` | Daftar kategori (untuk filter) |
| POST | `/api/registrations` | Daftar (JSON, tanpa upload) |
| GET | `/api/registrations` | Riwayat milik user |
| GET | `/api/registrations/{id}` | Detail + info koordinasi |
| POST | `/api/registrations/{id}/pay` | Kembalikan Snap token / redirect URL |
| POST | `/api/registrations/{id}/cancel` | Batalkan |
| POST | `/api/registrations/{id}/check-payment` | Sinkron status pembayaran |
| GET/PUT | `/api/profile` | Lihat dan ubah profil |
| GET | `/api/trips/{id}/announcements` | Pengumuman (peserta terdaftar) |

Catatan: URL foto sampul dikembalikan sebagai URL absolut.

Format respons JSON standar:
```json
{ "success": true, "data": { }, "message": "Pendaftaran berhasil dibuat" }
```

---

## 14. Security

- OTP disimpan sebagai hash, kedaluwarsa 5 menit, maksimal 5 percobaan, rate limit kirim ulang.
- Pesan error OTP tidak membocorkan apakah email terdaftar atau tidak. Respons permintaan OTP selalu sama untuk email terdaftar, belum terdaftar, nonaktif, dan admin.
- Login admin dibatasi 5 percobaan per menit; session di-regenerate setelah login.
- Admin dan user memakai guard/halaman login terpisah; middleware role membatasi route admin.
- NIK disimpan terenkripsi (cast `encrypted`, kunci dari `APP_KEY`; jangan mengganti `APP_KEY` setelah ada data). Tidak ada penyimpanan foto identitas.
- NIK hanya tampil di halaman admin dan halaman cetak; tidak masuk log aplikasi.
- Webhook Midtrans wajib lolos validasi `signature_key`.
- NIK tidak ditampilkan di halaman publik.
- CSRF aktif untuk semua form web (webhook dikecualikan).

---

## 15. Acceptance Criteria

1. User masuk lewat OTP email; kode salah 5 kali atau kedaluwarsa ditolak.
2. Admin dapat membuat dan mempublish paket trip; trip muncul di katalog dengan sisa slot yang benar.
3. User dapat mendaftar dengan data peserta (termasuk NIK), lalu membayar lewat Midtrans Sandbox.
4. Setelah webhook `settlement`, status pendaftaran berubah menjadi `terdaftar` tanpa aksi manual.
5. Dua pendaftaran bersamaan untuk slot terakhir hanya menghasilkan satu yang berhasil.
6. Pendaftaran yang tidak dibayar dalam 60 menit menjadi `kadaluarsa` dan slotnya terlepas (setelah masa tenggang 5 menit).
7. Link WhatsApp dan pengumuman hanya terlihat oleh peserta berstatus `terdaftar`.
8. Admin dapat melihat daftar peserta (termasuk NIK) dan mencetak daftar peserta.
9. Saat trip dibatalkan, peserta terdaftar ditandai `perlu_refund` dan admin dapat mencatat `sudah_refund`.
10. Dashboard menampilkan pendapatan dan statistik dengan benar.
11. Pembayaran `settlement` yang terlambat memulihkan pendaftaran jika slot ada; jika slot habis, pendaftaran ditandai `perlu_refund`.
12. Email admin atau akun nonaktif tidak dapat login OTP, dan respons permintaan OTP tidak berbeda dengan email biasa.
13. **Tahap 2:** Seluruh endpoint di 13.2 berfungsi dan dapat dipakai aplikasi Android tanpa mengubah logika bisnis.

---

## 16. Pengembangan Lanjutan (Backlog)

- Skema DP + pelunasan (dua transaksi per pendaftaran)
- Pendaftaran multi-peserta
- Notifikasi push via Firebase (bersama Tahap 2)
- Refund otomatis lewat Midtrans API
- Multi-penyelenggara
- Retensi data: anonimisasi/penghapusan NIK setelah trip selesai
- Upload KTP opsional per trip bila penyelenggara membutuhkan verifikasi (mis. izin taman nasional)

---

## 17. Document Control

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0.0 | Oktober 2026 | Penulisan ulang total untuk tema OpenTrip. Menggantikan Basecamp PRD dan Architecture Update. |
| 1.1.0 | Oktober 2026 | Hapus upload foto KTP (NIK diketik, terenkripsi). OTP tidak membocorkan status email, menolak email admin/nonaktif. Pembayaran terlambat (FR-PAY-07) dan Cek Status Midtrans (FR-PAY-08). Halaman Profil. Daftar pendaftar global. Pendapatan dashboard menjadi bersih. Throttle login admin. Endpoint API tambahan. |
| 1.2.0 | Oktober 2026 | **Perubahan urutan tahap:** Android User dipindahkan ke Tahap 1 (bukan Tahap 2). REST API + Sanctum wajib selesai di Tahap 1. Web User (Blade) hanya katalog publik di Tahap 1; versi lengkapnya dikerjakan di Tahap 2. |
