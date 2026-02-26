<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Module extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'professor_id',
        'title',
        'slug',
        'subtitle',
        'description',
        'level',
        'tags',
        'estimated_duration_minutes',
        'thumbnail_url',
        'order_index',
        'is_published',
        'published_at',
        'semester',
    ];

    protected $casts = [
        'tags'                       => 'array',
        'estimated_duration_minutes' => 'integer',
        'order_index'                => 'integer',
        'is_published'               => 'boolean',
        'published_at'               => 'datetime',
    ];

    public function lessons()
    {
        return $this->hasMany(Lesson::class)->orderBy('order_index');
    }

    public function professor()
    {
        return $this->belongsTo(User::class, 'professor_id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function students()
    {
        return $this->belongsToMany(User::class, 'enrollments')->withTimestamps();
    }

    public function offers()
    {
        return $this->belongsToMany(Offer::class, 'offer_module')->withTimestamps();
    }
}
