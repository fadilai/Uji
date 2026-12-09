# Checklist Simulasi Fresh Clone

Tujuan: mengikuti instruksi root `README.md` dari folder clone kosong dan mencatat prasyarat yang tidak tersedia atau langkah yang harus disesuaikan. Jangan memakai database produksi dan jangan menaruh `.env`/token ke Git.

## Langkah yang dijalankan

1. Membuat clone lokal baru di `/tmp/uji-fresh-clone-2026-12-10` dengan `git clone --local --no-hardlinks`.
2. Menyalin versi kerja `README.md` dan dokumen fase 8 ke clone untuk menguji dokumentasi yang sedang disiapkan. APK disimpan di luar Git dan tidak menjadi bagian clone.
3. Backend: menjalankan `composer install --no-interaction --prefer-dist`, menyalin `.env.example` menjadi `.env`, dan menjalankan `php artisan key:generate --force`.
4. Untuk menghindari perubahan pada database lokal/pengembangan, menjalankan migrasi dan seeder dengan SQLite sementara melalui `DB_CONNECTION=sqlite DB_DATABASE=:memory:`. Kemudian menjalankan `php artisan test` dan `php artisan route:list --path=api`.
5. Mobile: mencoba `npm install` dari clone memakai Node 22.13.1. Instalasi terhenti karena `ENOSPC` (ruang disk habis); karena itu pemeriksaan mobile lanjutan pada clone tidak dijalankan.
6. APK debug dan release yang sudah dibangun pada workspace disalin ke `release/`. Instalasi APK pada emulator tidak diuji karena tidak ada emulator/perangkat yang tersedia pada sesi verifikasi.

## Hasil simulasi

| Tahap | Hasil | Catatan |
|---|---|---|
| Versi runtime | **Lulus** | PHP 8.5.10, Composer 2.11.1, Laravel 13.46.0, Node 22.13.1 tersedia; JDK 17 dan Android SDK 37 tersedia. Node default shell masih 20.20.2, jadi Metro/build harus dijalankan dengan Node 22 atau wrapper pada README. |
| Clone dan dokumentasi | **Lulus dengan catatan** | Clone lokal berhasil. README dan dokumen fase 8 disalin manual karena perubahan tersebut belum tentu sudah ada pada commit yang di-clone. APK memang dikecualikan dari Git; unggah sebagai aset GitHub Release atau masukkan terpisah ke ZIP pengumpulan. |
| `composer install` dari nol | **Lulus** | Composer memasang 111 paket dan menyelesaikan autoload serta `artisan package:discover`. |
| `.env` dan `key:generate` | **Lulus** | `.env` dibuat dari `.env.example`; `php artisan key:generate --force` berhasil. File `.env` hanya ada pada clone sementara dan tidak disalin ke workspace/commit. |
| Migrasi + seeder | **Lulus dengan batasan** | Seluruh migrasi dan seeder berjalan pada SQLite in-memory dari clone bersih. Ini menguji alur bootstrap, bukan kompatibilitas penuh dengan MySQL Oracle 8. |
| Tes backend | **Lulus** | `php artisan test`: 34 tes, 455 assertion. |
| API route list | **Lulus** | `php artisan route:list --path=api` menampilkan 5 route: login, logout, me, daftar permintaan, dan detail permintaan. |
| `npm install` dari clone | **Gagal — `ENOSPC`** | Instalasi terhenti saat ekstraksi paket dengan `no space left on device`. Pada pemeriksaan sesudahnya, volume menunjukkan 2.7 GiB kosong dan kapasitas 99%; `node_modules` clone hanya terpasang sebagian. Ini masalah kapasitas disk lingkungan uji, bukan bukti kegagalan kode. |
| Typecheck/lint/Jest/build mobile pada clone | **Tidak dijalankan** | Tidak dilanjutkan setelah `npm install` gagal. Di workspace utama pemeriksaan typecheck, lint, Jest, `assembleDebug`, dan `assembleRelease` sebelumnya berhasil. |
| APK lokal | **Lulus** | `release/permintaan-debug.apk` (127 MiB) dan `release/permintaan-release-debug-signed.apk` (59 MiB) tersedia di workspace, tetapi diabaikan Git. APK release menggunakan debug signing dan hanya untuk pengujian. |
| Instalasi emulator | **Tidak diuji** | Tidak ada emulator/perangkat terhubung pada sesi verifikasi. |
| Kelengkapan pengumpulan | **Perlu tindak lanjut** | Mobile masih di `/frontend`, bukan `/mobile`; `docs/screenshots/` belum tersedia; nama/tanda tangan pada pernyataan AI perlu diisi peserta; tag dan ZIP belum dibuat. |

## Temuan dan tindak lanjut

- Clone backend dapat dipasang dan dites dari nol, tetapi migrasi dalam simulasi memakai SQLite sementara karena tidak membuat database MySQL disposable. Jalankan juga pada MySQL 8 sebelum mengklaim kompatibilitas MySQL telah diverifikasi.
- Instalasi mobile dari clone belum tuntas karena keterbatasan ruang disk. Kosongkan ruang yang cukup, ulangi `npm install` dari clone bersih, kemudian jalankan `npm run typecheck`, `npm run lint`, `npm test -- --runInBand`, dan Gradle build.
- Node 20 menghasilkan error Metro `Promise.withResolvers is not a function`; gunakan Node 22.13+ seperti dijelaskan README.
- APK tidak boleh ditambahkan ke riwayat Git: GitHub menolak debug APK 126.73 MB (batas keras 100 MB) dan memberi peringatan untuk APK release 59.13 MB. Unggah APK sebagai aset GitHub Release, atau sertakan terpisah saat membuat ZIP pengumpulan. Output Gradle tetap berada di folder build yang di-ignore.
- Untuk perangkat fisik, backend harus listen pada interface LAN dan firewall mengizinkan port 8000. Emulator Android menggunakan `10.0.2.2`.
- Tetap putuskan apakah panitia mewajibkan rename `/frontend` ke `/mobile`, tangkapan layar, APK release dengan signing non-debug, atau pengujian langsung pada MySQL 8.
