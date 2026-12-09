# ERD Sistem Permintaan Pengembangan

```mermaid
erDiagram
    PERANGKAT_DAERAH ||--o{ USERS : memiliki
    PERANGKAT_DAERAH ||--o{ PERMINTAAN : menerima
    USERS ||--o{ PERMINTAAN : mengajukan
    USERS o|--o{ PERMINTAAN : ditugaskan
    PERMINTAAN ||--o{ RIWAYAT_STATUS : mencatat
    USERS ||--o{ RIWAYAT_STATUS : mengubah
    PERMINTAAN ||--o{ LAMPIRAN : memiliki

    PERANGKAT_DAERAH {
        bigint id PK
        string nama UK
        string kode UK
        string jenis
        timestamp created_at
        timestamp updated_at
    }
    USERS {
        bigint id PK
        string nama
        string username UK
        string email UK
        string password
        string peran
        bigint perangkat_daerah_id FK
        timestamp created_at
        timestamp updated_at
    }
    PERMINTAAN {
        bigint id PK
        string nomor UK
        string judul
        string jenis
        text deskripsi
        date target_tanggal
        string prioritas
        string status
        text alasan_penolakan
        bigint perangkat_daerah_id FK
        bigint pemohon_id FK
        bigint developer_id FK
        timestamp created_at
        timestamp updated_at
    }
    RIWAYAT_STATUS {
        bigint id PK
        bigint permintaan_id FK
        string status_dari
        string status_ke
        bigint user_id FK
        text catatan
        timestamp waktu
    }
    LAMPIRAN {
        bigint id PK
        bigint permintaan_id FK
        string nama_file
        string path
        int ukuran
        string tipe
        timestamp created_at
        timestamp updated_at
    }
```

`perangkat_daerah_id` pada `users` dan `developer_id` pada `permintaan` bersifat nullable. Kolom `status_dari` pada riwayat juga nullable untuk status awal permintaan.

## Ekspor ke gambar atau PDF

Salin kode Mermaid di atas (tanpa tanda pagar pembuka/penutup) ke [Mermaid Live Editor](https://mermaid.live), lalu gunakan menu **Actions → PNG/SVG** untuk gambar atau **Print** pada browser dan pilih **Save as PDF**. Alternatifnya, simpan blok Mermaid sebagai berkas `.mmd` lalu gunakan Mermaid CLI (`mmdc -i docs/erd.mmd -o docs/erd.svg`); ubah ekstensi keluaran menjadi `.pdf` untuk PDF.
