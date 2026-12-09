<?php

namespace Tests\Feature;

use App\Enums\JenisPermintaan;
use App\Enums\Peran;
use App\Enums\StatusPermintaan;
use App\Models\PerangkatDaerah;
use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_log_in_with_username_and_password(): void
    {
        $unit = $this->createUnit('Diskominfo');
        $user = $this->createUser('operator', Peran::Operator, $unit);

        $response = $this->post('/login', [
            'username' => $user->username,
            'password' => 'password-test',
        ]);

        $response->assertRedirect(route('dashboard.operator'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_login_shows_a_clear_error(): void
    {
        $response = $this->from('/login')->post('/login', [
            'username' => 'tidak-ada',
            'password' => 'salah',
        ]);

        $response->assertRedirect('/login')
            ->assertSessionHasErrors([
                'username' => 'Username atau password tidak sesuai.',
            ]);
        $this->assertGuest();
    }

    public function test_user_can_log_out_and_session_is_invalidated(): void
    {
        $unit = $this->createUnit('Diskominfo');
        $user = $this->createUser('operator', Peran::Operator, $unit);

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Anda berhasil keluar.');

        $this->assertGuest();
    }

    public function test_operator_cannot_view_a_request_from_another_agency(): void
    {
        $unitA = $this->createUnit('Dinas A');
        $unitB = $this->createUnit('Dinas B');
        $operator = $this->createUser('operator-a', Peran::Operator, $unitA);
        $pemohonLain = $this->createUser('operator-b', Peran::Operator, $unitB);
        $permintaan = $this->createRequest($pemohonLain, $unitB);

        $this->actingAs($operator)
            ->get(route('permintaan.show', $permintaan))
            ->assertForbidden();
    }

    public function test_operator_cannot_view_another_users_request_in_their_agency(): void
    {
        $unit = $this->createUnit('Dinas A');
        $operator = $this->createUser('operator-a', Peran::Operator, $unit);
        $pemohonLain = $this->createUser('operator-lain', Peran::Operator, $unit);
        $permintaan = $this->createRequest($pemohonLain, $unit);

        $this->actingAs($operator)
            ->get(route('permintaan.show', $permintaan))
            ->assertForbidden();
    }

    public function test_developer_cannot_view_a_request_not_assigned_to_them(): void
    {
        $unit = $this->createUnit('Diskominfo');
        $operator = $this->createUser('operator', Peran::Operator, $unit);
        $developer = $this->createUser('dev-1', Peran::Developer, $unit);
        $permintaan = $this->createRequest($operator, $unit, developer: null);

        $this->actingAs($developer)
            ->get(route('permintaan.show', $permintaan))
            ->assertForbidden();
    }

    public function test_role_middleware_blocks_other_role_dashboards(): void
    {
        $unit = $this->createUnit('Dinas A');
        $operator = $this->createUser('operator', Peran::Operator, $unit);

        $this->actingAs($operator)
            ->get(route('dashboard.admin'))
            ->assertForbidden();
    }

    public function test_request_lists_are_scoped_to_each_users_access(): void
    {
        $unit = $this->createUnit('Dinas A');
        $admin = $this->createUser('admin', Peran::Admin, $unit);
        $operator = $this->createUser('operator', Peran::Operator, $unit);
        $otherOperator = $this->createUser('operator-lain', Peran::Operator, $unit);
        $developer = $this->createUser('dev-1', Peran::Developer, $unit);

        $this->createRequest($operator, $unit, title: 'Permintaan milik operator');
        $this->createRequest($otherOperator, $unit, title: 'Permintaan operator lain');
        $this->createRequest(
            $otherOperator,
            $unit,
            developer: $developer,
            title: 'Tugas developer',
        );
        $this->createRequest($otherOperator, $unit, title: 'Permintaan tanpa tugas');

        $this->actingAs($admin)
            ->get(route('permintaan.index'))
            ->assertOk()
            ->assertSeeText([
                'Permintaan milik operator',
                'Permintaan operator lain',
                'Tugas developer',
                'Permintaan tanpa tugas',
            ]);

        $this->actingAs($operator)
            ->get(route('permintaan.index'))
            ->assertOk()
            ->assertSeeText('Permintaan milik operator')
            ->assertDontSeeText('Permintaan operator lain')
            ->assertDontSeeText('Tugas developer')
            ->assertDontSeeText('Permintaan tanpa tugas');

        $this->actingAs($developer)
            ->get(route('permintaan.index'))
            ->assertOk()
            ->assertSeeText('Tugas developer')
            ->assertDontSeeText('Permintaan milik operator')
            ->assertDontSeeText('Permintaan operator lain')
            ->assertDontSeeText('Permintaan tanpa tugas');
    }

    private function createUnit(string $name): PerangkatDaerah
    {
        static $code = 0;

        return PerangkatDaerah::query()->create([
            'nama' => $name,
            'kode' => 'TEST-'.(++$code),
            'jenis' => 'dinas',
        ]);
    }

    private function createUser(
        string $username,
        Peran $role,
        PerangkatDaerah $unit,
    ): User {
        return User::query()->create([
            'nama' => $username,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => 'password-test',
            'peran' => $role,
            'perangkat_daerah_id' => $unit->id,
        ]);
    }

    private function createRequest(
        User $pemohon,
        PerangkatDaerah $unit,
        ?User $developer = null,
        ?string $title = null,
    ): Permintaan {
        static $requestNumber = 0;

        return Permintaan::query()->create([
            'nomor' => 'REQ-2026-'.str_pad((string) ++$requestNumber, 4, '0', STR_PAD_LEFT),
            'judul' => $title ?? 'Permintaan uji',
            'jenis' => JenisPermintaan::AplikasiBaru,
            'deskripsi' => 'Permintaan fiktif untuk pengujian akses.',
            'status' => StatusPermintaan::Diajukan,
            'perangkat_daerah_id' => $unit->id,
            'pemohon_id' => $pemohon->id,
            'developer_id' => $developer?->id,
        ]);
    }
}
