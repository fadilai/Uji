import type { RiwayatStatus, StatusPermintaan } from './RiwayatStatus';
import type { User } from './User';

export interface Permintaan {
  id: number;
  nomor: string;
  judul: string;
  jenis: string;
  status: StatusPermintaan;
  prioritas: string | null;
  perangkat_daerah: string | null;
  target_tanggal: string | null;
  updated_at: string;
}

export interface Lampiran {
  id: number;
  nama_file: string;
  ukuran: number;
  tipe: string;
  url?: string;
}

export interface PermintaanDetail extends Permintaan {
  deskripsi: string;
  alasan_penolakan: string | null;
  pemohon: User | null;
  developer: User | null;
  riwayat_status: RiwayatStatus[];
  lampiran: Lampiran[];
}
