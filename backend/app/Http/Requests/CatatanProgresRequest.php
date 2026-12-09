<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CatatanProgresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('addProgress', $this->route('permintaan')) ?? false;
    }

    public function rules(): array
    {
        return [
            'catatan' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan.required' => 'Catatan progres wajib diisi.',
        ];
    }
}
