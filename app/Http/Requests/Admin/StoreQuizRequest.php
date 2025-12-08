<?php
namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuizRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->role === 'admin';
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'lesson_id'    => 'required|integer|exists:lessons,id',
            'title'        => 'required|string|max:180',
            'is_mandatory' => 'boolean',
            'time_limit'   => 'nullable|integer|min:0',
            'passing_score'=> 'required|integer|min:0|max:100',
            'is_published' => 'boolean',
        ];
    }
}
