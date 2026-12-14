# Alur Logika Pemesanan Open Trip

Dokumen ini menjelaskan alur logika program dari pemilihan trip sampai tiket terbit.
Dipakai untuk memenuhi komponen penilaian **1.3 Membuat alur logika pemrograman**
dan **2.1 Menerapkan hasil pemodelan ke dalam pengembangan program**.

- Diagram gambar: [`diagrams/alur-logika-pemesanan.svg`](diagrams/alur-logika-pemesanan.svg)
- Diagram sumber (Mermaid) ada di bawah dokumen ini.
- State machine status pendaftaran juga ada di [`OpenTrip_PRD.md`](OpenTrip_PRD.md) bagian 9.

## Diagram

```mermaid
flowchart TD
    A([Mulai]) --> B[User memilih paket trip]
    B --> C[Isi data peserta<br/>validasi NIK 16 digit & kontak darurat]
    C --> D{Sisa kuota > 0?}
    D -- Tidak --> E([Tolak: kuota penuh])
    D -- Ya --> F[Simpan pendaftaran<br/>status menunggu_bayar<br/>expires_at = 60 menit]
    F --> G{Dibayar <= 60 menit?}
    G -- Tidak --> H([Kadaluarsa<br/>slot dilepas])
    G -- Ya --> I[Midtrans Snap<br/>QRIS / GoPay / VA]
    I --> J{Status settlement?}
    J -- Tidak --> K[Pending<br/>polling / cek status]
    J -- Ya --> L[Status terdaftar<br/>paid_at diisi]
    L --> M([E-tiket, manifest,<br/>grup WhatsApp peserta])

    N[Admin membatalkan trip] --> O[Peserta terdaftar -> dibatalkan<br/>refund_status = perlu_refund]
```

## Penjelasan tiap tahap

1. **Pilih trip** — katalog hanya menampilkan trip `dibuka` dan `published`.
2. **Isi data** — NIK wajib tepat 16 digit, nomor HP dan kontak darurat wajib diisi.
3. **Cek kuota** — server menghitung sisa slot di dalam transaction dan mengunci
   baris trip (`lockForUpdate`) agar dua pendaftar terakhir tidak menyebabkan overbooking.
4. **Simpan pendaftaran** — status `menunggu_bayar`, `expires_at` = sekarang + 60 menit.
   Slot ditahan selama jendela pembayaran.
5. **Batas bayar** — jika lewat 60 menit (plus masa tenggang 5 menit), status menjadi
   `kadaluarsa` dan slot dilepas otomatis.
6. **Pembayaran** — Midtrans Snap membuat transaksi. Status akhir ditentukan oleh
   webhook atau tombol “Cek Status Pembayaran” (polling ke Midtrans).
7. **Settlement** — pendaftaran menjadi `terdaftar`, `paid_at` diisi, e-tiket, manifest,
   dan grup WhatsApp aktif.
8. **Pembayaran telat** — jika `settlement` datang setelah pendaftaran batal/kadaluarsa:
   slot masih ada → dipulihkan; slot habis/trip batal → `refund_status = perlu_refund`.
9. **Trip dibatalkan admin** — semua peserta lunas menjadi `dibatalkan` +
   `perlu_refund`; peserta yang belum bayar langsung `dibatalkan`.
10. **Trigger database** — setiap perubahan status pendaftaran dicatat otomatis ke
    `registration_status_logs`.

## Commit & rollback

Semua langkah yang mengubah beberapa tabel sekaligus dibungkus `DB::transaction()`:

- `app/Services/RegistrationService.php` — pembuatan pendaftaran + cek kuota.
- `app/Services/PaymentService.php` — update transaksi + status pendaftaran.
- `app/Services/TripService.php` — pembatalan trip + update semua peserta.

Jika salah satu langkah gagal, seluruh perubahan di-rollback sehingga tidak ada data
setengah jadi (misalnya transaksi tercatat lunas tetapi status peserta belum berubah).
