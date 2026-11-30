# Desain Onboarding APK — Tripwise

> Dokumen kerja untuk fase desain visual APK. Fokus: alur masuk, daftar, verifikasi OTP, dan lengkapi profil. Belum termasuk katalog, detail trip, pembayaran, atau profil utama.

## 0. Status implementasi (baseline APK)

Baseline visual sudah diterapkan di APK dengan memakai logo dan token warna project yang ada. Ini bukan mockup Stitch yang ditempel; komponen Compose tetap menjadi sumber kebenaran.

- Login dan OTP tetap satu state machine di `ui/auth/AuthScreens.kt` (tanpa `LoginScreen.kt`/`OtpScreen.kt` baru).
- Register manual ada di `ui/auth/RegisterScreen.kt`; password + konfirmasi + indikator kekuatan.
- Lengkapi Profil ada di `ui/auth/CompleteProfileScreen.kt`; email terverifikasi ditampilkan read-only, WhatsApp dan persetujuan data tetap wajib.
- Komponen bersama ada di `ui/auth/AuthComponents.kt`.
- Hero login/daftar memakai gradient Ocean, logo existing, dan backdrop gelombang vector; belum memakai foto laut, jadi tidak bergantung pada asset eksternal.
- Tombol Google memakai logo “G” multicolor resmi sebagai vector di `res/drawable/ic_google_g.xml`.
- OTP memakai keyboard Android, bukan keypad custom. Tersedia “Kirim ulang kode” dengan cooldown 15 detik, pesan sukses, dan “Ganti email”.
- CTA login/daftar/lengkapi profil baru aktif setelah email, password, nomor WhatsApp, dan persetujuan valid; ketidakcocokan konfirmasi password tampil inline.
- Foto/asset dari Stitch tidak diperlukan untuk baseline ini.

Alur sudah diuji end-to-end di emulator: login OTP, daftar manual + OTP, lalu Lengkapi Profil sampai katalog.

## 1. Tujuan

Menjadikan onboarding APK terasa seperti bagian dari produk travel premium, bukan form administrasi. User baru harus paham dalam beberapa detik:

- ini aplikasi open trip,
- mereka bisa masuk cepat dengan OTP atau Google,
- kalau mau daftar manual, tersedia email + password,
- setelah verifikasi, mereka tinggal melengkapi profil sebentar.

## 2. Alur yang didesain

1. **Login / Welcome** — pilih masuk dengan OTP email, Google, atau daftar manual.
2. **Daftar Akun** — nama depan, nama belakang opsional, email, password, konfirmasi.
3. **Verifikasi OTP** — 6 digit, kirim ulang, ganti email.
4. **Lengkapi Profil** — WhatsApp, persetujuan data, lalu masuk katalog.

User lama yang sudah lengkap tidak melihat langkah 4.

## 3. Arah visual

**Nama arah: Ocean Horizon.**

Kesan yang ingin dibangun: tenang, hangat, terpercaya, dan sedikit editorial. Bukan dashboard korporat, bukan aplikasi diskon yang ramai.

### Kesesuaian dengan tema project

Arah ini memakai design system APK yang sudah ada, bukan palet baru:

- Tipografi: **Plus Jakarta Sans** sudah terpasang di `ui/theme/Type.kt`.
- Warna: seluruh warna di bawah diambil dari `ui/theme/Color.kt` dan `Theme.kt`.
- Tidak ada warna sand/sunset atau aksen baru. Sorotan memakai Ocean Primary/Container yang sudah ada.
- Dark mode memakai `DarkColors` yang sudah ada: background `#0F1B2A`, surface `#192738`, surfaceVariant `#22354A`.

### Palet

| Token project | Hex | Pemakaian |
|---|---|---|
| Ocean Primary | `#005DA6` | CTA utama, tautan aktif |
| Ocean PrimaryContainer | `#0076D0` | gradient tombol, aksen |
| Ocean Secondary | `#006688` | ikon sekunder, label |
| Ocean SecondaryFixed | `#C1E8FF` | pill email, highlight lembut |
| Ocean Tertiary | `#00685D` | status sukses, centang |
| Surface | `#F8F9FF` | latar utama |
| SurfaceContainerLow | `#EFF4FF` | isian input |
| SurfaceContainer | `#E5EEFF` | divider, chip, area lembut |
| SurfaceContainerLowest | `#FFFFFF` | kartu |
| Text Primary | `#19324D` | judul dan isi |
| Text Muted | `#404752` | helper text |
| Outline | `#707784` | border/ikon netral |
| OutlineVariant | `#C0C7D4` | border halus |
| Dark Background | `#0F1B2A` | scrim foto, background dark mode |
| Dark Surface | `#192738` | kartu dark mode |
| StatusDanger | `#BA1A1A` | error, border error |
| StatusWarning | `#B28514` | peringatan, OTP kedaluwarsa |
| StatusSuccess | `#00685D` | sukses (sama dengan Ocean Tertiary) |

Jangan memakai ungu, gradien neon, glassmorphism berlebihan, atau warna baru di luar token project. Biru laut tetap menjadi warna utama. Jika Stitch mengusulkan warna di luar daftar ini, map kembali ke token terdekat—jangan langsung dipakai.

### Tipografi

- Display/Heading: **Plus Jakarta Sans** Bold atau SemiBold.
- Body: **Plus Jakarta Sans** Regular/Medium.
- Fallback: sistem sans-serif.
- Judul layar 28–32sp, body 15–16sp, helper 12–13sp, jangan di bawah 12sp.

### Bentuk dan spasi

- Grid 8dp; margin layar 24dp.
- Input dan CTA setinggi 56dp.
- Radius kartu 28dp, input 16dp, tombol 16dp.
- Foto header full-bleed, kartu form menumpuk dengan sudut atas membulat.
- Touch target minimal 48dp.

## 4. Layar

### 4.1 Login / Welcome

**Tujuan:** user langsung mengerti cara masuk tanpa membaca banyak teks.

Komposisi:

- Foto laut/pantai/boat full-bleed di 38–42% atas. Pilih foto dengan area tenang untuk teks; jangan foto yang ramai.
- Scrim gradient dari `#0F1B2A` transparan ke bawah.
- Brand mark kecil + kata “TRIPWISE” di kiri atas.
- Headline di atas foto: **“Lautnya menunggu.”**
- Subheadline: “Open trip pilihan, teman baru, dan cerita yang tinggal kamu jalani.”
- Bottom sheet/kartu `#FFFFFF` dengan sudut atas 28dp, berisi:
  - Judul “Masuk atau daftar”
  - Input email dengan ikon
  - CTA penuh **“Kirim Kode OTP”**
  - Divider “atau”
  - Tombol outlined Google dengan logo resmi
  - Tautan teks **“Daftar akun baru”**
  - Microcopy: “Dengan masuk, Anda menyetujui Ketentuan Layanan & Kebijakan Privasi Tripwise.”

State: loading tombol, error email, keyboard terbuka, Google tidak tersedia.

### 4.2 Daftar Akun

**Tujuan:** form manual terasa ringan, bukan tembok panjang.

Komposisi:

- Header ringkas 160–180dp: gradient biru laut tipis atau pola kontur air, tombol back, label “Langkah 1 dari 2”.
- Judul: **“Buat akunmu.”**
- Subjudul: “Satu akun untuk semua perjalananmu.”
- Form:
  - Nama depan dan nama belakang dalam satu baris (nama belakang opsional).
  - Email.
  - Password dengan ikon mata dan indikator kekuatan.
  - Konfirmasi password.
- CTA: **“Daftar & Kirim OTP”**.
- Catatan kecil: “Setelah verifikasi, kamu akan melengkapi WhatsApp dan persetujuan data.”
- Bawah: “Sudah punya akun? Masuk”.

State: password terlihat/tidak, password belum cocok, email sudah terdaftar, loading, error server.

### 4.3 Verifikasi OTP

**Tujuan:** fokus pada satu tugas, email terasa jelas.

Komposisi:

- Brand mark kecil di atas.
- Tombol back.
- Ilustrasi/ikon amplop atau gelombang abstrak, ukuran sedang—bukan ilustrasi kartun.
- Judul: **“Cek emailmu.”**
- Body: “Kami mengirim 6 digit kode ke” + pill email yang bisa diganti.
- Enam kotak OTP terpisah, aktif satu per satu, auto-advance.
- Tautan “Kirim ulang kode” dengan cooldown 15 detik yang terlihat di UI, plus “Ganti email”.
- CTA: **“Verifikasi Akun”**, atau **“Verifikasi & Daftar”** untuk pendaftaran manual/Google.
- Tautan “Ganti email”.

State: salah kode, kedaluwarsa, terkirim ulang, loading.

### 4.4 Lengkapi Profil

**Tujuan:** menyelesaikan data operasional tanpa terasa seperti KYC.

Komposisi:

- Header dengan progres “Langkah 2 dari 2” atau progress bar tipis.
- Sapaan: **“Satu langkah lagi, [Nama].”**
- Subteks: “Data ini membantu kami menyiapkan perjalanan dan menghubungimu saat di lapangan.”
- Kartu email read-only dengan ikon kunci, label “Email terverifikasi”.
- Input WhatsApp, prefix +62 atau placeholder 08….
- Kartu persetujuan: checkbox + ringkasan penggunaan data. Tautan halaman Syarat/Kebijakan Privasi belum dibuat pada tahap ini.
- CTA: **“Simpan & Mulai”**.
- Tautan sekunder “Keluar”.

State: nomor tidak valid, consent belum dicentang, loading, sukses.

## 5. Komponen bersama

- **AuthScaffold:** latar Surface, padding aman, scroll, spasi 24dp.
- **TripwiseMark:** logo 44–52dp dalam container radius 16dp.
- **PrimaryButton:** 56dp, radius 16dp, label 15–16sp semibold, loading spinner putih.
- **SoftTextField:** filled `#EFF4FF`, border 1dp `#C0C7D4` saat idle, border biru saat fokus, radius 16dp.
- **StepIndicator:** dua titik/bar tipis, bukan angka besar.
- **EmailPill:** container bulat, ikon mail, teks email satu baris dengan ellipsis.
- **ConsentCard:** checkbox 24dp, teks 13sp, area klik seluruh kartu.

## 6. Aksesibilitas

- Kontras teks minimal 4.5:1.
- Jangan mengandalkan warna saja untuk error/sukses.
- Label input selalu terlihat; placeholder bukan pengganti label.
- Password toggle punya content description.
- Dukung font scale 1.3 tanpa terpotong; form harus bisa scroll.

## 7. Prompt Stitch

Tempel prompt berikut ke Stitch. Prompt utama untuk satu set layar; jika Stitch membatasi jumlah layar, pecah per layar dengan tetap memakai bagian “Style” yang sama.

```text
Design a 4-screen mobile onboarding flow for "Tripwise", an Indonesian open-trip travel booking app. Android, Material 3, 390x844. Premium coastal travel brand: calm, warm, trustworthy, editorial. Not a corporate dashboard, not a discount marketplace.

Style: use only the existing Ocean Horizon palette: deep navy scrim #0F1B2A, ocean blue #005DA6, bright azure #0076D0, secondary teal-blue #006688, sea teal #00685D, soft surface #F8F9FF, input surface #EFF4FF, surface tint #E5EEFF, white cards #FFFFFF, text #19324D, muted #404752, outline #707784, outline variant #C0C7D4, error #BA1A1A, warning #B28514, success #00685D. Use Plus Jakarta Sans. Do not introduce new accent colors. 24dp side margins, 8dp grid, 56dp inputs and buttons, 16dp radii, 28dp card radius, generous whitespace, soft shadows. Full-bleed coastal photography only on the welcome screen with a dark navy gradient scrim; no purple gradients, no heavy glassmorphism, no neon, no busy stock collage.

Screen 1 — Welcome/Login: top 40% full-bleed calm ocean/boat photo with gradient scrim, small brand mark and TRIPWISE wordmark top left, headline "Lautnya menunggu." and subheadline "Open trip pilihan, teman baru, dan cerita yang tinggal kamu jalani." Bottom sheet card with 28dp top corners: title "Masuk atau daftar", email input, full-width primary button "Kirim Kode OTP", divider "atau", outlined Google sign-in button, text link "Daftar dengan email", microcopy "Tanpa password. Aman dan cepat."

Screen 2 — Register: compact 180dp ocean-gradient header with back button and step label "Langkah 1 dari 2", title "Buat akunmu.", subtitle "Satu akun untuk semua perjalananmu." Form with first name and optional last name in one row, email, password with eye toggle and strength hint, confirm password. Primary button "Daftar & Kirim OTP". Helper text about WhatsApp and consent after verification. Bottom link "Sudah punya akun? Masuk".

Screen 3 — OTP verification: small brand mark, back button, calm mail/wave icon, title "Cek emailmu.", body "Kami mengirim 6 digit kode ke" followed by an email pill, six separate OTP boxes with auto-advance, resend timer, primary button "Verifikasi", text link "Ganti email". Show error and expired-code states.

Screen 4 — Complete profile: step 2 of 2 progress, title "Satu langkah lagi, [Nama].", subtitle about trip preparation and field contact. Read-only verified email card with lock icon, WhatsApp input, consent card with checkbox and short data-use summary plus terms/privacy links, primary button "Simpan & Mulai", secondary "Keluar".

Deliver clean component states for: default, focused input, loading button, inline error, disabled button, password visible, OTP filled, consent checked. Use realistic Indonesian copy. Keep all text readable at 390px width. Avoid fake statistics, excessive badges, and decorative icons that do not help the task.
```

## 8. Handoff implementasi

### 8.1 File code yang dipakai

| Layar desain | File | Tindakan |
|---|---|---|
| 01 Login & Welcome | `ui/auth/AuthScreens.kt` → `LoginOtpScreen` | Poles tampilan, **jangan buat layar/file baru** |
| 02 Daftar | `ui/auth/RegisterScreen.kt` → `RegisterScreen` | Poles tampilan di file yang sudah ada |
| 03 Verifikasi OTP | `ui/auth/AuthScreens.kt` → cabang `otpSent` | Poles di composable yang sama, bukan route baru |
| 04 Lengkapi Profil | `ui/auth/CompleteProfileScreen.kt` | Poles tampilan di file yang sudah ada |
| Navigasi | `MainActivity.kt` | Hanya jika parameter/route berubah; idealnya tidak perlu |
| Token warna/font | `ui/theme/Color.kt`, `Type.kt`, `Theme.kt` | Tidak perlu warna/font baru |

### 8.2 Asset yang perlu dikirim

1. **Empat PNG layar terpisah**, resolusi penuh—bukan satu board gabungan. Board hanya untuk overview.
2. **Foto background login yang bersih** (opsional untuk polish berikutnya), tanpa teks/UI, minimal 1080×1920. Baseline saat ini memakai gradient Ocean + wave vector.
3. **Logo mark transparan** (SVG/PNG) jika ingin persis seperti Stitch. Kalau tidak, logo vector existing masih bisa dipakai.
4. **Logo Google resmi** sudah tersedia sebagai vector `ic_google_g.xml`; tidak perlu asset tambahan.
5. Font **tidak perlu** dikirim—Plus Jakarta Sans sudah ada di `res/font/`.

Yang **tidak perlu** dikirim: HTML/CSS/JS hasil Stitch. Itu bukan kode Android dan kalau ditempel akan bentrok dengan Compose.

### 8.3 Aturan anti-bentrok

- Di repo ini **tidak ada** `LoginScreen.kt` atau `OtpScreen.kt` terpisah. Login dan OTP memang satu file: `AuthScreens.kt`.
- Jangan menambah route login/OTP kedua. Route yang ada: `Routes.LOGIN`, `Routes.REGISTER`, `Routes.COMPLETE_PROFILE`.
- Jangan mengganti `AuthViewModel.kt`, `AuthRepository.kt`, `ApiService.kt`, atau endpoint backend hanya untuk desain.
- Field API tetap: `first_name`, `last_name`, `phone`, `terms_accepted`, `registration_token`, `code`.
- Jika ada file auth lama dari AI sebelumnya, jangan di-merge; pakai file yang sekarang sudah terhubung ke navigasi dan sudah lolos build/test.

### 8.4 Catatan dari hasil Stitch

- Keypad angka di layar OTP sebaiknya **tidak** dibuat custom; gunakan keyboard Android. Keypad di mockup hanya ilustrasi.
- Chip “ID +62 Ready” di layar login tidak relevan untuk login email—hapus.
- Judul “Terms and Conditions” di layar 04 keliru; ganti menjadi **“Lengkapi Profil”**.
- Microcopy “Tanpa password” sebaiknya diganti “Masuk aman dengan OTP” karena sekarang ada pendaftaran manual berpassword.
- Tombol “Kirim ulang kode” sudah tersedia lewat `AuthViewModel.resendOtp()`; token pendaftaran manual/Google tidak dihapus. UI menampilkan cooldown 15 detik dan pesan sukses; backend juga membatasi request baru setelah 15 detik.

## 9. Non-goals tahap ini

- Redesign katalog, detail trip, pembayaran, dan profil utama.
- Menambah login password di APK (pendaftaran manual sudah ada; login APK tetap OTP/Google).
- Membuat halaman Syarat & Ketentuan/Kebijakan Privasi final.
- Mengganti seluruh design system aplikasi; fokus dulu pada onboarding.