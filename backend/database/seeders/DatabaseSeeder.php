<?php

namespace Database\Seeders;

use App\Enums\JenisPermintaan;
use App\Enums\Peran;
use App\Enums\Prioritas;
use App\Enums\StatusPermintaan;
use App\Models\PerangkatDaerah;
use App\Models\Permintaan;
use App\Models\RiwayatStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $perangkatDaerah = collect([
            ['nama' => 'Diskominfo', 'kode' => 'DKI-001', 'jenis' => 'dinas'],
            ['nama' => 'Dinas Contoh A', 'kode' => 'DCA-002', 'jenis' => 'dinas'],
            ['nama' => 'Kecamatan Contoh B', 'kode' => 'KCB-003', 'jenis' => 'kecamatan'],
            ['nama' => 'Dinas Contoh C', 'kode' => 'DCC-004', 'jenis' => 'dinas'],
            ['nama' => 'Badan Contoh D', 'kode' => 'BCD-005', 'jenis' => 'badan'],
        ])->mapWithKeys(fn (array $data) => [
            $data['nama'] => PerangkatDaerah::query()->create($data),
        ]);

        $buatUser = static fn (
            string $nama,
            string $username,
            string $email,
            string $password,
            Peran $peran,
            ?int $perangkatDaerahId,
        ): User => User::query()->create([
            'nama' => $nama,
            'username' => $username,
            'email' => $email,
            'password' => Hash::make($password),
            'peran' => $peran,
            'perangkat_daerah_id' => $perangkatDaerahId,
        ]);

        $admin = $buatUser(
            'Admin Diskominfo',
            'admin',
            'admin@example.test',
            'Admin#2026',
            Peran::Admin,
            $perangkatDaerah['Diskominfo']->id,
        );
        $dev1 = $buatUser(
            'Developer Satu',
            'dev1',
            'dev1@example.test',
            'Dev#2026',
            Peran::Developer,
            $perangkatDaerah['Diskominfo']->id,
        );
        $dev2 = $buatUser(
            'Developer Dua',
            'dev2',
            'dev2@example.test',
            'Dev#2026',
            Peran::Developer,
            $perangkatDaerah['Diskominfo']->id,
        );
        $operatorDinas = $buatUser(
            'Operator Dinas Contoh A',
            'operator.dinas',
            'operator.dinas@example.test',
            'Operator#2026',
            Peran::Operator,
            $perangkatDaerah['Dinas Contoh A']->id,
        );
        $operatorKecamatan = $buatUser(
            'Operator Kecamatan Contoh B',
            'operator.kecamatan',
            'operator.kecamatan@example.test',
            'Operator#2026',
            Peran::Operator,
            $perangkatDaerah['Kecamatan Contoh B']->id,
        );

        $alurStatus = [
            [StatusPermintaan::Diajukan, [StatusPermintaan::Diajukan]],
            [StatusPermintaan::Diverifikasi, [
                StatusPermintaan::Diajukan,
                StatusPermintaan::Diverifikasi,
            ]],
            [StatusPermintaan::Ditolak, [
                StatusPermintaan::Diajukan,
                StatusPermintaan::Ditolak,
            ]],
            [StatusPermintaan::Disetujui, [
                StatusPermintaan::Diajukan,
                StatusPermintaan::Diverifikasi,
                StatusPermintaan::Disetujui,
            ]],
            [StatusPermintaan::Dikerjakan, [
                StatusPermintaan::Diajukan,
                StatusPermintaan::Diverifikasi,
                StatusPermintaan::Disetujui,
                StatusPermintaan::Dikerjakan,
            ]],
            [StatusPermintaan::Selesai, [
                StatusPermintaan::Diajukan,
                StatusPermintaan::Diverifikasi,
                StatusPermintaan::Disetujui,
                StatusPermintaan::Dikerjakan,
                StatusPermintaan::Selesai,
            ]],
        ];

        $prioritasLanjutan = [Prioritas::Rendah, Prioritas::Sedang, Prioritas::Tinggi];
        $nomorUrut = 1;

        foreach ($alurStatus as [$statusAkhir, $statusDalamAlur]) {
            for ($urutan = 0; $urutan < 3; $urutan++) {
                $pemohon = $urutan % 2 === 0 ? $operatorDinas : $operatorKecamatan;
                $butuhDeveloper = in_array($statusAkhir, [
                    StatusPermintaan::Disetujui,
                    StatusPermintaan::Dikerjakan,
                    StatusPermintaan::Selesai,
                ], true);
                $developer = $urutan % 2 === 0 ? $dev1 : $dev2;
                $prioritas = $butuhDeveloper ? $prioritasLanjutan[$urutan] : null;
                $alasanPenolakan = $statusAkhir === StatusPermintaan::Ditolak
                    ? 'Permintaan berada di luar ruang lingkup layanan saat ini.'
                    : null;

                $permintaan = Permintaan::query()->create([
                    'nomor' => 'REQ-2026-'.str_pad((string) $nomorUrut, 4, '0', STR_PAD_LEFT),
                    'judul' => 'Permintaan contoh '.$nomorUrut,
                    'jenis' => JenisPermintaan::cases()[($nomorUrut - 1) % count(JenisPermintaan::cases())],
                    'deskripsi' => 'Data fiktif untuk menguji alur permintaan pengembangan aplikasi.',
                    'target_tanggal' => now()->addDays(30 + $nomorUrut)->toDateString(),
                    'prioritas' => $prioritas,
                    'status' => $statusAkhir,
                    'alasan_penolakan' => $alasanPenolakan,
                    'perangkat_daerah_id' => $pemohon->perangkat_daerah_id,
                    'pemohon_id' => $pemohon->id,
                    'developer_id' => $butuhDeveloper ? $developer->id : null,
                ]);

                $statusSebelumnya = null;
                foreach ($statusDalamAlur as $langkah => $status) {
                    $aktor = match ($status) {
                        StatusPermintaan::Diajukan => $pemohon,
                        StatusPermintaan::Diverifikasi,
                        StatusPermintaan::Ditolak,
                        StatusPermintaan::Disetujui => $admin,
                        StatusPermintaan::Dikerjakan,
                        StatusPermintaan::Selesai => $developer,
                    };

                    RiwayatStatus::query()->create([
                        'permintaan_id' => $permintaan->id,
                        'status_dari' => $statusSebelumnya,
                        'status_ke' => $status,
                        'user_id' => $aktor->id,
                        'catatan' => 'Status diperbarui menjadi '.$status->value.'.',
                        'waktu' => now()->subDays(count($statusDalamAlur) - $langkah),
                    ]);

                    $statusSebelumnya = $status;
                }

                $nomorUrut++;
            }
        }
    }
}
