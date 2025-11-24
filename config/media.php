<?php

return [
    'lesson_master_key'        => env('LESSON_MASTER_KEY'),
    'license_jwt_secret'       => env('LICENSE_JWT_SECRET'),
    'default_license_ttl_days' => (int) env('LESSON_LICENSE_TTL_DAYS', 7),
    'offline_grace_days'       => (int) env('LESSON_OFFLINE_GRACE_DAYS', 7),
    'asset_disk'               => env('LESSON_ASSET_DISK', 'lesson_assets'),
    'manifest_url_ttl_minutes' => (int) env('LESSON_MANIFEST_URL_TTL', 5),
    'ffmpeg_binary'            => env('FFMPEG_BINARY', '/usr/bin/ffmpeg'),
    'ffprobe_binary'           => env('FFPROBE_BINARY', '/usr/bin/ffprobe'),
];
