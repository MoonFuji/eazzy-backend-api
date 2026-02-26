<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class StudentDownload extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'lesson_id',
        'device_id',
        'license_token_hash',
        'license_jti',
        'license_key_hash',
        'license_expires_at',
        'last_seen_at',
        'downloaded_at',
        'checksum_verified_at',
        'bytes_downloaded',
        'bytes_total',
        'revoked_at',
        'revocation_reason',
        'checksum',
        'notes',
        'network_state',
    ];

    protected $casts = [
        'license_expires_at'   => 'datetime',
        'last_seen_at'         => 'datetime',
        'downloaded_at'        => 'datetime',
        'checksum_verified_at' => 'datetime',
        'revoked_at'           => 'datetime',
        'bytes_downloaded'     => 'integer',
        'bytes_total'          => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function isRevoked(): bool
    {
        return (bool) $this->revoked_at;
    }

    public function markHeartbeat(Carbon $timestamp): void
    {
        $this->forceFill(['last_seen_at' => $timestamp])->save();
    }
}
