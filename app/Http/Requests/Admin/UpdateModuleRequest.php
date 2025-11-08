<?php
namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $module   = $this->route('module');
        $moduleId = is_object($module) ? $module->id : $module;

        return [
            'title'                      => ['sometimes', 'string', 'max:191'],
            'slug'                       => [
                'sometimes',
                'string',
                'max:191',
                Rule::unique('modules', 'slug')->ignore($moduleId),
            ],
            'subtitle'                   => ['nullable', 'string'],
            'description'                => ['nullable', 'string'],
            'level'                      => ['nullable', 'string', 'max:50'],
            'semester'                   => ['nullable', 'string', Rule::in([
                'first',
                'second',
            ])],
            'tags'                       => ['nullable', 'array'],
            'tags.*'                     => ['string', 'max:50'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:0'],
            'thumbnail_url'              => ['nullable', 'url'],
            'order_index'                => ['nullable', 'integer', 'min:0'],
            'is_published'               => ['nullable', 'boolean'],
            'published_at'               => ['nullable', 'date'],
            'offer_ids'                  => ['nullable', 'array'],
            'offer_ids.*'                => ['integer', Rule::exists('offers', 'id')],
        ];
    }
}
