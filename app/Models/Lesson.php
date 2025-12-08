<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lesson extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const CONTENT_TYPE_TEXT     = 'text';
    public const CONTENT_TYPE_VIDEO    = 'video';
    public const CONTENT_TYPE_AUDIO    = 'audio';
    public const CONTENT_TYPE_DOWNLOAD = 'download';

    protected $fillable = [
        'module_id',
        'title',
        'slug',
        'content_type',
        'summary',
        'body',
        'video_url',
        'metadata',
        'duration_minutes',
        'order_index',
        'is_published',
        'published_at',
    ];

    protected $casts = [
        'metadata'         => 'array',
        'duration_minutes' => 'integer',
        'order_index'      => 'integer',
        'is_published'     => 'boolean',
        'published_at'     => 'datetime',
        'video_url'        => 'string',
    ];

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function resources()
    {
        return $this->hasMany(LessonResource::class);
    }

    public function asset()
    {
        return $this->hasOne(LessonAsset::class);
    }

    public function studentDownloads()
    {
        return $this->hasMany(StudentDownload::class);
    }

    public function progressRecords()
    {
        return $this->hasMany(StudentProgress::class);
    }

    public function quiz()
    {
        return $this->hasOne(Quiz::class);
    }
}
