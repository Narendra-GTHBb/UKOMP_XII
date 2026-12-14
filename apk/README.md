# OpenTrip Android — Konfigurasi Build

Aplikasi ini memakai Gradle properties dari `local.properties` (tidak di-commit)
atau `-P` saat build. **Jangan menaruh IP LAN, client key, atau password ke
`build.gradle.kts`/source code.**

## 1. Konfigurasi lokal

Tambahkan ke `apk/local.properties` (hanya untuk mesin developer):

```properties
sdk.dir=C\:\\Android\\Sdk

# Emulator: 10.0.2.2 adalah host machine dari Android Emulator.
opentrip.api.baseUrl=http://10.0.2.2:8765/api/

# HP fisik: ganti dengan IP LAN komputer yang menjalankan Laravel DAN
# pastikan server listen di 0.0.0.0:8765 (php artisan serve --host=0.0.0.0 --port=8765).
# opentrip.api.baseUrl=http://192.168.1.10:8765/api/

# Release WAJIB HTTPS. Tidak boleh memakai IP LAN HTTP.
opentrip.api.baseUrl.release=https://domain-anda.example/api/

# Opsional untuk fitur Google/Midtrans di APK.
midtrans.clientKey=
google.webClientId=
```

`apk/local.properties` sudah ada di `.gitignore`. Jangan meng-commit nilainya.

Jika nilai lama masih menunjuk IP yang tidak dipakai, ganti/hapus baris
`opentrip.api.baseUrl` tersebut. Build debug akan mencetak URL yang dipakai:
`OpenTrip API_BASE_URL (debug): ...`.

## 2. Emulator vs perangkat fisik

| Target | URL | Catatan |
|---|---|---|
| Emulator | `http://10.0.2.2:8765/api/` | `10.0.2.2` hanya berlaku di emulator. |
| HP fisik | `http://<IP-LAN-aktif>:8765/api/` | HP dan komputer harus satu jaringan; firewall mengizinkan port 8765. |

Debug boleh memakai HTTP. **Release tidak boleh**: manifest release mematikan
cleartext dan `BaseUrlPolicy` menolak URL non-HTTPS saat runtime.

## 3. Build debug (development/demo)

```bash
cd apk
.\gradlew.bat testDebugUnitTest
.\gradlew.bat assembleDebug
```

APK debug: `app/build/outputs/apk/debug/app-debug.apk`.
APK debug adalah **APK development/demo**, bukan release siap distribusi.

## 4. Build release

Release membutuhkan URL HTTPS eksplisit. Build akan gagal bila tidak ada
`opentrip.api.baseUrl.release`/`opentrip.api.baseUrl` HTTPS:

```bash
cd apk
.\gradlew.bat assembleRelease
```

Signing release dibaca dari `local.properties` (atau `-P`) dan tidak pernah
di-commit. Keystore proyek ini sudah tersedia di `apk/keystore/` (folder ini
masuk `.gitignore`):

```properties
opentrip.release.storeFile=C\:\\laragon\\www\\opentrip_ukomp\\apk\\keystore\\tripwise-release.jks
opentrip.release.storePassword=***
opentrip.release.keyAlias=tripwise
opentrip.release.keyPassword=***
```

Alias: `tripwise` · PKCS12 · RSA 2048 · berlaku sampai 30 April 2054.
Password tersimpan di `apk/keystore/CREDENTIALS.txt` — **jangan commit, dan
simpan cadangan file `.jks` + password di tempat aman**. Kalau hilang, APK baru
tidak bisa memperbarui APK yang sudah terpasang di perangkat (harus uninstall
dulu).

Tanpa empat nilai itu, build tetap berjalan tetapi menghasilkan
`app-release-unsigned.apk` yang **tidak layak didistribusikan**. Untuk CI,
sediakan file keystore dan password sebagai secret CI, lalu teruskan lewat
`-P` atau file `local.properties` sementara yang tidak di-commit.

## 5. Keamanan yang sudah diterapkan

- `android:allowBackup="false"` — data aplikasi (termasuk token Sanctum di
  Preferences DataStore) tidak dicadangkan/ditransfer otomatis.
- Aturan backup juga mengecualikan `datastore/` sebagai lapisan kedua.
- `usesCleartextTraffic` hanya `true` pada build debug; release `false`.
- Token hanya dikirim lewat HTTPS pada release. Token disimpan di Preferences
  DataStore privat aplikasi (tidak dienkripsi terpisah); keamanannya bergantung
  pada sandbox OS dan backup yang dimatikan. Untuk ancaman rooted/high-risk,
  pertimbangkan penyimpanan terenkripsi di iterasi berikutnya.

## 6. Artefak lama

Build lama `apk/OpenTrip.apk` (masih memakai `allowBackup=true` dan cleartext
HTTP) sudah dihapus dari folder ini agar tidak salah distribusi. Jika masih ada
salinan lama di perangkat/tempat lain, **jangan dibagikan/di-install**. Gunakan
`app-debug.apk` hasil build terbaru untuk demo, atau build release bertanda tangan
untuk distribusi.

## 7. Status pengujian

Sudah diuji:

- Build debug, unit test, dan instalasi/launch di emulator Pixel 9a (Android
  Emulator). Aplikasi berhasil memanggil API lokal di `http://10.0.2.2:8765/api/`
  (HTTP 200, tanpa crash).
- Build release dengan URL HTTPS dan pemeriksaan manifest: `allowBackup=false`,
  `usesCleartextTraffic=false`.

- Debug APK diuji di emulator lewat IPv4 LAN (`http://192.168.1.14:8765/api/`):
  login password + OTP berhasil, katalog termuat, dan QR e-tiket tampil.
- Build release bertanda tangan: `app-release.apk` lolos `apksigner verify`
  (skema v2), sertifikat `CN=Tripwise` cocok dengan keystore, dan manifest
  release `allowBackup=false` + `usesCleartextTraffic=false`.

Belum diuji:

- Instalasi di HP fisik dan koneksi ke IP LAN (butuh perangkat/jaringan nyata).
- Login OTP/Google dan pembayaran Snap nyata (butuh akun dan kredensial sandbox
  yang valid; jangan mengirim webhook palsu ke server produksi).
- Instalasi APK release di perangkat (baru diverifikasi tanda tangan & manifest-nya).
- **URL release masih placeholder** `https://domain-anda.example/api/`. Ganti
  `opentrip.api.baseUrl.release` di `local.properties` dengan domain HTTPS nyata,
  lalu build ulang sebelum APK dibagikan.
