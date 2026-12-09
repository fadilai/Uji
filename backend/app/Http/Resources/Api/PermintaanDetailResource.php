<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;

class PermintaanDetailResource extends PermintaanResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'deskripsi' => $this->deskripsi,
            'alasan_penolakan' => $this->alasan_penolakan,
            'pemohon' => UserResource::make($this->whenLoaded('pemohon')),
            'developer' => UserResource::make($this->whenLoaded('developer')),
            'riwayat_status' => RiwayatStatusResource::collection($this->whenLoaded('riwayatStatus')),
            'lampiran' => LampiranResource::collection($this->whenLoaded('lampiran')),
        ]);
    }
}
