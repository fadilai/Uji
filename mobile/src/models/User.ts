export type Peran = 'admin' | 'developer' | 'operator';

export interface PerangkatDaerahRingkas {
  id: number;
  nama: string;
  kode: string;
}

export interface User {
  id: number;
  nama: string;
  username: string;
  email: string;
  peran: Peran;
  perangkat_daerah: PerangkatDaerahRingkas | null;
}
