# KONTEKS PROYEK
Saya sedang mengerjakan uji kompetensi Full Stack Developer (individu, 51 jam). Kamu membantu saya
membangun prototipe "Sistem Pengelolaan Permintaan Pengembangan Aplikasi Perangkat Daerah" untuk
Diskominfo. Saya harus bisa menjelaskan dan mengubah SETIAP baris kode tanpa AI saat sesi praktik,
jadi tulis kode yang sederhana, rapi, idiomatik Laravel, dan beri komentar singkat pada logika penting.

# STACK (WAJIB)
- Backend: Laravel (versi terbaru yang stabil), PHP 8.2+, MVC, migration, seeder, Eloquent ORM
- Database: MySQL 8
- Web: Blade + HTML5/CSS3/JavaScript + Bootstrap 5 + DataTables (jQuery boleh)
- API: Laravel Sanctum (token Bearer), respons JSON seragam
- Mobile: React Native CLI (BUKAN Expo), Android saja, Android 10+, bahasa TypeScript
- Zona waktu Asia/Jakarta, bahasa antarmuka Bahasa Indonesia
- Struktur repo: /backend /mobile /docs /release README.md

# DOMAIN
Peran: admin (Admin Diskominfo), developer, operator (Operator perangkat daerah).
Status: diajukan, diverifikasi, ditolak, disetujui, dikerjakan, selesai.

Perpindahan status yang SAH (selain ini harus ditolak server dengan pesan galat jelas):
| Dari | Ke | Oleh | Syarat |
| (baru) | diajukan | operator | form valid |
| diajukan | diverifikasi | admin | - |
| diajukan | ditolak | admin | alasan penolakan wajib |
| diverifikasi | disetujui | admin | prioritas DAN developer sudah ditetapkan |
| disetujui | dikerjakan | developer yang ditugaskan | - |
| dikerjakan | selesai | developer yang ditugaskan | catatan penyelesaian wajib |

Hak akses:
- admin: kelola user & perangkat daerah, lihat semua permintaan, verifikasi/tolak, set prioritas, tugaskan developer. TIDAK boleh mengubah status dikerjakan/selesai.
- developer: hanya melihat permintaan yang ditugaskan kepadanya, ubah status dikerjakan/selesai, tambah catatan progres. TIDAK boleh verifikasi/tolak.
- operator: buat/ubah/hapus permintaan MILIKNYA hanya saat status "diajukan"; lihat status & riwayat permintaan perangkat daerahnya saja. TIDAK boleh mengubah status.
- Tidak ada peran yang boleh menghapus riwayat_status.
- Pembatasan WAJIB di backend (route middleware, policy, controller), bukan sekadar menyembunyikan tombol.

# SKEMA DATABASE (nama boleh disesuaikan, atribut minimum ini wajib)
- perangkat_daerah: id, nama, kode, jenis (dinas/badan/kecamatan)
- users: id, nama, username (unik), email, password (hash), peran, perangkat_daerah_id (nullable, untuk operator)
- permintaan: id, nomor (unik, format REQ-2026-0001), judul, jenis (aplikasi_baru/pengembangan_fitur/perbaikan_bug),
  deskripsi, target_tanggal, prioritas (rendah/sedang/tinggi, nullable), status, alasan_penolakan (nullable),
  perangkat_daerah_id, pemohon_id, developer_id (nullable), timestamps
- riwayat_status: id, permintaan_id, status_dari (nullable), status_ke, user_id, catatan, waktu
- lampiran: id, permintaan_id, nama_file, path, ukuran, tipe
Wajib: foreign key, indeks pada kolom relasi & kolom yang dicari (status, nomor, judul, perangkat_daerah_id, developer_id).

# KEAMANAN MINIMUM
- Eloquent/query terparameter (anti SQL injection), output Blade di-escape (anti XSS), CSRF aktif di semua form web
- Password di-hash bcrypt/argon2, tidak ada password/token tersimpan atau tercatat di log/respons
- Halaman & endpoint terbatas tidak bisa dibuka hanya dengan mengganti URL/ID (cek policy di setiap aksi, cegah IDOR)
- Upload: hanya PDF/JPG/PNG, maks 2 MB, simpan di storage PRIVAT (bukan folder publik yang bisa dieksekusi), unduh lewat controller yang mengecek hak akses, nama file di-generate acak
- APP_DEBUG=false di produksi, tidak ada stack trace di respons API
- Kredensial hanya di .env (JANGAN di-commit), sediakan backend/.env.example

# STANDAR RESPONS API
Semua respons JSON: { "success": bool, "message": string, "data": object|array|null, "meta": {page, per_page, total} (jika paginasi) }
Error: success=false + message jelas. Kode HTTP: 200, 401 (token salah/tidak ada/login gagal), 403 (tidak berhak),
404 (tidak ditemukan), 422 (validasi, sertakan objek "errors" per field), 500 (tanpa stack trace).

# ATURAN KERJA UNTUK KAMU (AI)
1. Kerjakan HANYA fase yang saya minta. Jangan menambah fitur di luar permintaan.
2. Sebelum menulis kode, tulis rencana singkat (daftar berkas yang akan dibuat/diubah).
3. Setelah selesai, berikan: (a) daftar berkas, (b) perintah untuk menjalankan, (c) cara menguji manual, (d) hal yang belum selesai/risiko.
4. Jangan mengarang kredensial/data nyata. Data uji fiktif.
5. Jika ada ambiguitas, pilih opsi paling sederhana dan sebutkan asumsinya.
6. Prioritaskan alur end-to-end yang berjalan di atas fitur tambahan.