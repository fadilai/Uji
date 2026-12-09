<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RiwayatStatusResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status_dari' => $this->status_dari?->value,
            'status_ke' => $this->status_ke->value,
            'catatan' => $this->catatan,
            'waktu' => $this->waktu?->toIso8601String(),
            'user' => [
                'id' => $this->user->id,
                'nama' => $this->user->nama,
            ],
        ];
    }
}
