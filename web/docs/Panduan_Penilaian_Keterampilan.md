# Panduan Penilaian Aspek Keterampilan (UKK RPL)

Dokumen ini memetakan setiap komponen pada **Form Penilaian Aspek Keterampilan**
ke fitur, file, dan langkah demo di project OpenTrip/Tripwise.

> Catatan: form yang dipindai berhenti di komponen **Proses**. Jika ada halaman 2
> (komponen **Produk** dan **Sikap Kerja**), bagian itu belum tercakup di dokumen ini.

## 1. Cara membuka demo SQL

1. Login admin: `admin@opentrip.test` / `password123`.
2. Di sidebar kiri klik **“Demo SQL (Penilaian)”**, atau buka langsung
   `http://127.0.0.1:8765/admin/sql-demo`.
3. Halaman berisi tiga bagian: **Function**, **Stored Procedure**, dan **Trigger**.

Objek SQL dibuat oleh migration:

```
web/database/migrations/2026_12_04_000000_create_sql_assessment_objects.php
```

Isi objek:

| Objek | Nama | Fungsi |
|---|---|---|
| Function | `fn_sisa_kuota(p_trip_id)` | Menghitung sisa kuota langsung di MySQL (kuota − peserta lunas − menunggu bayar yang masih aktif). |
| Procedure | `sp_ringkasan_trip(p_trip_id)` | Mengembalikan satu baris ringkasan: peserta lunas, menunggu bayar, dibatalkan, sisa kuota. |
| Trigger | `trg_trip_registration_status_log` | Setiap `UPDATE` status pada `trip_registrations` otomatis menulis baris ke `registration_status_logs`. |
| Tabel | `registration_status_logs` | Menyimpan riwayat perubahan status (status lama, status baru, waktu). |

Halaman demo: `web/app/Http/Controllers/Admin/SqlDemoController.php`
dan `web/resources/views/admin/sql-demo/index.blade.php`.

## 2. Naskah demo 5 menit (yang bisa diucapkan)

### Function (2.9)
> “Ini function MySQL `fn_sisa_kuota`. Saya kirim id trip, function menghitung sendiri
> sisa kuota dari tabel pendaftaran. Hasilnya sama dengan perhitungan aplikasi, tapi
> seluruh logikanya berjalan di database. Di tabel ini terlihat kuota 15, peserta lunas
> 1, menunggu bayar 1, jadi sisa 14.”

### Stored Procedure (2.8)
> “Ini stored procedure `sp_ringkasan_trip`. Saya pilih trip lalu jalankan `CALL
> sp_ringkasan_trip(id)`. Procedure mengembalikan satu baris rekap: jumlah peserta
> lunas, menunggu bayar, dibatalkan, dan sisa kuota. Jadi admin tidak perlu menjalankan
> empat query terpisah.”

### Trigger (2.10)
> “Ini trigger pada tabel pendaftaran. Setiap status peserta berubah — misalnya dari
> menunggu bayar menjadi terdaftar — database otomatis menulis log ke tabel
> `registration_status_logs`. Tidak ada kode PHP yang menulis log ini; semuanya dari
> trigger.”

Langkah membuktikan trigger:

1. Buka **Pemesanan & Reservasi** → pilih satu peserta → **Edit**.
2. Ubah status (misalnya `Menunggu Pembayaran` → `Terdaftar`), simpan.
3. Kembali ke **Demo SQL**, muat ulang halaman.
4. Baris baru muncul di tabel trigger: status lama, status baru, dan waktunya.

> Lakukan pada data demo, bukan data yang akan dipakai presentasi.

### Menunjukkan objek di phpMyAdmin / MySQL

Buka phpMyAdmin → database `opentrip` → tab **SQL**, lalu jalankan:

```sql
SHOW CREATE FUNCTION fn_sisa_kuota;
SHOW CREATE PROCEDURE sp_ringkasan_trip;
SHOW CREATE TRIGGER trg_trip_registration_status_log;
SELECT fn_sisa_kuota(1);
CALL sp_ringkasan_trip(1);
SELECT * FROM registration_status_logs ORDER BY id DESC LIMIT 10;
```

## 3. Pemetaan rubrik

| No | Komponen | Status | Bukti / cara menunjukkan |
|---|---|---|---|
| 1.1 | Instalasi software tools | Terpenuhi | Laragon (PHP 8.2, MySQL 8.4), Composer, Node/Vite, Android Studio + Gradle. Tunjukkan `composer.json`, `package.json`, `apk/gradle/`, `docs/DEPLOYMENT.md`. |
| 1.2 | Pengaturan software tools | Terpenuhi | `.env` (DB, SMTP, Midtrans), `config/midtrans.php`, `apk/local.properties`, `build.gradle.kts`, konfigurasi cleartext API lokal. |
| 1.3 | Alur logika pemrograman | Terpenuhi | `docs/ALUR_LOGIKA.md` + `docs/diagrams/alur-logika-pemesanan.svg` + state machine di `OpenTrip_PRD.md` bagian 9. |
| 2.1 | Pemodelan → pengembangan | Terpenuhi | ERD `OpenTrip_PRD.md` bagian 11; migration tabel `trip_packages`, `trip_registrations`, `transactions`; model & relasi Eloquent. |
| 2.2 | Struktur data & akses | Terpenuhi | Relasi `hasMany`/`belongsTo` (`TripPackage`, `TripRegistration`, `Transaction`), Collection, DTO/data class Kotlin (`Dtos.kt`). |
| 2.3 | Rancangan user interface | Terpenuhi | Layout Blade admin/user, komponen Compose (`CatalogScreen`, `TripDetailScreen`, `PaymentScreen`), desain di `docs/stitch_opentrip_admin_dashboard_design/`. |
| 2.4 | Fitur aplikasi SQL | Terpenuhi | Migration, seeder, query builder; phpMyAdmin (browse/struktur/SQL); function, procedure, dan trigger baru. |
| 2.5 | Query informasi dasar | Terpenuhi | Filter katalog, pencarian peserta, rekap dashboard, query status pembayaran. |
| 2.6 | Mengisi tabel | Terpenuhi | `DemoSeeder`, form admin (trip, kategori, guide, peserta manual), pendaftaran user. |
| 2.7 | Operasi relasional | Terpenuhi | Foreign key, relasi antar tabel, join pada manifest/laporan. |
| 2.8 | Stored procedure | Terpenuhi | `sp_ringkasan_trip` — lihat Demo SQL. |
| 2.9 | Function | Terpenuhi | `fn_sisa_kuota` — lihat Demo SQL. |
| 2.10 | Trigger | Terpenuhi | `trg_trip_registration_status_log` — ubah status peserta lalu lihat log. |
| 2.11 | Commit & rollback | Terpenuhi | `DB::transaction()` di `RegistrationService.php`, `PaymentService.php`, `TripService.php`; jelaskan sukses = COMMIT, gagal = ROLLBACK. |
| 2.12 | Tipe data & control program | Terpenuhi | Enum status, decimal nominal, datetime, boolean; percabangan & perulangan PHP/Kotlin. |
| 2.13 | Eksekusi source code | Terpenuhi | Jalankan web (`php artisan serve`) dan APK (`gradlew assembleDebug`); demo login → daftar → bayar. |
| 2.14 | Debugging | Terpenuhi | Contoh perbaikan: status pembayaran tidak berubah → `PaymentService::syncStatus()` diperiksa ulang semua transaksi pending, ditambah test regresi. Tunjukkan `storage/logs/laravel.log` dan hasil test. |
| 2.15 | Prosedur uji coba | Terpenuhi | `php artisan test` → **104 test / 612 assertion lulus**; unit test Android 8 lulus; `docs/Laporan_UAT_Pengujian.md` (15 skenario PASS). |

## 4. Jika ditanya “mana bukti query SQL-nya?”

Project memakai **query builder & Eloquent** agar aman dari SQL injection. Untuk
menunjukkan kemampuan SQL mentah:

1. phpMyAdmin → pilih tabel → tab **SQL**.
2. Jalankan contoh:

```sql
SELECT r.registration_code, r.participant_name, r.status, t.title
FROM trip_registrations r
JOIN trip_packages t ON t.id = r.trip_package_id
WHERE r.status = 'terdaftar'
ORDER BY r.id DESC;
```

3. Lanjutkan dengan `SHOW CREATE FUNCTION`, `SHOW CREATE PROCEDURE`, dan
   `SHOW CREATE TRIGGER` seperti pada bagian 2.

## 5. Urutan demo yang disarankan

1. Buka alur logika (`docs/ALUR_LOGIKA.md`) — 1 menit.
2. Tunjukkan ERD + relasi tabel — 1 menit.
3. Buka web: katalog → daftar → pembayaran (Midtrans/cek status) — 2 menit.
4. Buka APK: katalog, detail galeri, tiket, refund — 2 menit.
5. Buka **Demo SQL**: function → procedure → trigger — 2 menit.
6. Tunjukkan hasil `php artisan test` dan laporan UAT — 1 menit.

## 6. Catatan penting

- Objek SQL hanya dibuat otomatis di **MySQL**. Pada SQLite (database test), migration
  melewati pembuatan function/procedure/trigger agar test tetap berjalan.
- Jika database dipindah/reset, jalankan `php artisan migrate` untuk membuat ulang
  objek SQL dan tabel log.
- Jangan menghapus tabel `registration_status_logs` saat aplikasi berjalan; trigger
  akan gagal menulis log.
