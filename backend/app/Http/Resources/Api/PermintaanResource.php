<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PermintaanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nomor' => $this->nomor,
            'judul' => $this->judul,
            'jenis' => $this->jenis->value,
            'status' => $this->status->value,
            'prioritas' => $this->prioritas?->value,
            'perangkat_daerah' => $this->perangkatDaerah?->nama,
            'target_tanggal' => $this->target_tanggal?->toDateString(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
