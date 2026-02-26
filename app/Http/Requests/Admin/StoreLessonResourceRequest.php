<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLessonResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:191'],
            'resource_type' => ['required', 'string', Rule::in(['pdf', 'video', 'audio', 'link', 'document', 'other'])],
            'url' => ['nullable', 'url', 'max:2048'],
            'storage_path' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
            'order_index' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if (! $this->filled('url') && ! $this->filled('storage_path')) {
                $validator->errors()->add('url', 'Either url or storage_path must be provided.');
            }
        });
    }
}
