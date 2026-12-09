# Pernyataan Penggunaan AI

**Nama peserta:** `[ISI NAMA PESERTA]`

**Alat AI yang dipakai:** AI assistant menggunakan Copilot SDK di VS Code.

## Bagian yang mendapat bantuan AI

| Bagian/berkas | Bentuk bantuan AI | Cara saya memverifikasi |
|---|---|---|
| Backend — migration, model, enum, relasi, seeder, dan [`docs/erd.md`](erd.md) | Membantu menyusun fondasi skema, relasi, dan data uji fiktif pada fase 1. | Saya membaca setiap migration/model, membandingkan ERD dengan skema, dan menjalankan `php artisan migrate:fresh --seed` hanya pada database uji yang aman. |
| Backend — autentikasi web, middleware peran, policy, Blade, dan tes | Membantu merancang login sesi, otorisasi per role, dan tes akses pada fase 2. | Saya mencoba login dengan kelima akun uji, memeriksa respons 403 untuk akses silang, dan menjalankan Feature test. |
| Backend — CRUD permintaan, lampiran, service status, riwayat, dan validasi | Membantu menyusun validasi, alur status, penyimpanan privat, serta tes pada fase 3. | Saya menelusuri tiap aksi dari route ke policy/controller/service, memeriksa riwayat di database, menguji berkas yang ditolak, dan menjalankan tes workflow. |
| Backend web — dashboard, daftar, filter, formulir, detail, dan data master | Membantu membuat halaman Blade responsif, DataTables, dan aksi status AJAX pada fase 4. | Saya memeriksa perilaku tiap role, menguji filter dan pesan validasi, memeriksa escaping/CSRF, dan menguji lebar layar kecil. |
| Backend API — Sanctum, resource, exception handling, Postman, dan tes | Membantu menyelaraskan lima endpoint API, envelope respons, pembatasan akses, serta contoh request pada fase 5. | Saya memeriksa `route:list --path=api`, menjalankan Feature test, serta menjalankan request melalui Postman/curl dengan akun uji. |
| Mobile — `frontend/src`, Android manifest/Gradle, dan dokumentasi Android | Membantu membangun lapisan TypeScript, penyimpanan token aman, layar, navigasi, dan konfigurasi build pada fase 6. | Saya menjalankan typecheck, lint, Jest, Metro dengan Node 22, dan `assembleDebug`/`assembleRelease`; pengujian emulator/perangkat harus saya lengkapi sendiri. |
| Backend — limiter login web, CSRF header, matriks IDOR, dan transisi status | Membantu audit keamanan fase 7 dan membuat tes regresi untuk temuan yang dipilih. | Saya memeriksa middleware route, memastikan header CSRF pada Fetch, meninjau matriks akun seeder, dan menjalankan seluruh `php artisan test`. |
| README dan checklist fresh clone | Bantuan menyusun dokumentasi versi, instalasi, API, keterbatasan, dan pernyataan bantuan AI pada fase 8. | Saya mencocokkan dokumentasi dengan manifest/kode, menjalankan simulasi clone baru, dan memperbarui catatan untuk setiap langkah yang belum dapat dijalankan. |

> **Lengkapi sebelum ditandatangani:** konfirmasi seluruh baris sesuai pekerjaan yang Anda pahami; ubah kolom verifikasi berdasarkan tindakan Anda sendiri dan jangan menyatakan telah menguji sesuatu yang belum dilakukan.

## Pernyataan peserta

Saya menyatakan telah membaca, memahami, dan mampu menjelaskan serta memodifikasi seluruh kode yang dikumpulkan. Saya memahami bahwa alat AI digunakan sebagai bantuan, dan saya bertanggung jawab atas kebenaran, keamanan, serta hasil verifikasi seluruh pekerjaan.

**Tanggal:** `[ISI TANGGAL PENANDATANGANAN]`

**Tanda tangan:** `[TANDA TANGAN PESERTA]`

**Nama jelas:** `[ISI NAMA PESERTA]`
