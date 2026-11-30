# OpenTrip — UI/UX Design Guideline

**Version:** 1.1.0
**Project:** UKK SMK Rekayasa Perangkat Lunak
**Stack:** Laravel 12 · Blade · Tailwind CSS v4 (Web) · Kotlin (Android, Tahap 1)
**Last Updated:** Oktober 2026

> Dokumen ini adalah satu-satunya acuan keputusan UI/UX OpenTrip. Dokumen ini **menggantikan** `Basecamp_UI_Guideline.md`. Struktur komponen dan sistem desain dipertahankan, **palet warna diganti** ke teal + orange sesuai tema travel.
>
> Data, status, dan istilah mengikuti `OpenTrip_PRD.md`. Referensi visual (Parking dan DashIQ) hanya dipakai untuk **tata letak**, bukan warna, font, atau istilah.

---

## 1. Brand Identity

### 1.1 Kepribadian
OpenTrip adalah platform pendaftaran open trip yang terasa **ringan, terpercaya, dan penuh semangat jalan-jalan**.

| Atribut | Ekspresi |
|---|---|
| **Terpercaya** | Status pembayaran dan kuota selalu jelas, tidak ada ambiguitas |
| **Bersemangat** | Aksen oranye hangat, foto destinasi besar |
| **Praktis** | Satu aksi utama per layar, alur daftar pendek |
| **Modern** | Bersih, banyak ruang kosong, bukan tampilan toko online lawas |

### 1.2 Prinsip Desain
1. **Kejelasan di atas segalanya.** Label Bahasa Indonesia yang lugas.
2. **Progressive disclosure.** Alur daftar 3 langkah: Pilih trip → Data peserta → Ringkasan & bayar.
3. **Kepadatan sesuai peran.** User: lapang, visual, fokus satu tugas. Admin: padat data, mudah difilter.
4. **Status dan kuota selalu terlihat.** Badge status dan indikator slot ada di setiap kartu/baris.
5. **Mobile-first untuk User (Android utama di Tahap 1, Web User Blade di Tahap 2), desktop-first untuk Admin.**

### 1.3 Arah Visual
- Foto destinasi sebagai elemen utama kartu trip
- Permukaan putih dan krem hangat, struktur abu-abu hangat (stone)
- Teal sebagai warna primer, oranye sebagai aksen tindakan
- Kartu dengan bayangan lembut

**Hindari:** gradien mencolok, lebih dari dua warna aksen per halaman, radius berlebihan, nuansa biru korporat.

---

## 2. Color System & Design Language (Ocean Horizon SaaS)

Admin UI OpenTrip mengadopsi sistem desain **Ocean Horizon SaaS** yang merujuk pada `stitch_opentrip_admin_dashboard_design`. Sistem warna didefinisikan di `@theme` Tailwind CSS v4 (`resources/css/app.css`):

### 2.1 Brand & Surface Palette
- **Background / Surface:** `#f8f9ff` (`surface` / `background`)
- **Card / Surface Container Lowest:** `#ffffff` (`surface-container-lowest`)
- **Primary Ocean Blue:** `#005da6` (`primary`) / `#0076d0` (`primary-container`)
- **Secondary Sea Marine:** `#006688` (`secondary`) / `#c1e8ff` (`secondary-fixed`)
- **Tertiary Fresh Teal:** `#00685d` (`tertiary`) / `#74f8e4` (`tertiary-fixed`)
- **Error / Danger Coral:** `#ba1a1a` (`error`) / `#ffdad6` (`error-container`)
- **Text Headings / Inverse Surface:** `#19324d` (`inverse-surface`)
- **Text Body / Muted:** `#404752` (`on-surface-variant`) / `#707784` (`outline`)

### 2.2 Typography & Iconography
- **Font Utama:** `Plus Jakarta Sans` (400, 600, 700, 800)
- **Monospace:** `JetBrains Mono` untuk kode pendaftaran, NIK, dan tanggal jam.
- **Icon Set:** Google `Material Symbols Outlined`.

---

## 3. Komponen Desain Admin (Stitch Design Reference)

1. **Dashboard Utama:** Welcome Banner dengan gradient blur, Spotlight Widget Destinasi Terpopuler, 4 Quick Stat KPI cards, Tabel Reservasi Real-Time, dan Widget Okupansi Kuota.
2. **Manajemen Open Trip:** Header dengan Live Editor badge, Quick Status Pill Counters, Search & Filter Toolbar, serta Grid Kartu Destinasi Sinematik.
3. **Form Open Trip:** Terbagi ke 4 section terstruktur (Informasi Dasar, Jadwal & Kuota, Koordinasi & Media, dan Publikasi).
4. **Pemesanan & Reservasi:** 4 Quick Status KPI cards (Total, Menunggu Bayar, Terkonfirmasi, Batal), Search & Multi-filter, serta tabel detail transaksi.

---

## 4. Spacing, Radius, Shadow

Skala 4px (Tailwind default).

| Konteks | Nilai |
|---|---|
| Padding kartu | `p-6` |
| Gap grid | `gap-4` (mobile) / `gap-6` (desktop) |
| Padding input | `px-4 py-2.5` |
| Jarak antar section | `mb-8` |

```css
--radius-sm: 6px;   /* badge */
--radius-md: 8px;   /* input, tombol */
--radius-lg: 12px;  /* kartu */
--radius-xl: 16px;  /* modal, panel */
--shadow-card:     0 1px 3px rgba(28,25,23,0.08), 0 1px 2px rgba(28,25,23,0.04);
--shadow-elevated: 0 4px 12px rgba(28,25,23,0.10);
```

---

## 5. Layout

- **Web User:** max-width 1200px, di tengah, navbar atas.
- **Web Admin:** sidebar tetap 260px (`stone-800`) + konten fluid.
- **Grid kartu trip:** 4 kolom (desktop) → 2 (tablet) → 1 (mobile).
- **Form pendaftaran:** satu kolom, indikator langkah di atas.

---

## 6. Navigasi

**Navbar User (web):** Logo OpenTrip — Katalog — Trip Saya — [Masuk / Avatar + menu (Profil, Keluar)]

**Sidebar Admin:**
- Dashboard
- Paket Trip
- Kategori
- Pendaftar (badge: jumlah `menunggu_bayar`), daftar global lintas trip
- Pengguna

Pengumuman dikelola per trip dari menu aksi kartu trip (Paket Trip → Pengumuman), tidak ada di sidebar.

Android (Tahap 1): bottom navigation dengan Beranda, Trip Saya, Profil.
Web User (Tahap 2): Navbar User (web): Logo OpenTrip — Katalog — Trip Saya — [Masuk / Avatar + menu (Profil, Keluar)]

---

## 7. Komponen

### 7.1 Tombol
| Varian | Style | Pemakaian |
|---|---|---|
| Primary | `primary-600`, teks putih, hover `primary-700` | Aksi utama (Lanjut, Simpan) |
| CTA | `accent-600`, teks putih | "Daftar Sekarang", "Bayar Sekarang" |
| Secondary | Border `stone-300`, teks `stone-700` | Batal, Kembali |
| Danger | `danger-700`, teks putih | Batalkan trip, hapus |
| Ghost | Tanpa border, teks `primary-600` | Lihat detail |

Radius `md`, padding `px-4 py-2.5`, weight 600. Tidak full-width di desktop kecuali form login.

### 7.2 Kartu Trip
Susunan: foto sampul (rasio 4:3) → badge kategori → judul → destinasi (ikon `map-pin`) → tanggal berangkat (ikon `calendar`) → harga (tebal, `primary-700`) → **indikator slot**.

**Indikator slot:**
| Kondisi | Tampilan |
|---|---|
| Sisa > 20% kuota | Teks `stone-500`: "Sisa 12 slot" |
| Sisa ≤ 20% | Badge `accent-100` + teks `accent-700`: "Hampir penuh · sisa 3" |
| Sisa 0 | Badge `stone-200`: "Penuh"; tombol daftar dinonaktifkan |

Bar kecil progres terisi (`primary-500` di atas `stone-200`) boleh ditambahkan di detail trip.

### 7.3 Status Badge
Pill (`radius-sm`), latar pucat, teks pekat. Satu komponen Blade `<x-status-badge>`.

### 7.4 Input OTP
- Enam kotak angka terpisah, fokus otomatis maju saat mengetik, mendukung tempel (paste).
- Pesan di bawah: "Jika email valid, kode telah dikirim. Berlaku 5 menit." (sama untuk semua email, tanpa field nama)
- Tautan "Kirim ulang kode" nonaktif dengan hitung mundur 60 detik.
- Error: "Kode salah atau sudah kedaluwarsa." (tidak menyebut apakah email terdaftar).

### 7.5 Input NIK
- Input teks numerik 16 digit (`inputmode="numeric"`, hanya angka), dengan penghitung digit kecil (mis. "12/16").
- Teks bantu: "NIK dipakai untuk manifest perjalanan dan hanya terlihat oleh penyelenggara trip."
- Error: "NIK harus 16 digit angka."
- Tidak ada upload foto KTP.

### 7.6 Ringkasan Pembayaran
```
Trip                      Gunung Bromo Sunrise
Tanggal                   15–16 Nov 2026
Peserta                   Rina Wulandari
─────────────────────────────────────────
Total Pembayaran          Rp450.000
```
Di bawahnya: penghitung waktu "Selesaikan pembayaran sebelum 14.35 WIB" dan tombol CTA "Bayar Sekarang". Jika popup Snap ditutup tanpa konfirmasi, tampilkan tombol Ghost "Cek Status Pembayaran".

### 7.7 Step Progress (Admin detail pendaftaran dan User "Trip Saya")
Horizontal, empat langkah: **Daftar → Bayar → Terdaftar → Trip Selesai**. Langkah selesai: `primary-600`; langkah aktif: tebal; langkah berikutnya: `stone-400`. Jika dibatalkan/kedaluwarsa, langkah berhenti dan diberi warna `danger-700`.

### 7.8 Panel Koordinasi (User, halaman "Trip Saya")
Kartu berisi: titik kumpul, jam kumpul, barang bawaan, kontak PIC, tombol "Gabung Grup WhatsApp" (hanya jika `terdaftar`), lalu daftar pengumuman terbaru dengan badge "Baru" untuk pengumuman < 48 jam.

### 7.9 Banner Status
- Trip dibatalkan: banner `danger-100` di atas halaman, "Trip dibatalkan. Pengembalian dana akan diproses penyelenggara."
- Trip berlangsung: banner `info-100`.
- Pembayaran terlambat tidak bisa dipulihkan (slot sudah penuh): banner `warning-100`, "Pembayaran Anda diterima setelah batas waktu dan slot sudah penuh. Pengembalian dana akan diproses penyelenggara."

### 7.10 Form Umum
Label di atas input, error di bawah input (`danger-700`), focus ring `primary-600`. Pesan validasi Bahasa Indonesia.

---

## 8. Sistem Status

### Pendaftaran
| Status | Warna | Label |
|---|---|---|
| menunggu_bayar | Warning | Menunggu Pembayaran |
| terdaftar | Success | Terdaftar |
| dibatalkan | Danger | Dibatalkan |
| kadaluarsa | Danger | Kedaluwarsa |

### Trip
| Status | Warna | Label |
|---|---|---|
| dibuka | Success | Dibuka |
| berlangsung | Info | Berlangsung |
| selesai | Stone (netral) | Selesai |
| dibatalkan | Danger | Dibatalkan |

### Refund
| refund_status | Warna | Label |
|---|---|---|
| perlu_refund | Warning | Perlu Refund |
| sudah_refund | Success | Sudah Refund |

Pendaftaran `kadaluarsa` dengan `refund_status = perlu_refund` (pembayaran terlambat) menampilkan dua badge: "Kedaluwarsa" dan "Perlu Refund".

---

## 9. Halaman Admin — Pemetaan Referensi Layout

Warna dan font **selalu** dari dokumen ini.

| Halaman Admin | Referensi layout | Isi OpenTrip |
|---|---|---|
| Dashboard | Kartu statistik atas + grafik | Pendapatan bersih bulan ini, trip akan berangkat, total peserta, trip hampir penuh; grafik pendapatan bulanan; tabel pendaftar terbaru |
| **Paket Trip** (grid) | **DashIQ — Listing** (grid kartu) | Kartu: foto, judul, kategori, tanggal, harga, sisa slot, status trip, menu aksi |
| **Daftar Pendaftar** | **Parking — All Bookings** (tabel + filter checkbox multi-select) | Kolom: kode, status (badge), nama peserta, trip, tanggal daftar, jumlah bayar. Filter status multi-select, filter trip (hanya global), pencarian nama/kode. Tersedia global (`/admin/registrations`) dan per trip |
| **Detail Pendaftaran** | **Parking — Booking Detail** (step progress + dua kolom) | Atas: step progress. Kiri: data peserta (termasuk NIK), kontak darurat. Kanan: ringkasan trip, informasi pembayaran, aksi |
| Form Trip | Form dua kolom | Kiri: data utama. Kanan: koordinasi (titik kumpul, jam, barang bawaan, PIC, link WhatsApp) |
| Pengumuman (per trip) | Tabel sederhana + form | Diakses dari menu aksi trip. Daftar judul + tanggal, tombol Tambah/Ubah/Hapus |
| Daftar Peserta Cetak | Tabel polos, tanpa sidebar | Cocok dicetak A4; memuat NIK, jadi hanya bisa dibuka admin |

**Dibuang dari referensi:** peta tracking, bidding/deals, parking space, layanan tambahan.

---

## 10. Halaman Web User (Tahap 2 — Blade lengkap)

> Halaman-halaman berikut dikerjakan lengkap di **Tahap 2**. Di Tahap 1, web hanya menampilkan katalog publik dan detail trip (tanpa login, daftar, bayar).

| Halaman | Isi |
|---|---|
| Katalog `/` | Hero singkat, filter kategori (chip), pencarian, grid kartu trip |
| Detail trip | Foto besar, judul, kategori, tanggal, harga, sisa slot, deskripsi, itinerary per hari, info koordinasi dasar, CTA "Daftar Sekarang" (menempel di bawah pada mobile) |
| Login | Satu kolom: email → kode OTP |
| Form daftar | Indikator 3 langkah (Pilih trip → Data peserta → Ringkasan & bayar); form data peserta: nama, NIK, no. HP, kontak darurat |
| Ringkasan & bayar | Ringkasan pembayaran + Snap popup |
| Trip Saya | Daftar kartu pendaftaran + status; detail memuat step progress dan panel koordinasi |
| Profil | Nama (dapat diubah), email (hanya tampil), no. HP (dapat diubah), tombol Keluar |

---

## 11. Responsif

| Breakpoint | Perilaku |
|---|---|
| < 640px | 1 kolom; sidebar admin menjadi hamburger; CTA menempel di bawah layar |
| 640–1024px | 2 kolom katalog; sidebar admin collapsible |
| > 1024px | Layout penuh |

Tabel admin pada layar kecil boleh di-scroll horizontal.

---

## 12. Konvensi Blade

- Komponen di `resources/views/components/`: `<x-status-badge>`, `<x-trip-card>`, `<x-slot-indicator>`, `<x-otp-input>`, `<x-step-progress>`.
- Layout: `layouts/app.blade.php` (user), `layouts/admin.blade.php` (admin), `layouts/print.blade.php` (cetak).
- Partial form di `resources/views/{modul}/partials/`.
- Satu sumber warna: token di `app.css`. Jangan menulis hex langsung di Blade.

---

## 13. Ikon

**Lucide Icons.** Saran: `mountain` (gunung), `waves` (pantai), `building-2` (kota), `map-pin` (lokasi), `calendar`, `users` (kuota), `shield-check` (privasi data), `user` (profil), `credit-card`, `megaphone` (pengumuman), `message-circle` (WhatsApp).

---

## 14. Android (Tahap 2)

- Palet **sama persis** (teal, orange, stone). Petakan ke tema Material 3: `primary = #0D9488`, `tertiary/CTA = #EA580C`, `background = #FAFAF9`.
- Font Inter (opsional; system font diterima).
- Komponen mengikuti pola web: kartu trip dengan indikator slot, input OTP enam kotak, input NIK numerik, step progress di detail pendaftaran, panel koordinasi.
- Pembayaran: Snap dibuka lewat WebView atau browser eksternal, lalu aplikasi memuat ulang status pendaftaran.
- Bottom navigation: Beranda, Trip Saya, Profil (Profil = nama, email, no. HP, tombol Keluar).
- **Android dikerjakan di Tahap 1** bersama Web Admin dan REST API.

---

*Menggantikan Basecamp UI Guideline. Berlaku bersama OpenTrip_PRD.md dan OpenTrip_Task_Breakdown.md.*
