# Deployment Production — Tripwise/OpenTrip

Dokumen ini adalah checklist minimum sebelum aplikasi dipakai publik.
Jangan menyalin nilai secret ke dokumen, commit, tiket, atau log.

## 1. Environment Laravel

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.example
APP_KEY=base64:...            # php artisan key:generate --show, simpan sebagai secret
LOG_LEVEL=warning
```

- Set `APP_DEBUG=false`. Halaman error debug dapat membocorkan path/konfigurasi.
- Wajib HTTPS di reverse proxy/web server. Cookie sesi dan token Sanctum tidak boleh lewat HTTP.
- Jika berada di belakang reverse proxy, konfigurasikan trusted proxy secara eksplisit
  agar rate limit OTP memakai IP klien dan deteksi HTTPS benar. Jangan memakai
  wildcard `*` bila aplikasi juga bisa diakses langsung.
- Isi kredensial database production, mail (SMTP), dan Midtrans **production** bila sudah siap.
- Gunakan `MAIL_MAILER=smtp` (bukan `log`) di production. Mailer `log` menulis
  isi email—termasuk kode OTP—ke file log.
- Jangan gunakan kredensial sandbox Midtrans untuk menerima pembayaran nyata.

## 2. Midtrans

```dotenv
MIDTRANS_SERVER_KEY=...             # secret, jangan di-commit
MIDTRANS_CLIENT_KEY=...
MIDTRANS_IS_PRODUCTION=true
MIDTRANS_MERCHANT_ID=...
MIDTRANS_NOTIFICATION_URL=https://domain-anda.example/api/payment/callback
```

- URL notifikasi harus dapat diakses publik lewat HTTPS dan diarahkan ke endpoint
  `POST /api/payment/callback`.
- Signature webhook **selalu diverifikasi**. Bila signature tidak cocok, status diambil
  dari Midtrans Status API (terautentikasi server key), bukan dari payload pemanggil.
  Order ID dan gross amount harus cocok dengan data lokal.
- Jangan mengirim payload uji/webhook palsu ke database produksi.

## 3. Simulasi Pembayaran

```dotenv
PAYMENT_SIMULATION_ENABLED=false
```

Rute `user.bookings.simulate-pay` hanya untuk demo lokal/tes. Rute ini:

- default nonaktif (`config('payment.simulation_enabled')` = false);
- selalu 404 ketika `APP_ENV=production`, walau flag diaktifkan;
- tidak boleh dipakai sebagai bukti pembayaran Midtrans.

## 4. Seeder Demo dan Akun Admin

`DatabaseSeeder` berisi akun/trip demo dengan password contoh
(`admin@opentrip.test` / `password123`). Seeder otomatis dilewati saat
`APP_ENV=production`.

- Jangan menjalankan `php artisan migrate:fresh --seed` di database produksi.
- Buat admin production secara manual, lalu ganti password segera, misalnya:

```bash
php artisan tinker
```

```php
$u = App\Models\User::where('email', 'admin@opentrip.test')->firstOrFail();
$u->password = Illuminate\Support\Facades\Hash::make('PASSWORD_BARU_YANG_KUAT');
$u->save();
```

Atau buat admin baru dengan email production dan password acak dari secret manager.
Jangan memakai `password123` atau akun demo di production.

## 5. Sanctum / Token APK

- Default `SANCTUM_TOKEN_EXPIRATION=null` berarti token tidak kedaluwarsa. Ini
  menjaga sesi APK tetap hidup, tetapi token yang bocor berlaku sampai dicabut.
- Bila kebijakan keamanan mewajibkan masa berlaku, set
  `SANCTUM_TOKEN_EXPIRATION=<menit>`, lalu uji login APK, penyimpanan token, dan
  alur login ulang. Perubahan ini memaksa pengguna login ulang setelah token
  kedaluwarsa.
- `SANCTUM_STATEFUL_DOMAINS` harus berisi domain web production, bukan localhost.

## 6. Cache/Config Setelah Deploy

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
```

Pastikan `.env` tidak dapat diakses publik dan direktori `storage`/`bootstrap/cache`
dapat ditulis aplikasi.

## 7. Pemeriksaan Pasca-Deploy

- Buka halaman publik dan login admin via HTTPS.
- Pastikan `/api/payment/callback` dapat dijangkau Midtrans dan menolak signature salah.
- Cek log tidak memuat OTP, token, password, atau secret.
- Uji pembayaran **sandbox** di environment terpisah sebelum mengaktifkan production.
- Simpan bukti hasil pengujian; build sukses bukan bukti pembayaran aman.
