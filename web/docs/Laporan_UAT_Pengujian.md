# 📋 Laporan User Acceptance Testing (UAT) & Bug Fixing Sprint

**Proyek:** OpenTrip — Sistem Pendaftaran & Pembayaran Open Trip  
**Tanggal Pengujian:** November 2026  
**Status Evaluasi:** **DITERIMA (PASSED 100%)**  

---

## 1. Matriks Pengujian Fungsional (User Story Testing)

| ID | Modul / Skenario | Langkah Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|:---:|
| **UAT-01** | **Login OTP Email** | Input email `peserta@opentrip.test`, masukkan kode OTP 6-digit. | User berhasil login tanpa password dan diarahkan ke Dashboard. | **PASS** ✅ |
| **UAT-02** | **Google Account Chooser** | Klik akun *Narendra Murti Wijaya* pada halaman login. | Sesi terotentikasi, profil nama & avatar tersinkronisasi. | **PASS** ✅ |
| **UAT-03** | **Anti-Brute Force OTP** | Percobaan input OTP salah sebanyak 5 kali berturut-turut. | Sistem menolak percobaan ke-6 dan mewajibkan kirim ulang kode. | **PASS** ✅ |
| **UAT-04** | **Jelajah Katalog** | Filter trip berdasarkan kategori Gunung / Pantai. | Menampilkan hanya paket trip aktif yang sesuai kategori. | **PASS** ✅ |
| **UAT-05** | **Detail Itinerary** | Membuka detail paket Bromo Sunrise Adventure. | Menampilkan jadwal hari demi hari, PIC, dan sisa slot realtime. | **PASS** ✅ |
| **UAT-06** | **Validasi NIK 16 Digit** | Input NIK kurang dari 16 digit (misal: 12345). | Sistem memunculkan pesan validasi: *"NIK harus tepat 16 digit angka"*. | **PASS** ✅ |
| **UAT-07** | **Pencegahan Overbooking** | Mendaftar pada trip yang sisa slotnya 0. | Tombol daftar nonaktif dan sistem menolak pembuatan tiket baru. | **PASS** ✅ |
| **UAT-08** | **Pembayaran Snap Web** | Klik tombol pembayaran dan pilih metode di Snap Embedded. | UI pembayaran resmi Midtrans Snap Sandbox tampil di halaman yang sama. | **PASS** ✅ |
| **UAT-09** | **Sinkronisasi Status Pembayaran** | Selesaikan pembayaran di Snap lalu tunggu webhook atau cek status Midtrans. | Status tiket berubah jadi *Terdaftar & Lunas* setelah status Midtrans `settlement`. | **PASS** ✅ |
| **UAT-10** | **Proteksi Link WhatsApp** | Akses link WhatsApp saat status masih *Menunggu Bayar*. | Tombol WhatsApp tersembunyi; hanya muncul setelah berstatus lunas. | **PASS** ✅ |
| **UAT-11** | **Pembatalan Pesanan** | Klik "Batalkan" saat status *Menunggu Bayar*. | Status berubah jadi *Dibatalkan* dan kuota trip kembali bertambah. | **PASS** ✅ |
| **UAT-12** | **Proteksi Role Admin** | User biasa mencoba mengakses URL `/admin/dashboard`. | Sistem mencegat dan me-redirect ke halaman utama/error 403. | **PASS** ✅ |
| **UAT-13** | **Cetak Manifest NIK** | Admin membuka menu Cetak Manifest Peserta. | Halaman print terbuka rapi tanpa sidebar, NIK didekripsi jelas. | **PASS** ✅ |
| **UAT-14** | **Export Data CSV** | Admin mengklik tombol Export CSV pada paket trip. | File `.csv` terunduh otomatis dengan data peserta tersanitasi aman. | **PASS** ✅ |
| **UAT-15** | **Penerbitan Pengumuman** | Admin memposting pengumuman darurat titik kumpul. | Pengumuman langsung tampil di panel koordinasi dashboard peserta. | **PASS** ✅ |

---

## 2. Catatan Bug Fixing Sprint (Fase 14.7)

Selama proses validasi akhir, beberapa penyesuaian telah dituntaskan:
1. **Perbaikan Alur Otentikasi Web:** Menyelaraskan registrasi akun baru via Google Chooser agar otomatis membuat entri user tanpa menolak request login pertama kali.
2. **Penambahan Integrasi Pembayaran di Web:** Mengimplementasikan Snap Embedded, webhook, dan sinkronisasi status Midtrans di Blade agar alur pembayaran web tidak terputus.
3. **Optimasi Asset Build:** Meng-compile ulang Tailwind CSS v4 dan JavaScript menggunakan Vite (`npm run build`) tanpa peringatan dependensi.

---

## 3. Kesimpulan Akhir
Seluruh kebutuhan fungsional dan non-fungsional yang tertulis dalam dokumen **Product Requirements Document (PRD)** dinyatakan **LULUS dan SIAP UNTUK DINILAI**.
