<?php

namespace Tests\Feature;

use App\Enums\JenisPermintaan;
use App\Enums\Peran;
use App\Enums\StatusPermintaan;
use App\Models\PerangkatDaerah;
use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FrontendDashboardAndMasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_json_table_data_are_scoped_by_role(): void
    {
        $unitA = $this->createUnit('Dinas A', 'DA-001');
        $unitB = $this->createUnit('Dinas B', 'DB-002');
        $operatorA = $this->createUser('operator-a', Peran::Operator, $unitA);
        $operatorB = $this->createUser('operator-b', Peran::Operator, $unitB);
        $admin = $this->createUser('admin', Peran::Admin, $unitA);
        $this->createRequest($operatorA, $unitA, 'Permintaan A');
        $this->createRequest($operatorB, $unitB, 'Permintaan B');

        $this->actingAs($operatorA)
            ->get(route('dashboard.operator'))
            ->assertOk()
            ->assertSeeText('Ringkasan 1 permintaan')
            ->assertDontSeeText('Ringkasan per perangkat daerah');

        $this->actingAs($operatorA)
            ->getJson(route('permintaan.data'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'Permintaan A');

        $this->actingAs($admin)
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertSeeText('Ringkasan 2 permintaan')
            ->assertSeeText('Dinas A')
            ->assertSeeText('Dinas B')
            ->assertSeeText('Ringkasan per prioritas');

        $this->actingAs($admin)
            ->getJson(route('permintaan.data', ['status' => 'diajukan']))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_admin_can_create_update_and_deactivate_users_with_hashed_passwords(): void
    {
        $unit = $this->createUnit('Dinas A', 'DA-001');
        $admin = $this->createUser('admin', Peran::Admin, $unit);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'nama' => 'Operator Baru',
                'username' => 'operator-baru',
                'email' => 'operator-baru@example.test',
                'peran' => Peran::Operator->value,
                'password' => 'Password#2026',
                'perangkat_daerah_id' => $unit->id,
            ])
            ->assertRedirect(route('admin.users.index'));

        $user = User::query()->where('username', 'operator-baru')->firstOrFail();
        $oldHash = $user->password;
        $this->assertTrue(Hash::check('Password#2026', $oldHash));

        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), [
                'nama' => 'Operator Diperbarui',
                'username' => 'operator-baru',
                'email' => 'operator-baru@example.test',
                'peran' => Peran::Operator->value,
                'password' => '',
                'perangkat_daerah_id' => $unit->id,
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame($oldHash, $user->fresh()->password);
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('admin.users.index'));
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_admin_can_manage_devices_and_only_admin_can_open_master_pages(): void
    {
        $unit = $this->createUnit('Dinas A', 'DA-001');
        $anotherUnit = $this->createUnit('Badan B', 'BB-002', 'badan');
        $admin = $this->createUser('admin', Peran::Admin, $unit);
        $operator = $this->createUser('operator', Peran::Operator, $unit);

        $this->actingAs($admin)
            ->post(route('admin.perangkat-daerah.store'), [
                'nama' => 'Kecamatan C',
                'kode' => 'KC-003',
                'jenis' => 'kecamatan',
            ])
            ->assertRedirect(route('admin.perangkat-daerah.index'));

        $newUnit = PerangkatDaerah::query()->where('kode', 'KC-003')->firstOrFail();
        $this->actingAs($admin)
            ->put(route('admin.perangkat-daerah.update', $newUnit), [
                'nama' => 'Kecamatan C Diperbarui',
                'kode' => 'KC-004',
                'jenis' => 'kecamatan',
            ])
            ->assertRedirect(route('admin.perangkat-daerah.index'));

        $this->actingAs($admin)
            ->delete(route('admin.perangkat-daerah.destroy', $newUnit))
            ->assertRedirect(route('admin.perangkat-daerah.index'));
        $this->assertSoftDeleted('perangkat_daerah', ['id' => $newUnit->id]);

        $this->actingAs($operator)
            ->get(route('admin.users.index'))
            ->assertForbidden();
        $this->actingAs($operator)
            ->get(route('admin.perangkat-daerah.index'))
            ->assertForbidden();

        $this->assertNotNull($anotherUnit->fresh());
    }

    public function test_duplicate_usernames_and_inactive_units_are_rejected(): void
    {
        $unit = $this->createUnit('Dinas A', 'DA-001');
        $admin = $this->createUser('admin', Peran::Admin, $unit);
        $this->createUser('already-used', Peran::Developer, $unit);
        $inactiveUnit = $this->createUnit('Dinas Lama', 'DL-002');
        $inactiveUnit->delete();

        $this->actingAs($admin)
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), [
                'nama' => 'Operator Baru',
                'username' => 'already-used',
                'email' => 'new-user@example.test',
                'peran' => Peran::Operator->value,
                'password' => 'Password#2026',
                'perangkat_daerah_id' => $inactiveUnit->id,
            ])
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors(['username', 'perangkat_daerah_id']);
    }

    private function createUnit(string $name, string $code, string $type = 'dinas'): PerangkatDaerah
    {
        return PerangkatDaerah::query()->create([
            'nama' => $name,
            'kode' => $code,
            'jenis' => $type,
        ]);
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

    private function createRequest(User $operator, PerangkatDaerah $unit, string $title): Permintaan
    {
        return Permintaan::query()->create([
            'nomor' => 'REQ-'.now()->year.'-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT),
            'judul' => $title,
            'jenis' => JenisPermintaan::AplikasiBaru,
            'deskripsi' => 'Permintaan uji dashboard.',
            'status' => StatusPermintaan::Diajukan,
            'perangkat_daerah_id' => $unit->id,
            'pemohon_id' => $operator->id,
        ]);
    }
}
