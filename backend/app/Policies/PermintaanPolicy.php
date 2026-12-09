<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Enums\StatusPermintaan;
use App\Models\PerangkatDaerah;
use App\Models\Permintaan;
use App\Models\User;

class PermintaanPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Permintaan $permintaan): bool
    {
        return match ($user->peran) {
            Peran::Admin => true,
            Peran::Developer => $permintaan->developer_id === $user->id,
            Peran::Operator => $permintaan->pemohon_id === $user->id
                && $permintaan->perangkat_daerah_id === $user->perangkat_daerah_id,
        };
    }

    public function create(User $user): bool
    {
        return $user->peran === Peran::Operator
            && $user->perangkat_daerah_id !== null
            && PerangkatDaerah::query()->whereKey($user->perangkat_daerah_id)->exists();
    }

    public function update(User $user, Permintaan $permintaan): bool
    {
        return $user->peran === Peran::Operator
            && $permintaan->pemohon_id === $user->id
            && $permintaan->perangkat_daerah_id === $user->perangkat_daerah_id
            && $permintaan->status === StatusPermintaan::Diajukan;
    }

    public function delete(User $user, Permintaan $permintaan): bool
    {
        return $this->update($user, $permintaan);
    }

    public function changeStatus(User $user, Permintaan $permintaan): bool
    {
        return $user->peran === Peran::Developer
            && $permintaan->developer_id === $user->id;
    }

    public function verify(User $user, Permintaan $permintaan): bool
    {
        return $user->peran === Peran::Admin;
    }

    public function reject(User $user, Permintaan $permintaan): bool
    {
        return $user->peran === Peran::Admin;
    }

    public function approve(User $user, Permintaan $permintaan): bool
    {
        return $user->peran === Peran::Admin;
    }

    public function startWork(User $user, Permintaan $permintaan): bool
    {
        return $this->changeStatus($user, $permintaan);
    }

    public function addProgress(User $user, Permintaan $permintaan): bool
    {
        return $this->changeStatus($user, $permintaan);
    }

    public function complete(User $user, Permintaan $permintaan): bool
    {
        return $this->changeStatus($user, $permintaan);
    }

    public function downloadAttachment(User $user, Permintaan $permintaan): bool
    {
        return $this->view($user, $permintaan);
    }
}
