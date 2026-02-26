<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLessonResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:191'],
            'resource_type' => ['sometimes', 'string', Rule::in(['pdf', 'video', 'audio', 'link', 'document', 'other'])],
            'url' => ['nullable', 'url', 'max:2048'],
            'storage_path' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
            'order_index' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $resource = $this->route('lesson_resource');
            $resource = is_object($resource) ? $resource : null;
            $urlProvided = array_key_exists('url', $this->all());
            $storageProvided = array_key_exists('storage_path', $this->all());

            if (! $urlProvided && ! $storageProvided) {
                return;
            }

            $newUrl = $urlProvided ? $this->input('url') : ($resource->url ?? null);
            $newStorage = $storageProvided ? $this->input('storage_path') : ($resource->storage_path ?? null);

            if (empty($newUrl) && empty($newStorage)) {
                $validator->errors()->add('url', 'Either url or storage_path must be provided.');
            }
        });
    }
}
