export type StatusPermintaan =
  | 'diajukan'
  | 'diverifikasi'
  | 'ditolak'
  | 'disetujui'
  | 'dikerjakan'
  | 'selesai';

export interface RiwayatStatus {
  id: number;
  status_dari: StatusPermintaan | null;
  status_ke: StatusPermintaan;
  catatan: string | null;
  waktu: string;
  user: {
    id: number;
    nama: string;
  };
}
