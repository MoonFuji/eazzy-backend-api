<?php

namespace App\Http\Requests\Admin;

use App\Models\Lesson;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $module = $this->route('module');
        $moduleId = is_object($module) ? $module->id : $module;

        return [
            'title' => ['required', 'string', 'max:191'],
            'slug' => [
                'nullable',
                'string',
                'max:191',
                Rule::unique('lessons', 'slug')->where(fn ($query) => $query->where('module_id', $moduleId)),
            ],
            'content_type' => [
                'required',
                'string',
                Rule::in([
                    Lesson::CONTENT_TYPE_TEXT,
                    Lesson::CONTENT_TYPE_VIDEO,
                    Lesson::CONTENT_TYPE_AUDIO,
                    Lesson::CONTENT_TYPE_DOWNLOAD,
                ]),
            ],
            'summary' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'video_url' => ['nullable', 'url'],
            'metadata' => ['nullable', 'array'],
            'duration_minutes' => ['nullable', 'integer', 'min:0'],
            'order_index' => ['nullable', 'integer', 'min:0'],
            'is_published' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ];
    }
}
