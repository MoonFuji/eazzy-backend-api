<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class LessonAsset extends Model
{
    use HasFactory;

    public const TRANSCODE_STATUS_MISSING_SOURCE = 'missing_source';
    public const TRANSCODE_STATUS_PENDING        = 'pending';
    public const TRANSCODE_STATUS_PROCESSING     = 'processing';
    public const TRANSCODE_STATUS_READY          = 'ready';
    public const TRANSCODE_STATUS_FAILED         = 'failed';

    protected $fillable = [
        'lesson_id',
        'manifest_path',
        'segment_prefix',
        'encrypted_key',
        'key_nonce',
        'iv',
        'duration_seconds',
        'file_size_mb',
        'checksum',
        'transcode_status',
        'source_path',
        'thumbnail_path',
        'segment_count',
        'transcode_log',
    ];

    protected $casts = [
        'duration_seconds' => 'integer',
        'file_size_mb'     => 'integer',
        'segment_count'    => 'integer',
    ];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function scopeReady($query)
    {
        return $query->where('transcode_status', 'ready');
    }

    public function setPlainKey(string $plainKey): void
    {
        if (function_exists('sodium_crypto_secretbox')) {
            $masterKey   = $this->getMasterKey();
            $nonceLength = defined('SODIUM_CRYPTO_SECRETBOX_NONCEBYTES')
                ? SODIUM_CRYPTO_SECRETBOX_NONCEBYTES
                : 24;
            $nonce  = random_bytes($nonceLength);
            $cipher = sodium_crypto_secretbox($plainKey, $nonce, $masterKey);

            $this->attributes['encrypted_key'] = base64_encode($cipher);
            $this->attributes['key_nonce']     = base64_encode($nonce);
        } else {
            Log::warning('Sodium not available, falling back to Crypt for lesson key storage.');
            $this->attributes['encrypted_key'] = Crypt::encryptString($plainKey);
            $this->attributes['key_nonce']     = null;
        }
    }

    public function getPlainKey(): string
    {
        if (function_exists('sodium_crypto_secretbox_open') && $this->key_nonce) {
            $masterKey = $this->getMasterKey();
            $nonce     = base64_decode($this->key_nonce, true);
            $cipher    = base64_decode($this->encrypted_key, true);

            if ($nonce === false || $cipher === false) {
                throw new RuntimeException('Invalid encoded key or nonce for lesson asset.');
            }

            $plaintext = sodium_crypto_secretbox_open($cipher, $nonce, $masterKey);

            if ($plaintext === false) {
                throw new RuntimeException('Unable to decrypt lesson key.');
            }

            return $plaintext;
        }

        return Crypt::decryptString($this->encrypted_key);
    }

    private function getMasterKey(): string
    {
        $key = Config::get('media.lesson_master_key');

        if (! $key) {
            throw new RuntimeException('LESSON_MASTER_KEY is not configured.');
        }

        if (is_string($key) && str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);

            if ($decoded === false) {
                throw new RuntimeException('Invalid base64 encoding for LESSON_MASTER_KEY.');
            }

            $key = $decoded;
        }

        $requiredLength = defined('SODIUM_CRYPTO_SECRETBOX_KEYBYTES')
            ? SODIUM_CRYPTO_SECRETBOX_KEYBYTES
            : 32;

        if (strlen($key) !== $requiredLength) {
            throw new RuntimeException('LESSON_MASTER_KEY must be exactly ' . $requiredLength . ' bytes.');
        }

        return $key;
    }
}
