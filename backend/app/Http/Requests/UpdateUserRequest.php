<?php

namespace App\Http\Requests;

use App\Enums\Peran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === Peran::Admin;
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'nama' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($user),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'peran' => ['required', Rule::enum(Peran::class)],
            'password' => ['nullable', 'string', 'min:8'],
            'perangkat_daerah_id' => [
                'required_if:peran,operator',
                'nullable',
                'integer',
                Rule::exists('perangkat_daerah', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama wajib diisi.',
            'nama.string' => 'Nama harus berupa teks.',
            'nama.max' => 'Nama maksimal 255 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.string' => 'Username harus berupa teks.',
            'username.max' => 'Username maksimal 255 karakter.',
            'username.unique' => 'Username sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email sudah digunakan.',
            'peran.required' => 'Peran wajib dipilih.',
            'peran.enum' => 'Peran tidak valid.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.string' => 'Password tidak valid.',
            'perangkat_daerah_id.required_if' => 'Operator wajib memiliki perangkat daerah.',
            'perangkat_daerah_id.integer' => 'Perangkat daerah yang dipilih tidak valid.',
            'perangkat_daerah_id.exists' => 'Perangkat daerah tidak valid atau sudah dinonaktifkan.',
        ];
    }
}
