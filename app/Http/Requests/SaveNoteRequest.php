<?php

namespace App\Http\Requests;

use App\Models\Tag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalizedTags = $this->normalizeTagsInput();

        $merge = [
            'is_pinned' => $this->boolean('is_pinned'),
        ];

        if ($normalizedTags !== null) {
            $merge['tags'] = $normalizedTags;
        }

        $this->merge($merge);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'content' => ['nullable', 'string', 'max:20000'],
            'is_pinned' => ['sometimes', 'boolean'],
            'tags' => ['sometimes', 'array', 'max:'.Tag::MAX_PER_NOTE],
            'tags.*.name' => ['required', 'string', 'max:40'],
            'tags.*.color' => ['nullable', 'string', Rule::in(array_keys(Tag::PALETTE))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute maksimal :max karakter.',
            'boolean' => ':attribute harus berupa nilai benar/salah.',
            'array' => ':attribute tidak valid.',
            'tags.max' => 'Maksimal '.Tag::MAX_PER_NOTE.' tag per catatan.',
            'tags.*.name.required' => 'Nama tag tidak boleh kosong.',
            'tags.*.name.max' => 'Nama tag maksimal :max karakter.',
            'tags.*.color.in' => 'Warna tag tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'Judul',
            'content' => 'Isi catatan',
            'is_pinned' => 'Status sematkan',
            'tags' => 'Tag',
        ];
    }

    /**
     * @return list<array{name: string, color: string|null}>|null
     */
    private function normalizeTagsInput(): ?array
    {
        $raw = $this->input('tags');

        if ($raw === null && $this->filled('tags_text')) {
            $raw = explode(',', (string) $this->input('tags_text'));
        }

        if ($raw === null) {
            return $this->boolean('tags_present') ? [] : null;
        }

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : explode(',', $raw);
        }

        if (! is_array($raw)) {
            return null;
        }

        $result = [];
        $seen = [];

        foreach ($raw as $item) {
            $name = is_array($item) ? ($item['name'] ?? '') : (string) $item;
            $color = is_array($item) ? ($item['color'] ?? null) : null;

            $clean = trim(preg_replace('/\s+/', ' ', (string) $name) ?? '');
            if ($clean === '') {
                continue;
            }

            $key = mb_strtolower($clean);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $result[] = [
                'name' => $clean,
                'color' => is_string($color) && $color !== '' ? $color : null,
            ];
        }

        return $result;
    }
}
