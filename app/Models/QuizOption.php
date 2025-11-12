<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class QuizOption extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'quiz_question_id',
        'text',
        'is_correct',
        'order_index',
    ];

    protected $casts = [
        'quiz_question_id' => 'integer',
        'is_correct'       => 'boolean',
        'order_index'      => 'integer',
    ];

    public function question()
    {
        return $this->belongsTo(QuizQuestion::class, 'quiz_question_id');
    }
}
