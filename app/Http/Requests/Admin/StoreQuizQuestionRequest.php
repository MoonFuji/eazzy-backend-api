<?php
namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuizQuestionRequest extends FormRequest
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
            'quiz_id'     => 'required|integer|exists:quizzes,id',
            'prompt'      => 'required|string',
            'type'        => 'required|in:single_choice,multi_choice',
            'order_index' => 'integer|min:0',
            'options'     => 'required|array|min:1',
            'options.*.text' => 'required|string',
            'options.*.is_correct' => 'required|boolean',
            'options.*.order_index' => 'integer|min:0',
        ];
    }
}
