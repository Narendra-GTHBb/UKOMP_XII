# Panduan Uji Demo UKK (10 Menit) & Q&A Penguji

> Dokumen panduan pelaksanaan demonstrasi proyek Uji Kompetensi Keahlian (UKK) Rekayasa Perangkat Lunak (RPL).

---

## ⏱️ Alur Skenario Demo 10 Menit

### Menit 00:00 - 02:00 | Pengantar & Arsitektur Sistem
1. Buka browser ke `http://127.0.0.1:8000`:
   - Jelaskan bahwa sistem mengusung arsitektur **Web Admin (Laravel Blade SaaS) + Android User (Kotlin Jetpack Compose)** yang terhubung melalui **REST API (16 endpoint)**.
   - Perlihatkan halaman muka katalog publik read-only dengan tombol download APK.
2. Login Admin di `http://127.0.0.1:8000/admin/login`:
   - Akun: `admin@opentrip.test` / `password123`.
   - Tunjukkan **Dashboard Ocean Horizon SaaS**: statistik pendapatan, okupansi kuota per paket trip, peringatan kuota hampir penuh, dan data pendaftar realtime.

### Menit 02:00 - 04:30 | Manajemen Admin, Tour Guide & Validasi Kuota
1. Buka menu **Paket Open Trip**:
   - Tunjukkan paket trip Bromo, Karimunjawa, dan Jogja.
   - Buat pengumuman baru pada salah satu trip: *"Kumpul di Stasiun Malang paling lambat 22:30 WIB"*.
2. Buka menu **Tour Guide**:
   - Tunjukkan daftar pemandu resmi beserta nomor lisensi HPI dan statusnya (*tersedia* / *bertugas*).
   - Klik tombol badge trip (misal: *1 Trip*) untuk membuka **Modal Riwayat Penugasan Trip**.
   - Jelaskan bahwa status pemandu otomatis berganti menjadi *bertugas* saat trip berlangsung dan kembali *tersedia* saat trip selesai; status jadwal mengikuti tanggal + jam berangkat/pulang.
3. Tunjukkan menu **Pendaftar**:
   - Filter pendaftar berdasarkan status (*menunggu_bayar*, *terdaftar*).
   - Buka **Cetak Manifest Peserta (Print View)**: tunjukkan kop resmi memuat Tour Guide & No. Lisensi HPI, NIK didekripsi untuk izin taman nasional/asuransi, dan tanda tangan Tour Leader.
   - Demonstrasikan **Export CSV** (memuat metadata Tour Guide).

### Menit 04:30 - 08:00 | Pengalaman Pengguna (Web User Portal & Pembayaran Midtrans Snap)
1. Buka tab baru browser atau incognito ke `http://127.0.0.1:8000/login`:
   - Jelaskan kemudahan autentikasi: Bisa login via **OTP Email**, login manual, atau **Pilih Akun Google**.
   - Klik akun Google (misal: *Narendra Murti Wijaya* atau *peserta@opentrip.test*).
   - Masukkan 6-digit kode OTP (cek inbox Mailtrap atau terminal logs): sukses login langsung ke **Dashboard User**.
2. Jelajah Katalog & Pendaftaran:
   - Pilih paket trip (misal: **Bromo Sunrise Adventure**).
   - Baca detail, itinerary, dan pantauan sisa kuota slot realtime.
   - Klik **Daftar Trip Sekarang**.
   - Isi form manifest peserta:
     - Nama: *Rina Wulandari*
     - NIK: *3201234567890001* (divalidasi tepat 16 digit & terenkripsi otomatis di database)
     - No. WhatsApp: *089876543210*
     - Kontak Darurat: *Bapak Hartono* / *081122334455*
   - Klik **Kirim Pendaftaran**.
3. Pembayaran Midtrans Snap:
   - Masuk ke halaman **Detail Pendaftaran**: status berlabel kuning *Menunggu Pembayaran*.
   - Klik tombol pembayaran: UI resmi Midtrans Snap Sandbox tampil embedded di halaman web.
   - Pilih metode pembayaran dan selesaikan transaksi melalui UI Midtrans.
   - Status berubah hijau menjadi **Terdaftar & Lunas** setelah webhook/status Midtrans mengembalikan `settlement`.
   - Fallback demo lokal (opsional): bila `PAYMENT_SIMULATION_ENABLED=true` dan
     `APP_ENV` bukan `production`, tersedia tombol **Simulasi pembayaran lunas**.
     Tombol ini menandai lunas secara lokal tanpa Midtrans; hanya untuk demo, bukan
     bukti transaksi sandbox nyata.
4. Akses Koordinasi Lapangan & E-Tiket Boarding Pass:
   - Tunjukkan tombol hijau **Gabung Grup WhatsApp** yang otomatis terbuka hanya untuk peserta yang sudah lunas.
   - Buka menu **Pemesanan Saya** -> Klik **Cetak E-Tiket**: tunjukkan tampilan Boarding Pass digital dengan QR Code, detail penjemputan, dan tombol interaktif **[💬 Hubungi Tour Leader (WhatsApp)]**.

*(Opsional — Jika Penguji Menanyakan Aplikasi Mobile)*:
- Jelaskan: *"Sistem ini dirancang API-First. Seluruh endpoint REST API sudah siap. Untuk demo, gunakan APK debug `app-debug.apk` yang dapat diunduh dari landing page; APK ini memakai backend demo, bukan build production. APK release memerlukan URL HTTPS dan signing di luar source control."*
- Tunjukkan onboarding APK: user baru bisa masuk lewat OTP email, Google, atau **Daftar dengan email** (nama, email, password, konfirmasi password). Setelah verifikasi OTP, user diarahkan ke layar **Lengkapi Profil** (nama depan, nama belakang opsional, WhatsApp, dan persetujuan data). Setelah disimpan, user baru masuk ke katalog. User lama tidak dipaksa mengisi ulang.

### Menit 08:00 - 10:00 | Pembuktian Integritas Data & Selesai
1. Kembali ke Web Admin:
   - Refresh menu Pendaftar atau Dashboard: slot terpakai bertambah otomatis secara akurat tanpa overbooking.
   - Buka menu **Pendaftar** -> Klik **Cetak Manifest**: tunjukkan NIK didekripsi hanya di halaman cetak resmi admin dengan data pemandu lengkap.
2. Tunjukkan hasil tes otomatis di terminal:
   - Jalankan `php artisan test` di terminal: perlihatkan **72 Tests, 489 Assertions (ALL PASS)**.

---

## 💡 Jawaban Antisipasi Pertanyaan Penguji / Juri

### 1. *Kenapa aplikasi Android yang diprioritaskan di Tahap 1, bukan Web User?*
> **Jawaban:** 
> Karakteristik peserta Open Trip adalah pengguna mobile yang aktif di lapangan saat perjalanan, membutuhkan akses cepat ke kontak darurat, pengumuman panitia, dan grup WhatsApp tanpa harus membuka laptop. Oleh karena itu, arsitektur backend dirancang *API-First*, di mana seluruh logika bisnis berada di Service layer Laravel yang aman, melayani klien Android pada Tahap 1, dan siap dihubungkan ke Web Blade User di Tahap 2 tanpa mengubah backend.

### 2. *Mengapa mengumpulkan NIK dan bagaimana aspek keamanannya?*
> **Jawaban:**
> Penyelenggara open trip (misal ke Bromo atau Karimunjawa) wajib mendaftarkan NIK peserta ke pihak Pengelola Taman Nasional dan asuransi kecelakaan perjalanan. Untuk menjaga privasi dan keamanan:
> - NIK divalidasi ketat 16 digit angka numerik.
> - Tidak ada unggah foto KTP (menghindari risiko kebocoran file dokumen identitas).
> - Di database, NIK disimpan dalam kondisi terenkripsi menggunakan fitur `encrypted` cast AES-256 bawaan Laravel.
> - NIK tidak pernah dicetak dalam log sistem maupun dibocorkan ke API publik.

### 3. *Bagaimana sistem mencegah overbooking jika dua orang mendaftar slot terakhir secara bersamaan?*
> **Jawaban:**
> Kami mengimplementasikan *Pessimistic Locking* menggunakan `DB::transaction()` dengan klausa `lockForUpdate()` pada baris `trip_packages`. Saat ada request pendaftaran, database mengunci baris tersebut secara atomik, mengecek kuota `(kuota - terdaftar - menunggu_bayar)`, dan menolak transaksi kedua jika kuota tidak mencukupi, sehingga dipastikan tidak akan terjadi overbooking.

### 4. *Bagaimana jika user membayar tetapi koneksi internet terputus sebelum kembali ke aplikasi?*
> **Jawaban:**
> Sistem menggunakan *Server-to-Server Webhook / HTTP Notification* dari Midtrans (`/payment/callback`) yang dilengkapi verifikasi `signature_key` berbasis SHA512 dan logika *idempotency*. Status transaksi tetap otomatis berubah menjadi lunas di database meskipun HP user mati atau internet terputus. Selain itu, tersedia tombol *Cek Status Pembayaran* di aplikasi Android yang memanggil status API Midtrans secara langsung.

### 5. *Bagaimana sistem mengelola dan menyinkronkan penugasan Tour Guide di lapangan?*
> **Jawaban:**
> Sistem mengintegrasikan Tour Guide berlisensi resmi HPI (Himpunan Pramuwisata Indonesia). Melalui `TripService::syncTripStatuses`, sistem secara otomatis mengubah status pemandu menjadi *bertugas* saat tanggal dan jam keberangkatan tiba serta status trip *berlangsung*, lalu otomatis mengembalikan statusnya menjadi *tersedia* saat trip dinyatakan *selesai* atau *dibatalkan*. Status jadwal dihitung dari `departure_time`/`return_time`; jika jam kosong, sistem memakai awal hari dan akhir hari. Selain itu, data pemandu (nama, lisensi HPI, kontak) otomatis dicantumkan di kop & tanda tangan Cetak Manifest, Export CSV, serta tombol kontak langsung WhatsApp di E-Tiket peserta.
