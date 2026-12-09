<?php

namespace App\Http\Requests;

use App\Enums\JenisPermintaan;
use App\Models\Permintaan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePermintaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Permintaan::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'jenis' => ['required', Rule::enum(JenisPermintaan::class)],
            'deskripsi' => ['required', 'string'],
            'target_tanggal' => ['nullable', 'date', 'after_or_equal:today'],
            'lampiran' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'extensions:pdf,jpg,jpeg,png',
                'max:2048',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Judul permintaan wajib diisi.',
            'judul.max' => 'Judul permintaan maksimal 255 karakter.',
            'jenis.required' => 'Jenis permintaan wajib dipilih.',
            'jenis.enum' => 'Jenis permintaan tidak valid.',
            'deskripsi.required' => 'Deskripsi permintaan wajib diisi.',
            'target_tanggal.date' => 'Target tanggal harus berupa tanggal yang valid.',
            'target_tanggal.after_or_equal' => 'Target tanggal tidak boleh di masa lalu.',
            'lampiran.mimes' => 'Lampiran harus berupa PDF, JPG, atau PNG.',
            'lampiran.extensions' => 'Ekstensi lampiran harus PDF, JPG, JPEG, atau PNG.',
            'lampiran.max' => 'Ukuran lampiran maksimal 2 MB.',
        ];
    }
}
