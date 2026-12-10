<?php

namespace Tests\Feature;

use App\Enums\JenisPermintaan;
use App\Enums\Peran;
use App\Enums\StatusPermintaan;
use App\Models\Lampiran;
use App\Models\PerangkatDaerah;
use App\Models\Permintaan;
use App\Models\RiwayatStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ApiMobileTest extends TestCase
{
    use RefreshDatabase;

    private int $requestIndex = 1;

    public function test_login_accepts_username_or_email_and_returns_a_scoped_token_and_user(): void
    {
        $unit = $this->createUnit('Dinas A', 'DA-001');
        $user = $this->createUser('operator-a', Peran::Operator, $unit);

        foreach (['username' => 'operator-a', 'email' => 'operator-a@example.test'] as $field => $identity) {
            $response = $this->postJson('/api/login', [
                $field => $identity,
                'password' => 'Password#2026',
            ]);

            $response->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonStructure([
                    'success',
                    'message',
                    'data' => ['token', 'user' => ['id', 'nama', 'username', 'email', 'peran', 'perangkat_daerah']],
                    'meta',
                ])
                ->assertJsonPath('data.user.id', $user->id)
                ->assertJsonPath('data.user.peran', 'operator')
                ->assertJsonMissingPath('data.user.password');

            $this->assertIsString($response->json('data.token'));
            $this->assertNotSame('', $response->json('data.token'));
        }

        $this->assertDatabaseCount('personal_access_tokens', 2);
    }

    public function test_invalid_login_returns_401_and_invalid_input_returns_field_errors(): void
    {
        $this->postJson('/api/login', [
            'username' => 'not-found',
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null)
            ->assertJsonPath('message', 'Username/email atau password tidak valid.');

        $this->postJson('/api/login', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['username', 'password']]);
    }

    public function test_me_returns_safe_user_data_and_logout_revokes_only_the_current_token(): void
    {
        $unit = $this->createUnit('Dinas A', 'DA-001');
        $user = $this->createUser('operator-a', Peran::Operator, $unit);
        $firstToken = $user->createToken('mobile-one')->plainTextToken;
        $secondToken = $user->createToken('mobile-two')->plainTextToken;

        $this->getJsonWithToken($firstToken, '/api/me')
            ->assertOk()
            ->assertJsonPath('data.username', 'operator-a')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.token');

        $this->postJsonWithToken($firstToken, '/api/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJsonWithToken($firstToken, '/api/me')
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
        $this->getJsonWithToken($secondToken, '/api/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_request_list_is_scoped_by_role_and_returns_filter_pagination_meta(): void
    {
        [$unitA, $unitB, $operatorA, $operatorPeer, $operatorB, $developerA, $developerB, $admin] = $this->createActors();
        $own = $this->createRequest($operatorA, $unitA, StatusPermintaan::Selesai, $developerA);
        $sameUnitPeer = $this->createRequest($operatorPeer, $unitA, StatusPermintaan::Diajukan, $developerA);
        $otherUnit = $this->createRequest($operatorB, $unitB, StatusPermintaan::Selesai, $developerB);

        $this->getJsonWithToken($this->tokenFor($operatorA), '/api/permintaan')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id)
            ->assertJsonPath('meta.page', 1)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 1);

        $this->getJsonWithToken($this->tokenFor($developerA), '/api/permintaan')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        $this->getJsonWithToken($this->tokenFor($admin), '/api/permintaan?status=selesai&page=1&per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'selesai')
            ->assertJsonPath('meta.page', 1)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 2);

        $this->getJsonWithToken($this->tokenFor($admin), '/api/permintaan?per_page=100')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 50)
            ->assertJsonPath('meta.total', 3);

        $this->assertNotSame($sameUnitPeer->id, $own->id);
        $this->assertNotSame($otherUnit->id, $own->id);
    }

    public function test_list_validation_and_unauthenticated_requests_use_json_envelopes(): void
    {
        $this->get('/api/me')
            ->assertUnauthorized()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'data', 'meta']);

        $this->getJsonWithToken('invalid-token', '/api/me')
            ->assertUnauthorized()
            ->assertJsonPath('success', false);

        $admin = $this->createUser('admin', Peran::Admin, $this->createUnit('Dinas A', 'DA-001'));
        $token = $this->tokenFor($admin);

        $this->getJsonWithToken($token, '/api/permintaan?status=not-a-status')
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['status']]);

        $this->getJsonWithToken($token, '/api/permintaan?page=0')
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['page']]);
    }

    public function test_detail_includes_history_and_attachments_and_uses_the_web_policy(): void
    {
        [$unitA, $unitB, $operatorA, $operatorPeer, $operatorB, $developerA, $developerB, $admin] = $this->createActors();
        $own = $this->createRequest($operatorA, $unitA, StatusPermintaan::Diajukan);
        $sameUnitPeer = $this->createRequest($operatorPeer, $unitA, StatusPermintaan::Diajukan);
        $otherUnit = $this->createRequest($operatorB, $unitB, StatusPermintaan::Diajukan);
        $assignedToDeveloper = $this->createRequest($operatorA, $unitA, StatusPermintaan::Dikerjakan, $developerA);
        $assignedToOtherDeveloper = $this->createRequest($operatorA, $unitA, StatusPermintaan::Dikerjakan, $developerB);

        RiwayatStatus::query()->create([
            'permintaan_id' => $own->id,
            'status_dari' => null,
            'status_ke' => StatusPermintaan::Diajukan,
            'user_id' => $operatorA->id,
            'catatan' => 'Permintaan dibuat.',
            'waktu' => now(),
        ]);
        Lampiran::query()->create([
            'permintaan_id' => $own->id,
            'nama_file' => 'spesifikasi.pdf',
            'path' => 'permintaan/acak.pdf',
            'ukuran' => 1024,
            'tipe' => 'application/pdf',
        ]);

        $detailResponse = $this->getJsonWithToken($this->tokenFor($operatorA), "/api/permintaan/{$own->id}");
        $detailResponse
            ->assertOk()
            ->assertJsonPath('data.id', $own->id)
            ->assertJsonPath('data.riwayat_status.0.status_ke', 'diajukan')
            ->assertJsonPath('data.riwayat_status.0.user.nama', 'operator-a')
            ->assertJsonPath('data.lampiran.0.nama_file', 'spesifikasi.pdf');
        $this->assertStringEndsWith('+07:00', $detailResponse->json('data.updated_at'));

        $this->getJsonWithToken($this->tokenFor($operatorA), "/api/permintaan/{$sameUnitPeer->id}")
            ->assertForbidden()
            ->assertJsonPath('success', false);
        $this->getJsonWithToken($this->tokenFor($operatorA), "/api/permintaan/{$otherUnit->id}")
            ->assertForbidden();

        $this->getJsonWithToken($this->tokenFor($developerA), "/api/permintaan/{$assignedToDeveloper->id}")
            ->assertOk();
        $this->getJsonWithToken($this->tokenFor($developerA), "/api/permintaan/{$assignedToOtherDeveloper->id}")
            ->assertForbidden();
        $this->getJsonWithToken($this->tokenFor($admin), "/api/permintaan/{$otherUnit->id}")
            ->assertOk();

        $this->getJsonWithToken($this->tokenFor($admin), '/api/permintaan/999999')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_attachment_download_uses_api_policy_and_private_disk(): void
    {
        Storage::fake('private');

        [$unitA, $unitB, $operatorA, $operatorPeer, $operatorB, $developerA, $developerB, $admin] = $this->createActors();
        $own = $this->createRequest($operatorA, $unitA, StatusPermintaan::Diajukan);
        $lampiran = Lampiran::query()->create([
            'permintaan_id' => $own->id,
            'nama_file' => 'spesifikasi.pdf',
            'path' => 'permintaan/spesifikasi.pdf',
            'ukuran' => 14,
            'tipe' => 'application/pdf',
        ]);
        Storage::disk('private')->put($lampiran->path, 'isi-pdf-uji');

        $url = "/api/lampiran/{$lampiran->id}/download";
        $response = $this->getJsonWithToken($this->tokenFor($operatorA), $url);
        $response
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=spesifikasi.pdf');
        $this->assertSame('isi-pdf-uji', $response->streamedContent());

        $this->getJsonWithToken($this->tokenFor($operatorPeer), $url)->assertForbidden();
        $this->getJsonWithToken($this->tokenFor($developerA), $url)->assertForbidden();
        $this->getJsonWithToken($this->tokenFor($admin), $url)->assertOk();
    }

    public function test_api_errors_never_expose_debug_details_and_login_is_throttled(): void
    {
        config(['app.debug' => true]);
        Route::get('/api/test-internal-error', fn () => throw new \RuntimeException('private internal detail'));

        $response = $this->getJson('/api/test-internal-error');
        $response
            ->assertInternalServerError()
            ->assertJsonPath('message', 'Terjadi kesalahan internal. Silakan coba kembali.')
            ->assertDontSee('private internal detail')
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('trace');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/login', [
                'username' => 'unknown-user',
                'password' => 'not-the-password',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/login', [
            'username' => 'unknown-user',
            'password' => 'not-the-password',
        ])->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Terlalu banyak percobaan. Silakan coba kembali nanti.');
    }

    private function createActors(): array
    {
        $unitA = $this->createUnit('Dinas A', 'DA-001');
        $unitB = $this->createUnit('Dinas B', 'DB-002');

        return [
            $unitA,
            $unitB,
            $this->createUser('operator-a', Peran::Operator, $unitA),
            $this->createUser('operator-peer', Peran::Operator, $unitA),
            $this->createUser('operator-b', Peran::Operator, $unitB),
            $this->createUser('developer-a', Peran::Developer, $unitA),
            $this->createUser('developer-b', Peran::Developer, $unitB),
            $this->createUser('admin', Peran::Admin, $unitA),
        ];
    }

    private function createUnit(string $name, string $code): PerangkatDaerah
    {
        return PerangkatDaerah::query()->create([
            'nama' => $name,
            'kode' => $code,
            'jenis' => 'dinas',
        ]);
    }

    private function createUser(string $username, Peran $role, PerangkatDaerah $unit): User
    {
        return User::query()->create([
            'nama' => $username,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => Hash::make('Password#2026'),
            'peran' => $role,
            'perangkat_daerah_id' => $unit->id,
        ]);
    }

    private function createRequest(
        User $operator,
        PerangkatDaerah $unit,
        StatusPermintaan $status,
        ?User $developer = null,
    ): Permintaan {
        return Permintaan::query()->create([
            'nomor' => 'REQ-'.now()->year.'-'.str_pad((string) $this->requestIndex++, 4, '0', STR_PAD_LEFT),
            'judul' => 'Permintaan API '.$this->requestIndex,
            'jenis' => JenisPermintaan::AplikasiBaru,
            'deskripsi' => 'Permintaan untuk pengujian REST API.',
            'status' => $status,
            'perangkat_daerah_id' => $unit->id,
            'pemohon_id' => $operator->id,
            'developer_id' => $developer?->id,
        ]);
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('feature-test')->plainTextToken;
    }

    private function getJsonWithToken(string $token, string $uri): TestResponse
    {
        Auth::forgetGuards();

        return $this->withToken($token)->getJson($uri);
    }

    private function postJsonWithToken(string $token, string $uri): TestResponse
    {
        Auth::forgetGuards();

        return $this->withToken($token)->postJson($uri);
    }
}
