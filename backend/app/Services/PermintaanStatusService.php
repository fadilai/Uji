<?php

namespace App\Services;

use App\Enums\Peran;
use App\Enums\Prioritas;
use App\Enums\StatusPermintaan;
use App\Exceptions\TransisiStatusTidakValidException;
use App\Models\PerangkatDaerah;
use App\Models\Permintaan;
use App\Models\RiwayatStatus;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class PermintaanStatusService
{
    /**
     * Satu-satunya jalur untuk mengubah status permintaan.
     *
     * @var array<string, array<string, string>>
     */
    private const TRANSISI_SAH = [
        'baru' => [
            'diajukan' => 'operator',
        ],
        'diajukan' => [
            'diverifikasi' => 'admin',
            'ditolak' => 'admin',
        ],
        'diverifikasi' => [
            'disetujui' => 'admin',
        ],
        'disetujui' => [
            'dikerjakan' => 'developer',
        ],
        'dikerjakan' => [
            'selesai' => 'developer',
        ],
    ];

    /**
     * @param  array<string, mixed>  $data
     * @param  array{nama_file: string, path: string, ukuran: int, tipe: string}|null  $lampiran
     */
    public function createSubmitted(
        array $data,
        User $pemohon,
        ?array $lampiran = null,
    ): Permintaan {
        if ($pemohon->peran !== Peran::Operator || $pemohon->perangkat_daerah_id === null) {
            throw new AuthorizationException('Hanya operator perangkat daerah yang dapat mengajukan permintaan.');
        }

        if (! PerangkatDaerah::query()->whereKey($pemohon->perangkat_daerah_id)->exists()) {
            throw new AuthorizationException('Perangkat daerah akun ini sudah dinonaktifkan.');
        }

        return DB::transaction(function () use ($data, $pemohon, $lampiran): Permintaan {
            // Lock satu baris bersama agar penomoran tahun yang sama terserialisasi.
            PerangkatDaerah::query()->orderBy('id')->lockForUpdate()->firstOrFail();

            $tahun = now()->year;
            $prefix = 'REQ-'.$tahun.'-';
            $terakhir = Permintaan::withTrashed()
                ->where('nomor', 'like', $prefix.'%')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();
            $urutan = $terakhir === null
                ? 1
                : ((int) substr($terakhir->nomor, strrpos($terakhir->nomor, '-') + 1)) + 1;

            $permintaan = Permintaan::query()->create(array_merge($data, [
                'nomor' => $prefix.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT),
                'status' => StatusPermintaan::Diajukan,
                'perangkat_daerah_id' => $pemohon->perangkat_daerah_id,
                'pemohon_id' => $pemohon->id,
                'developer_id' => null,
                'prioritas' => null,
            ]));

            RiwayatStatus::query()->create([
                'permintaan_id' => $permintaan->id,
                'status_dari' => null,
                'status_ke' => StatusPermintaan::Diajukan,
                'user_id' => $pemohon->id,
                'catatan' => 'Permintaan diajukan.',
                'waktu' => now(),
            ]);

            if ($lampiran !== null) {
                $permintaan->lampiran()->create($lampiran);
            }

            return $permintaan;
        });
    }

    public function transition(
        Permintaan $permintaan,
        User $pelaku,
        StatusPermintaan $statusKe,
        ?string $catatan = null,
        ?Prioritas $prioritas = null,
        ?int $developerId = null,
    ): Permintaan {
        return DB::transaction(function () use (
            $permintaan,
            $pelaku,
            $statusKe,
            $catatan,
            $prioritas,
            $developerId,
        ): Permintaan {
            $permintaan = Permintaan::query()
                ->whereKey($permintaan->id)
                ->lockForUpdate()
                ->firstOrFail();
            $statusDari = $permintaan->status;
            $peranDiizinkan = self::TRANSISI_SAH[$statusDari->value][$statusKe->value] ?? null;

            if ($peranDiizinkan === null) {
                throw new TransisiStatusTidakValidException(
                    "Perpindahan status {$statusDari->value} ke {$statusKe->value} tidak diizinkan.",
                );
            }

            if ($peranDiizinkan === Peran::Developer->value) {
                if ($pelaku->peran !== Peran::Developer || $permintaan->developer_id !== $pelaku->id) {
                    throw new AuthorizationException('Hanya developer yang ditugaskan yang dapat mengubah status ini.');
                }
            } elseif ($pelaku->peran->value !== $peranDiizinkan) {
                throw new AuthorizationException("Peran {$peranDiizinkan} diperlukan untuk aksi ini.");
            }

            if ($statusKe === StatusPermintaan::Ditolak) {
                if (blank($catatan)) {
                    throw new TransisiStatusTidakValidException('Alasan penolakan wajib diisi.');
                }

                $permintaan->alasan_penolakan = $catatan;
            }

            if ($statusKe === StatusPermintaan::Disetujui) {
                if ($prioritas === null || $developerId === null) {
                    throw new TransisiStatusTidakValidException(
                        'Prioritas dan developer wajib ditetapkan sebelum permintaan disetujui.',
                    );
                }

                $developerValid = User::query()
                    ->whereKey($developerId)
                    ->where('peran', Peran::Developer->value)
                    ->exists();

                if (! $developerValid) {
                    throw new TransisiStatusTidakValidException('Developer yang dipilih tidak valid.');
                }

                $permintaan->prioritas = $prioritas;
                $permintaan->developer_id = $developerId;
            }

            if ($statusKe === StatusPermintaan::Selesai && blank($catatan)) {
                throw new TransisiStatusTidakValidException('Catatan penyelesaian wajib diisi.');
            }

            $permintaan->status = $statusKe;
            $permintaan->save();

            RiwayatStatus::query()->create([
                'permintaan_id' => $permintaan->id,
                'status_dari' => $statusDari,
                'status_ke' => $statusKe,
                'user_id' => $pelaku->id,
                'catatan' => $catatan,
                'waktu' => now(),
            ]);

            return $permintaan;
        });
    }

    public function addProgressNote(Permintaan $permintaan, User $developer, string $catatan): void
    {
        DB::transaction(function () use ($permintaan, $developer, $catatan): void {
            $permintaan = Permintaan::query()
                ->whereKey($permintaan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $developer->peran !== Peran::Developer
                || $permintaan->developer_id !== $developer->id
            ) {
                throw new AuthorizationException('Hanya developer yang ditugaskan yang dapat menambahkan progres.');
            }

            if ($permintaan->status !== StatusPermintaan::Dikerjakan) {
                throw new TransisiStatusTidakValidException(
                    'Catatan progres hanya dapat ditambahkan saat permintaan sedang dikerjakan.',
                );
            }

            if (blank($catatan)) {
                throw new TransisiStatusTidakValidException('Catatan progres wajib diisi.');
            }

            RiwayatStatus::query()->create([
                'permintaan_id' => $permintaan->id,
                'status_dari' => $permintaan->status,
                'status_ke' => $permintaan->status,
                'user_id' => $developer->id,
                'catatan' => $catatan,
                'waktu' => now(),
            ]);
        });
    }
}
