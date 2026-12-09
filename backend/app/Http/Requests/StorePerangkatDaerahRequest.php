<?php

namespace App\Http\Requests;

use App\Enums\Peran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePerangkatDaerahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === Peran::Admin;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255', Rule::unique('perangkat_daerah', 'nama')],
            'kode' => ['required', 'string', 'max:30', Rule::unique('perangkat_daerah', 'kode')],
            'jenis' => ['required', Rule::in(['dinas', 'badan', 'kecamatan'])],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama perangkat daerah wajib diisi.',
            'nama.string' => 'Nama perangkat daerah harus berupa teks.',
            'nama.max' => 'Nama perangkat daerah maksimal 255 karakter.',
            'nama.unique' => 'Nama perangkat daerah sudah digunakan.',
            'kode.required' => 'Kode wajib diisi.',
            'kode.string' => 'Kode harus berupa teks.',
            'kode.max' => 'Kode maksimal 30 karakter.',
            'kode.unique' => 'Kode sudah digunakan.',
            'jenis.required' => 'Jenis perangkat daerah wajib dipilih.',
            'jenis.in' => 'Jenis perangkat daerah tidak valid.',
        ];
    }
}
