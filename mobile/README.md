# Aplikasi Mobile Permintaan Pengembangan

Aplikasi Android berbasis React Native CLI (bare workflow) untuk masuk, melihat daftar permintaan sesuai hak akses akun, membuka detail beserta timeline status, dan mengatur alamat server API. Proyek mobile ada di `mobile/`; proyek iOS bawaan tidak digunakan.

## Struktur

```text
src/
  config/       BASE_URL dan validasinya
  services/     fetch API, autentikasi, dan permintaan
  models/       tipe data TypeScript
  store/        AuthContext + useReducer
  screens/      Login, daftar, detail, dan pengaturan
  components/   badge status, empty/error/loading state
  navigation/   React Navigation native stack
android/        proyek Android dan konfigurasi Gradle
```

Token disimpan di Android Keystore melalui `react-native-keychain`. `AsyncStorage` hanya menyimpan alamat server. Respons 401 menghapus sesi lokal, permintaan jaringan memiliki batas waktu 15 detik, dan token tidak dicetak ke log.

## Versi utama

Versi yang dipasang di `package.json`:

| Library | Versi |
| --- | --- |
| React Native | 0.89.0 |
| React | 19.3.0 |
| `@react-native-community/cli` | 21.1.2 |
| `@react-navigation/native` | ^7.5.3 |
| `@react-navigation/native-stack` | ^7.21.2 |
| `react-native-screens` | ^4.31.0 |
| `react-native-safe-area-context` | ^5.11.1 |
| `react-native-keychain` | ^11.0.0 |
| `@react-native-community/blur` | ^4.4.1 |
| `react-native-blob-util` | ^1.2.0 |
| `@react-native-async-storage/async-storage` | ^3.1.1 |

Versi navigasi 7.x dan modul native di atas dipasang bersama React Native 0.89.0 dan autolinking CLI. Gunakan Node.js **22.13.0 atau lebih baru** sesuai `engines` di `package.json`.

## Prasyarat Android

- Node.js 22.13+ dan npm.
- JDK 17 (`java -version`).
- Android Studio dengan Android SDK Platform 37, Android Build Tools 37.0.0, serta platform-tools.
- `ANDROID_HOME` menunjuk ke lokasi Android SDK (contoh macOS: `$HOME/Library/Android/sdk`). Tambahkan `$ANDROID_HOME/platform-tools` ke `PATH`. `ANDROID_SDK_ROOT` dapat diarahkan ke lokasi yang sama bila diwajibkan konfigurasi lokal.
- Emulator Android 10+ atau perangkat Android 10+ dengan USB debugging aktif.

## Menjalankan aplikasi

Dari folder `mobile/`, gunakan Node.js 22.13+ untuk setiap perintah:

```sh
npm install
npx react-native start
```

Di terminal lain, jalankan emulator/perangkat yang sudah tersambung:

```sh
npx react-native run-android
```

Atau jalankan melalui skrip `npm run android`. Jalankan pemeriksaan kode dengan `npm run typecheck`, `npm run lint`, dan `npm test -- --runInBand`.

Jika shell masih memakai Node 20 dan Node 22 belum dipasang secara global, gunakan Node 22.13.1 sementara pada **kedua** terminal:

```sh
# Terminal 1: Metro
npx --yes --package=node@22.13.1 -c 'node --version && npm start'

# Terminal 2: instal/build dan jalankan ke emulator
npx --yes --package=node@22.13.1 -c 'npm run android'
```

Pastikan baris versi mencetak `v22.13.1` atau lebih baru. Jangan jalankan Metro dari terminal lama yang masih memakai Node 20.

## Mengatur alamat server

Layar **Pengaturan alamat server** tersedia dari halaman masuk dan menu aplikasi. Masukkan alamat dasar `http://host:port` atau `https://host:port` tanpa akhiran `/api`, path, query, atau kredensial. Nilai disimpan lokal dan dapat diubah tanpa membangun ulang APK.

- Nilai bawaan aplikasi mengarah ke server produksi `https://permintaan.direbahin.id`. Untuk backend lokal, emulator Android mengakses localhost komputer melalui `http://10.0.2.2:8000`.
- Perangkat fisik memakai IP LAN komputer, misalnya `http://192.168.1.10:8000`; keduanya harus berada di Wi-Fi yang sama. Pastikan firewall mengizinkan koneksi dan server backend menerima koneksi LAN, misalnya jalankan Laravel dengan `php artisan serve --host=0.0.0.0 --port=8000`.
- Aplikasi menyertakan izin `INTERNET` dan `android:usesCleartextTraffic="true"` untuk pengujian backend lokal via HTTP. Gunakan HTTPS untuk server produksi; jangan mengandalkan HTTP cleartext untuk data nyata.

## Build APK lokal

Debug:

```sh
cd android
./gradlew assembleDebug
```

Release:

```sh
cd android
./gradlew assembleRelease
```

Build menghasilkan APK terpisah untuk setiap ABI (`armeabi-v7a`, `arm64-v8a`, `x86`, `x86_64`), tanpa universal APK. Pilih satu yang cocok dengan perangkat; ponsel modern umumnya `arm64-v8a`, emulator umumnya `x86_64`:

```text
android/app/build/outputs/apk/debug/app-arm64-v8a-debug.apk
android/app/build/outputs/apk/release/app-arm64-v8a-release.apk
```

Konfigurasi memakai debug keystore (`android/app/debug.keystore`) untuk build debug. Jika variabel signing release tidak diisi, build release juga ditandatangani dengan debug key **hanya untuk pengujian internal**; APK tersebut tidak layak untuk distribusi produksi/Play Store.

Untuk menandatangani build release dengan keystore milik Anda, atur variabel berikut di shell sebelum build. Jangan masukkan kata sandi atau keystore ke Git:

```sh
export ANDROID_RELEASE_STORE_FILE="/path/aman/keystore.jks"
export ANDROID_RELEASE_STORE_PASSWORD="kata-sandi-keystore"
export ANDROID_RELEASE_KEY_ALIAS="alias-kunci"
export ANDROID_RELEASE_KEY_PASSWORD="kata-sandi-kunci"
cd android
./gradlew assembleRelease
```

Salin APK ke folder `release/` pada root repositori dari `mobile/`:

```sh
mkdir -p ../release
cp android/app/build/outputs/apk/release/app-*-release.apk ../release/
```

Periksa ABI perangkat lalu pasang APK debug yang sesuai. Contoh untuk emulator x86_64:

```sh
adb shell getprop ro.product.cpu.abi
adb install -r android/app/build/outputs/apk/debug/app-x86_64-debug.apk
```

Setelah aplikasi dibuka, masuk ke **Pengaturan alamat server**, atur URL sesuai emulator/perangkat, simpan, lalu masuk memakai akun yang tersedia di backend.
