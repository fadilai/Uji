<?php

namespace Tests\Feature;

use App\Enums\JenisPermintaan;
use App\Enums\Peran;
use App\Enums\Prioritas;
use App\Enums\StatusPermintaan;
use App\Exceptions\TransisiStatusTidakValidException;
use App\Models\Lampiran;
use App\Models\PerangkatDaerah;
use App\Models\Permintaan;
use App\Models\RiwayatStatus;
use App\Models\User;
use App\Services\PermintaanStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PermintaanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_create_a_request_with_a_private_attachment(): void
    {
        Storage::fake('private');
        [$operator, $unit] = $this->createOperator();

        $response = $this->actingAs($operator)->post(route('permintaan.store'), [
            'judul' => 'Aplikasi layanan warga',
            'jenis' => JenisPermintaan::AplikasiBaru->value,
            'deskripsi' => 'Membuat aplikasi layanan fiktif.',
            'target_tanggal' => now()->addDay()->toDateString(),
            'status' => StatusPermintaan::Selesai->value,
            'developer_id' => 999,
            'lampiran' => UploadedFile::fake()->create('spesifikasi.pdf', 20, 'application/pdf'),
        ]);

        $permintaan = Permintaan::query()->firstOrFail();
        $lampiran = Lampiran::query()->firstOrFail();

        $response->assertRedirect(route('permintaan.show', $permintaan));
        $this->assertSame('REQ-'.now()->year.'-0001', $permintaan->nomor);
        $this->assertSame(StatusPermintaan::Diajukan, $permintaan->status);
        $this->assertSame($operator->id, $permintaan->pemohon_id);
        $this->assertSame($unit->id, $permintaan->perangkat_daerah_id);
        $this->assertNull($permintaan->developer_id);
        $riwayatAwal = $permintaan->riwayatStatus()->firstOrFail();
        $this->assertNull($riwayatAwal->status_dari);
        $this->assertSame(StatusPermintaan::Diajukan, $riwayatAwal->status_ke);
        $this->assertSame('spesifikasi.pdf', $lampiran->nama_file);
        $this->assertNotSame('spesifikasi.pdf', $lampiran->path);
        Storage::disk('private')->assertExists($lampiran->path);

        $this->actingAs($operator)->post(route('permintaan.store'), [
            'judul' => 'Permintaan kedua',
            'jenis' => JenisPermintaan::PerbaikanBug->value,
            'deskripsi' => 'Memastikan nomor urut bertambah.',
        ])->assertRedirect();
        $this->assertSame(
            'REQ-'.now()->year.'-0002',
            Permintaan::query()->where('judul', 'Permintaan kedua')->firstOrFail()->nomor,
        );
    }

    public function test_valid_status_transitions_and_progress_are_written_to_history(): void
    {
        [$operator, $unit] = $this->createOperator();
        $admin = $this->createUser('admin', Peran::Admin, $unit);
        $developer = $this->createUser('dev1', Peran::Developer, $unit);

        $this->actingAs($operator)->post(route('permintaan.store'), [
            'judul' => 'Fitur pelaporan',
            'jenis' => JenisPermintaan::PengembanganFitur->value,
            'deskripsi' => 'Menambah laporan fiktif.',
        ])->assertRedirect();
        $permintaan = Permintaan::query()->firstOrFail();

        $this->actingAs($admin)
            ->patchJson(route('permintaan.verify', $permintaan))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'diverifikasi');
        $this->actingAs($admin)
            ->patch(route('permintaan.approve', $permintaan), [
                'prioritas' => Prioritas::Tinggi->value,
                'developer_id' => $developer->id,
            ])
            ->assertRedirect();
        $this->actingAs($developer)
            ->patch(route('permintaan.start-work', $permintaan))
            ->assertRedirect();
        $this->actingAs($developer)
            ->post(route('permintaan.progress', $permintaan), [
                'catatan' => 'Struktur awal sudah dibuat.',
            ])
            ->assertRedirect();
        $this->actingAs($developer)
            ->patch(route('permintaan.complete', $permintaan), [
                'catatan' => 'Fitur selesai dan sudah diuji.',
            ])
            ->assertRedirect();

        $permintaan->refresh();
        $this->assertSame(StatusPermintaan::Selesai, $permintaan->status);
        $this->assertSame(Prioritas::Tinggi, $permintaan->prioritas);
        $this->assertSame($developer->id, $permintaan->developer_id);
        $this->assertSame([
            'diajukan',
            'diverifikasi',
            'disetujui',
            'dikerjakan',
            'dikerjakan',
            'selesai',
        ], $permintaan->riwayatStatus()->orderBy('id')->pluck('status_ke')->map(
            fn (StatusPermintaan $status) => $status->value,
        )->all());
        $this->assertSame(
            'Struktur awal sudah dibuat.',
            $permintaan->riwayatStatus()->where('catatan', 'Struktur awal sudah dibuat.')->firstOrFail()->catatan,
        );
    }

    public function test_admin_can_reject_with_a_reason_and_reason_is_saved(): void
    {
        [$operator, $unit] = $this->createOperator();
        $admin = $this->createUser('admin', Peran::Admin, $unit);
        $permintaan = $this->createSubmittedRequest($operator);

        $this->actingAs($admin)
            ->patch(route('permintaan.reject', $permintaan), [
                'alasan_penolakan' => 'Permintaan di luar cakupan.',
            ])
            ->assertRedirect();

        $this->assertSame(StatusPermintaan::Ditolak, $permintaan->fresh()->status);
        $this->assertSame('Permintaan di luar cakupan.', $permintaan->fresh()->alasan_penolakan);
        $this->assertSame(2, $permintaan->riwayatStatus()->count());
    }

    public function test_request_fields_and_past_target_date_are_validated(): void
    {
        [$operator] = $this->createOperator();

        $this->actingAs($operator)
            ->from(route('permintaan.create'))
            ->post(route('permintaan.store'), [
                'jenis' => 'jenis-tidak-valid',
                'deskripsi' => 'Deskripsi ada, tetapi input lain tidak valid.',
                'target_tanggal' => now()->subDay()->toDateString(),
            ])
            ->assertRedirect(route('permintaan.create'))
            ->assertSessionHasErrors(['judul', 'jenis', 'target_tanggal']);

        $this->assertDatabaseCount('permintaan', 0);
    }

    public function test_approval_preconditions_leave_status_and_history_unchanged(): void
    {
        [$operator, $unit] = $this->createOperator();
        $admin = $this->createUser('admin', Peran::Admin, $unit);
        $permintaan = $this->createSubmittedRequest($operator);
        $service = app(PermintaanStatusService::class);
        $service->transition($permintaan, $admin, StatusPermintaan::Diverifikasi);

        try {
            $service->transition($permintaan, $admin, StatusPermintaan::Disetujui);
            $this->fail('Persetujuan tanpa prioritas dan developer harus ditolak.');
        } catch (TransisiStatusTidakValidException $exception) {
            $this->assertSame(
                'Prioritas dan developer wajib ditetapkan sebelum permintaan disetujui.',
                $exception->getMessage(),
            );
        }

        $this->assertSame(StatusPermintaan::Diverifikasi, $permintaan->fresh()->status);
        $this->assertSame(2, $permintaan->riwayatStatus()->count());
    }

    public function test_invalid_transition_and_unauthorized_status_changes_are_rejected(): void
    {
        [$operator, $unit] = $this->createOperator();
        $admin = $this->createUser('admin', Peran::Admin, $unit);
        $assignedDeveloper = $this->createUser('dev1', Peran::Developer, $unit);
        $otherDeveloper = $this->createUser('dev2', Peran::Developer, $unit);
        $permintaan = $this->createSubmittedRequest($operator);
        $permintaan->update(['developer_id' => $assignedDeveloper->id]);

        $this->actingAs($assignedDeveloper)
            ->patchJson(route('permintaan.complete', $permintaan), [
                'catatan' => 'Tidak boleh selesai sebelum dikerjakan.',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath(
                'message',
                'Perpindahan status diajukan ke selesai tidak diizinkan.',
            );

        $this->actingAs($operator)
            ->patch(route('permintaan.verify', $permintaan))
            ->assertForbidden();

        $permintaan->update(['status' => StatusPermintaan::Disetujui]);
        $this->actingAs($otherDeveloper)
            ->patch(route('permintaan.start-work', $permintaan))
            ->assertForbidden();

        $this->assertNotSame(StatusPermintaan::Selesai, $permintaan->fresh()->status);
        $this->assertSame(1, RiwayatStatus::query()->where('permintaan_id', $permintaan->id)->count());

        $this->actingAs($admin)
            ->patch(route('permintaan.approve', $permintaan), [
                'prioritas' => Prioritas::Sedang->value,
                'developer_id' => $assignedDeveloper->id,
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_every_illegal_web_status_transition_is_rejected_with_a_clear_error(): void
    {
        [$operator, $unit] = $this->createOperator();
        $admin = $this->createUser('admin-matrix', Peran::Admin, $unit);
        $developer = $this->createUser('dev-matrix', Peran::Developer, $unit);

        $actions = [
            [
                StatusPermintaan::Diverifikasi,
                'permintaan.verify',
                'patch',
                $admin,
                [],
            ],
            [
                StatusPermintaan::Ditolak,
                'permintaan.reject',
                'patch',
                $admin,
                ['alasan_penolakan' => 'Alasan penolakan uji.'],
            ],
            [
                StatusPermintaan::Disetujui,
                'permintaan.approve',
                'patch',
                $admin,
                [
                    'prioritas' => Prioritas::Sedang->value,
                    'developer_id' => $developer->id,
                ],
            ],
            [
                StatusPermintaan::Dikerjakan,
                'permintaan.start-work',
                'patch',
                $developer,
                [],
            ],
            [
                StatusPermintaan::Selesai,
                'permintaan.complete',
                'patch',
                $developer,
                ['catatan' => 'Catatan penyelesaian uji.'],
            ],
        ];
        $validSources = [
            StatusPermintaan::Diverifikasi->value => StatusPermintaan::Diajukan,
            StatusPermintaan::Ditolak->value => StatusPermintaan::Diajukan,
            StatusPermintaan::Disetujui->value => StatusPermintaan::Diverifikasi,
            StatusPermintaan::Dikerjakan->value => StatusPermintaan::Disetujui,
            StatusPermintaan::Selesai->value => StatusPermintaan::Dikerjakan,
        ];

        foreach (StatusPermintaan::cases() as $sourceStatus) {
            $permintaan = $this->createSubmittedRequest($operator);
            $permintaan->update([
                'status' => $sourceStatus,
                'prioritas' => Prioritas::Sedang,
                'developer_id' => $developer->id,
            ]);

            foreach ($actions as [$targetStatus, $routeName, $method, $actor, $payload]) {
                if ($validSources[$targetStatus->value] === $sourceStatus) {
                    continue;
                }

                $message = "Perpindahan status {$sourceStatus->value} ke {$targetStatus->value} tidak diizinkan.";
                $url = route($routeName, $permintaan);
                $response = $this->actingAs($actor)
                    ->from(route('permintaan.show', $permintaan))
                    ->{$method}($url, $payload);

                $response->assertRedirect(route('permintaan.show', $permintaan))
                    ->assertSessionHasErrors(['status' => $message]);

                $this->assertSame($sourceStatus, $permintaan->fresh()->status);
            }

            if ($sourceStatus !== StatusPermintaan::Dikerjakan) {
                $this->actingAs($developer)
                    ->from(route('permintaan.show', $permintaan))
                    ->post(route('permintaan.progress', $permintaan), [
                        'catatan' => 'Catatan progres tidak boleh disimpan.',
                    ])
                    ->assertRedirect(route('permintaan.show', $permintaan))
                    ->assertSessionHasErrors([
                        'status' => 'Catatan progres hanya dapat ditambahkan saat permintaan sedang dikerjakan.',
                    ]);
            }
        }
    }

    public function test_invalid_attachment_type_and_size_are_rejected(): void
    {
        Storage::fake('private');
        [$operator] = $this->createOperator();

        $data = [
            'judul' => 'Permintaan lampiran',
            'jenis' => JenisPermintaan::PerbaikanBug->value,
            'deskripsi' => 'Memeriksa validasi berkas.',
        ];

        $this->actingAs($operator)
            ->from(route('permintaan.create'))
            ->post(route('permintaan.store'), $data + [
                'lampiran' => UploadedFile::fake()->create('program.exe', 50, 'application/x-msdownload'),
            ])
            ->assertRedirect(route('permintaan.create'))
            ->assertSessionHasErrors('lampiran');

        $this->actingAs($operator)
            ->from(route('permintaan.create'))
            ->post(route('permintaan.store'), $data + [
                'lampiran' => UploadedFile::fake()->create('terlalu-besar.pdf', 2049, 'application/pdf'),
            ])
            ->assertRedirect(route('permintaan.create'))
            ->assertSessionHasErrors('lampiran');

        $this->assertDatabaseCount('permintaan', 0);
    }

    public function test_operator_can_update_and_soft_delete_without_deleting_history(): void
    {
        Storage::fake('private');
        [$operator] = $this->createOperator();
        $permintaan = $this->createSubmittedRequest($operator);
        $file = UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf');

        $this->actingAs($operator)
            ->put(route('permintaan.update', $permintaan), [
                'judul' => 'Judul diperbarui',
                'jenis' => JenisPermintaan::AplikasiBaru->value,
                'deskripsi' => 'Deskripsi diperbarui.',
                'lampiran' => $file,
            ])
            ->assertRedirect();

        $path = $permintaan->lampiran()->firstOrFail()->path;
        Storage::disk('private')->assertExists($path);
        $jumlahRiwayat = $permintaan->riwayatStatus()->count();

        $this->actingAs($operator)
            ->delete(route('permintaan.destroy', $permintaan))
            ->assertRedirect(route('permintaan.index'));

        $this->assertSoftDeleted('permintaan', ['id' => $permintaan->id]);
        $this->assertSame($jumlahRiwayat, $permintaan->riwayatStatus()->count());
        Storage::disk('private')->assertMissing($path);
    }

    public function test_only_authorized_user_can_download_private_attachment(): void
    {
        Storage::fake('private');
        [$operator, $unit] = $this->createOperator();
        [$otherOperator] = $this->createOperator('operator-lain', 'Dinas Lain');
        $permintaan = $this->createSubmittedRequest($operator);
        $path = 'lampiran/private-test.pdf';
        Storage::disk('private')->put($path, 'PDF fiktif');
        $lampiran = $permintaan->lampiran()->create([
            'nama_file' => 'private-test.pdf',
            'path' => $path,
            'ukuran' => 10,
            'tipe' => 'application/pdf',
        ]);

        $this->actingAs($otherOperator)
            ->get(route('lampiran.download', $lampiran))
            ->assertForbidden();

        $this->actingAs($operator)
            ->get(route('lampiran.download', $lampiran))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    private function createOperator(
        string $username = 'operator',
        string $unitName = 'Dinas Contoh',
    ): array {
        $unit = PerangkatDaerah::query()->create([
            'nama' => $unitName,
            'kode' => 'UNIT-'.str_replace('.', '-', $username),
            'jenis' => 'dinas',
        ]);

        return [$this->createUser($username, Peran::Operator, $unit), $unit];
    }

    private function createUser(string $username, Peran $role, PerangkatDaerah $unit): User
    {
        return User::query()->create([
            'nama' => $username,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => 'password-test',
            'peran' => $role,
            'perangkat_daerah_id' => $unit->id,
        ]);
    }

    private function createSubmittedRequest(User $operator): Permintaan
    {
        return app(PermintaanStatusService::class)->createSubmitted([
            'judul' => 'Permintaan uji',
            'jenis' => JenisPermintaan::AplikasiBaru,
            'deskripsi' => 'Data fiktif untuk menguji alur status.',
        ], $operator);
    }
}
