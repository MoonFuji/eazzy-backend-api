<?php
namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'                      => ['required', 'string', 'max:191'],
            'slug'                       => ['nullable', 'string', 'max:191', 'unique:modules,slug'],
            'subtitle'                   => ['nullable', 'string'],
            'description'                => ['nullable', 'string'],
            'level'                      => ['required', 'string', 'max:50'],
            'semester'                   => ['required', 'string', Rule::in([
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
