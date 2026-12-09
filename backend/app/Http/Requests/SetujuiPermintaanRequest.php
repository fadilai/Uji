<?php

namespace App\Http\Requests;

use App\Enums\Peran;
use App\Enums\Prioritas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetujuiPermintaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('approve', $this->route('permintaan')) ?? false;
    }

    public function rules(): array
    {
        return [
            'prioritas' => ['required', Rule::enum(Prioritas::class)],
            'developer_id' => [
                'required',
                Rule::exists('users', 'id')->where('peran', Peran::Developer->value),
            ],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'prioritas.required' => 'Prioritas wajib dipilih.',
            'prioritas.enum' => 'Prioritas tidak valid.',
            'developer_id.required' => 'Developer wajib dipilih.',
            'developer_id.exists' => 'Akun yang dipilih bukan developer yang valid.',
        ];
    }
}
