# Sistem Permintaan Pengembangan Aplikasi Perangkat Daerah

Prototipe full-stack untuk mengajukan, melacak, memproses, dan mengaudit permintaan pengembangan aplikasi perangkat daerah. Antarmuka dan pesan aplikasi menggunakan Bahasa Indonesia.

## Identitas dan versi

| Kolom | Nilai |
|---|---|
| Nama peserta | **[ISI NAMA PESERTA]** |
| Laravel | 13.46.0 (terpasang; `composer.json` mensyaratkan `^13.17`) |
| PHP | 8.5.10 pada lingkungan pengembangan; minimum proyek PHP 8.3 |
| MySQL | Target MySQL 8.0+; server lokal yang terdeteksi adalah MariaDB 12.0.2, bukan MySQL Oracle |
| React Native CLI | 21.1.2 |
| React Native | 0.89.0 |
| Android | Minimum Android 10 (SDK 29); build menggunakan Android SDK 37 |
| Zona waktu / locale | Asia/Jakarta / `id` |

> **Catatan versi database:** pengujian Feature PHPUnit memakai SQLite in-memory seperti konfigurasi `phpunit.xml`. Migrasi lokal tercatat berjalan pada MariaDB 12.0.2. Versi server MySQL 8.0 yang terpisah belum diverifikasi.

## Server produksi

Aplikasi yang sudah berjalan dapat diakses di:

- **Aplikasi web:** [https://permintaan.direbahin.id](https://permintaan.direbahin.id)
- **Halaman login:** [https://permintaan.direbahin.id/login](https://permintaan.direbahin.id/login)
- **Base URL API:** [https://permintaan.direbahin.id/api](https://permintaan.direbahin.id/api)

Endpoint API produksi:

| Metode | Endpoint | Autentikasi | Fungsi |
|---|---|---|---|
| `POST` | [`/api/login`](https://permintaan.direbahin.id/api/login) | Tidak | Login dan memperoleh token Bearer |
| `POST` | [`/api/logout`](https://permintaan.direbahin.id/api/logout) | Bearer | Cabut token aktif |
| `GET` | [`/api/me`](https://permintaan.direbahin.id/api/me) | Bearer | Data pengguna login |
| `GET` | [`/api/permintaan`](https://permintaan.direbahin.id/api/permintaan) | Bearer | Daftar permintaan sesuai role |
| `GET` | [`/api/permintaan/{id}`](https://permintaan.direbahin.id/api/permintaan/1) | Bearer | Detail permintaan |
| `GET` | [`/api/lampiran/{id}/download`](https://permintaan.direbahin.id/api/lampiran/1/download) | Bearer | Unduh lampiran privat |

## Arsitektur

```mermaid
flowchart LR
    Browser["Browser web<br/>Blade + Bootstrap + DataTables"]
    Android["Aplikasi Android<br/>React Native CLI + TypeScript"]
    API["REST API<br/>Laravel Sanctum"]
    Web["Aplikasi web<br/>Laravel MVC + sesi"]
    Services["Policy + service alur status"]
    DB[("MySQL-compatible database")]
    Private["Lampiran privat<br/>storage/app/private"]

    Browser --> Web
    Android --> API
    API --> Services
    Web --> Services
    Services --> DB
    Web --> DB
    API --> DB
    Web --> Private
    API --> Private
```

Komponen ada pada folder:

```text
backend/        Laravel, web, REST API, migrasi, seeder, dan tes
mobile/         Aplikasi mobile Android React Native CLI
docs/           ERD, Postman collection, pernyataan AI, checklist fresh clone
release/        APK hasil build lokal; APK diabaikan Git dan dipublikasikan sebagai aset GitHub Release
```

**Lokasi mobile ada di `mobile/`.** Tidak ada salinan kedua atau symlink yang dapat membingungkan build.

## Kebutuhan sistem

- Git.
- PHP 8.3+ dan ekstensi yang diminta Laravel/Composer, termasuk PDO MySQL untuk koneksi database.
- Composer 2.
- MySQL 8.0+ (atau MariaDB yang kompatibel untuk pengembangan).
- Node.js 22.13+ dan npm.
- JDK 17, Android Studio, Android SDK Platform 37 dan Build Tools 37.0.0.
- Android emulator 10+ atau perangkat fisik Android 10+.

Pastikan `ANDROID_HOME` menunjuk ke Android SDK, misalnya:

```sh
export ANDROID_HOME="$HOME/Library/Android/sdk"
export PATH="$PATH:$ANDROID_HOME/platform-tools"
```

## Instalasi backend dari clone baru

```sh
git clone <URL-REPOSITORI> UjiKompetensi
cd UjiKompetensi/backend
composer install
cp .env.example .env
```

Buat database kosong, misalnya dengan klien MySQL:

```sql
CREATE DATABASE sistem_permintaan
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Edit `backend/.env` secara lokal: isi `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai database Anda. `.env` tidak boleh dimasukkan ke Git. Setelah itu jalankan:

```sh
php artisan key:generate
php artisan migrate --seed
php artisan test
php artisan route:list --path=api
php artisan serve --host=0.0.0.0 --port=8000
```

Web tersedia di `http://127.0.0.1:8000`. Endpoint API berada di origin yang sama. `storage:link` **tidak diperlukan** untuk lampiran permintaan: lampiran disimpan privat dan hanya disajikan melalui route unduh berpolicy. Perintah `php artisan storage:link` hanya relevan bila kelak ada aset yang memang boleh dipublikasikan.

`artisan serve` ditujukan untuk pengembangan. Untuk deployment, arahkan Nginx/Apache ke `backend/public`, gunakan HTTPS, atur `APP_ENV=production`, `APP_DEBUG=false`, serta isi seluruh konfigurasi rahasia pada environment server.

## Akun uji seeder

Jalankan seeder hanya pada database lokal/pengujian. Kredensial tetap ini tidak aman untuk penggunaan produksi.

| Peran | Username | Password | Perangkat daerah |
|---|---|---|---|
| Admin | `admin` | `Admin#2026` | Diskominfo |
| Developer | `dev1` | `Dev#2026` | Diskominfo |
| Developer | `dev2` | `Dev#2026` | Diskominfo |
| Operator | `operator.dinas` | `Operator#2026` | Dinas Contoh A |
| Operator | `operator.kecamatan` | `Operator#2026` | Kecamatan Contoh B |

## API mobile

Semua endpoint mengembalikan envelope JSON `{ success, message, data, meta }`. API login dibatasi 5 percobaan per menit. Token Bearer diperoleh dari `data.token`; jangan simpan atau bagikan token di log/riwayat shell.

| Metode | Endpoint | Auth | Fungsi |
|---|---|---|---|
| `POST` | `/api/login` | Tidak | Login dengan `username` atau `email` dan `password` |
| `POST` | `/api/logout` | Bearer | Cabut token aktif saja |
| `GET` | `/api/me` | Bearer | Data pengguna tanpa password/token |
| `GET` | `/api/permintaan` | Bearer | Daftar sesuai role; mendukung `status`, `page`, `per_page` |
| `GET` | `/api/permintaan/{id}` | Bearer | Detail, riwayat, lampiran; akses tak berhak mendapat 403 |
| `GET` | `/api/lampiran/{id}/download` | Bearer | Unduh/buka lampiran privat; policy `downloadAttachment`; berkas tidak ada mendapat 404 |

Contoh berikut memakai akun lokal saja:

```sh
BASE_URL=http://127.0.0.1:8000

# Login; salin data.token dari respons untuk dipakai pada variabel TOKEN.
curl -sS -X POST "$BASE_URL/api/login" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"username":"operator.dinas","password":"Operator#2026"}'

TOKEN='<TOKEN-DARI-RESPONS-LOGIN>'

# Profil pengguna
curl -sS "$BASE_URL/api/me" -H "Authorization: Bearer $TOKEN" \
  -H 'Accept: application/json'

# Daftar, filter status, dan paginasi
curl -sS "$BASE_URL/api/permintaan?status=selesai&page=1&per_page=10" \
  -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'

# Detail (ganti 1 dengan ID yang berhak diakses)
curl -sS "$BASE_URL/api/permintaan/1" \
  -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'

# Logout
curl -sS -X POST "$BASE_URL/api/logout" \
  -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'
```

Koleksi Postman dengan variabel `{{base_url}}`/`{{token}}` ada di [`docs/postman_collection.json`](docs/postman_collection.json). ERD dan langkah ekspor Mermaid ada di [`docs/erd.md`](docs/erd.md).

## Aplikasi Android

Proyek React Native CLI bare workflow ada di `mobile/`; Expo tidak digunakan. Dari root repositori:

```sh
cd mobile
npm install
npx react-native start
```

Di terminal kedua, dari `mobile/`:

```sh
npx react-native run-android
```

Node.js 22.13+ wajib untuk Metro. Jika `node --version` masih menunjukkan Node 20:

```sh
# Terminal 1
npx --yes --package=node@22.13.1 -c 'node --version && npm start'

# Terminal 2
npx --yes --package=node@22.13.1 -c 'npm run android'
```

Default aplikasi dan koleksi Postman mengarah ke server `https://permintaan.direbahin.id`. Di aplikasi, buka **Pengaturan alamat server** untuk mengubah BASE_URL tanpa `/api`:

- Backend lokal pada emulator: `http://10.0.2.2:8000`.
- Backend lokal pada perangkat fisik: `http://<IP-LAN-KOMPUTER>:8000`; perangkat dan komputer harus satu jaringan Wi-Fi.

Aplikasi mengizinkan HTTP untuk pengujian lokal (`usesCleartextTraffic`). Untuk server nyata gunakan HTTPS. Token disimpan lewat Keychain Android; BASE_URL disimpan di AsyncStorage.

Build APK lokal per ABI dan salin hasilnya ke `release/`. Jangan unduh semua varian ke satu perangkat: pilih ABI yang sesuai. Umumnya ponsel memakai `arm64-v8a`, sedangkan emulator modern memakai `x86_64`. Berkas APK sengaja tidak dimasukkan ke riwayat Git; unggah varian yang diperlukan sebagai aset **GitHub Release**:

```sh
cd mobile/android
./gradlew assembleDebug assembleRelease
cd ../..
mkdir -p release
cp mobile/android/app/build/outputs/apk/release/app-*-release.apk release/
```

Jika shell memakai Node 20, jalankan Gradle melalui Node 22:

```sh
npx --yes --package=node@22.13.1 -c 'cd mobile/android && ./gradlew assembleDebug assembleRelease'
```

Untuk memilih ABI perangkat yang terhubung:

```sh
adb shell getprop ro.product.cpu.abi
```

Pasang APK release yang sesuai, misalnya:

```sh
adb install -r release/app-arm64-v8a-release.apk
```

Build release saat ini menggunakan debug keystore bila variabel signing khusus tidak disediakan. APK tersebut hanya untuk uji internal, **bukan** rilis produksi/Play Store. Atur `ANDROID_RELEASE_STORE_FILE`, `ANDROID_RELEASE_STORE_PASSWORD`, `ANDROID_RELEASE_KEY_ALIAS`, dan `ANDROID_RELEASE_KEY_PASSWORD` untuk signing milik Anda. Lihat detail di [`mobile/README.md`](mobile/README.md).

## Verifikasi

```sh
cd backend
php artisan test
vendor/bin/pint --test
```

```sh
cd mobile
npm run typecheck
npm run lint
npm test -- --runInBand
```

Daftar langkah dan hasil simulasi clone baru ada di [`docs/fresh-clone-checklist.md`](docs/fresh-clone-checklist.md).

## Library dan aset pihak ketiga

- **Backend:** Laravel Framework 13.46.0, Laravel Sanctum 4.x, PHPUnit 12.5.
- **Web:** Bootstrap 5.3.8, DataTables 2.3.6, jQuery 3.7.1 melalui CDN; tidak memakai template admin berlisensi.
- **Mobile:** React Native 0.89.0, React 19.3.0, React Native Community CLI 21.1.2, React Navigation 7.x, `react-native-screens` 4.31.0, `react-native-safe-area-context` 5.11.1, `react-native-keychain` 11.0.0, `@react-native-community/blur` 4.4.1, `react-native-blob-util` 1.2.0, AsyncStorage 3.1.1.

## Log Kejujuran

### Selesai

- Migrasi, model, seeder, role/policy, autentikasi sesi, CRUD web, transisi status, riwayat status, dan lampiran privat.
- API Sanctum untuk login/logout/profil/daftar/detail, pembatasan akses, respons JSON, Postman collection, dan tes Feature.
- Mobile Android untuk login, daftar terfilter dan berpaginasi, detail/timeline, membuka lampiran privat, pengaturan BASE_URL, serta sesi/token aman.
- APK debug dan release berhasil dibuat lokal; lint, typecheck, dan tes otomatis telah dijalankan.
- Folder mobile ada di `/mobile`.

### Belum dilakukan atau batasan yang diketahui

- API tidak memiliki endpoint untuk membuat permintaan atau mengubah status; mobile juga belum menyediakan operasi tersebut. Endpoint mutasi status API tidak termasuk enam endpoint inti yang tersedia.
- APK release yang tersedia ditandatangani dengan debug key dan tidak layak untuk produksi.
- MySQL Oracle 8 belum diuji di sesi ini; server lokal MariaDB 12.0.2 tersedia, sedangkan tes PHPUnit memakai SQLite in-memory.
- Belum ada tangkapan layar emulator di `docs/screenshots/`; direktori itu disarankan untuk bukti pengumpulan.
- Konfigurasi deployment Nginx/Apache, domain, TLS, dan keystore produksi harus disesuaikan oleh pengelola lingkungan tujuan.

## Daftar periksa pengumpulan

| Item | Status saat dokumentasi dibuat |
|---|---|
| `/backend` | Ada |
| `/mobile` | Ada; aplikasi mobile React Native CLI |
| APK untuk rilis | Ada lokal di `/release`; tidak dilacak Git. Unggah sebagai aset GitHub Release; release memakai debug signing |
| `README.md` | Ada |
| `/docs/erd.*` | Ada: `docs/erd.md` |
| `/docs/postman_collection.json` | Ada |
| `/docs/pernyataan-ai.md` | Ada; lengkapi nama, verifikasi, tanggal, dan tanda tangan |
| `/backend/.env.example` | Ada; `.env` asli tidak dikumpulkan |
| `/docs/screenshots/` | Belum ada; tambahkan tangkapan layar nyata bila diwajibkan |
| Tag `snapshot-10des` | Belum dibuat |
| Satu ZIP | Belum dibuat |

Setelah perubahan siap dan sudah di-commit, buat tag snapshot. `git archive` berisi berkas sumber yang dilacak Git, bukan APK yang diabaikan:

```sh
git tag -a snapshot-10des -m "Snapshot pengumpulan 10 Desember 2026"
git archive --format=zip --output=../UjiKompetensi-source-snapshot-10des.zip snapshot-10des
```

Lampirkan APK dari `release/` ke GitHub Release dengan tag yang sama. Jika panitia meminta **satu ZIP** yang berisi sumber dan APK, ekstrak arsip sumber ke folder sementara, salin APK ke subfolder `release/`, lalu ZIP folder tersebut. Jangan menambahkan APK besar ke riwayat Git.
