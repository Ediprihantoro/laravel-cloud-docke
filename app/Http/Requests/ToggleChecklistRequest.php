<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ToggleChecklistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'index' => ['required', 'integer', 'min:0'],
            'checked' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'index.required' => 'Indeks item daftar tugas wajib diisi.',
            'index.integer' => 'Indeks item daftar tugas harus berupa angka.',
            'index.min' => 'Indeks item daftar tugas tidak valid.',
            'checked.boolean' => 'Status centang tidak valid.',
        ];
    }
}
