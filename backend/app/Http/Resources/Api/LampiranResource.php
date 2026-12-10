<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LampiranResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_file' => $this->nama_file,
            'ukuran' => $this->ukuran,
            'tipe' => $this->tipe,
            'url' => route('api.lampiran.download', $this->id),
        ];
    }
}
