<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class QuizAttempt extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_SUBMITTED   = 'submitted';
    public const STATUS_GRADED      = 'graded';

    protected $fillable = [
        'quiz_id',
        'student_id',
        'status',
        'score',
        'started_at',
        'submitted_at',
    ];

    protected $casts = [
        'score'        => 'float',
        'started_at'   => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function answers()
    {
        return $this->hasMany(QuizAnswer::class, 'attempt_id');
    }

    public function scopeActiveForStudent($query, int $studentId)
    {
        return $query->where('student_id', $studentId)
            ->where('status', self::STATUS_IN_PROGRESS);
    }
}
