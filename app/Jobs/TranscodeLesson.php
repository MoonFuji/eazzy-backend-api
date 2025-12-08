<?php
namespace App\Jobs;

use App\Models\Lesson;
use App\Services\LoggingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class TranscodeLesson implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1800;

    public function __construct(public int $lessonId)
    {
        $this->onQueue('media');
    }

    public function handle(): void
    {
        $lesson = Lesson::with('asset')->findOrFail($this->lessonId);
        $asset  = $lesson->asset;

        if (! $asset || ! $asset->source_path) {
            throw new \RuntimeException('Source video not uploaded for lesson ' . $lesson->id);
        }

        $disk    = Config::get('media.asset_disk');
        $storage = Storage::disk($disk);

        $tmpDir = storage_path('app/transcode-' . $lesson->id . '-' . Str::uuid());
        if (! mkdir($concurrentDirectory = $tmpDir, 0755, true) && ! is_dir($concurrentDirectory)) {
            throw new \RuntimeException(sprintf('Directory "%s" was not created', $concurrentDirectory));
        }

        try {
            $sourceFile = $tmpDir . '/source.mp4';
            $stream     = $storage->readStream($asset->source_path);
            if (! $stream) {
                throw new \RuntimeException(
                    'Unable to read source file from storage at path: ' . $asset->source_path .
                    ' (disk: ' . $disk . ')'
                );
            }
            file_put_contents($sourceFile, stream_get_contents($stream));
            if (is_resource($stream)) {
                fclose($stream);
            }

            $plainKey = random_bytes(16);
            $asset->setPlainKey($plainKey);
            $asset->iv             = bin2hex(random_bytes(16));
            $asset->segment_prefix = sprintf('lessons/%d/segments/segment', $lesson->id);
            $asset->manifest_path  = sprintf('lessons/%d/master.m3u8', $lesson->id);

            $keyFile = $tmpDir . '/enc.key';
            file_put_contents($keyFile, $plainKey);

            $keyInfo = $tmpDir . '/key_info';
            $keyUri  = sprintf('localkey://lesson/%d', $lesson->id);
            $ivHex   = $asset->iv;
            file_put_contents($keyInfo, $keyUri . PHP_EOL . $keyFile . PHP_EOL . $ivHex);

            $hlsDir = $tmpDir . '/hls';
            mkdir($hlsDir);

            $ffmpeg   = Config::get('media.ffmpeg_binary', '/usr/bin/ffmpeg');
            $playlist = $hlsDir . '/master.m3u8';

            $process = new Process([
                $ffmpeg,
                '-y',
                '-i', $sourceFile,
                '-preset', 'medium',
                '-profile:v', 'high',
                '-level', '4.1',
                '-b:v', '2500k',
                '-bufsize', '5000k',
                '-maxrate', '2500k',
                '-hls_time', '6',
                '-hls_playlist_type', 'vod',
                '-hls_segment_filename', $hlsDir . '/segment_%03d.ts',
                '-hls_key_info_file', $keyInfo,
                $playlist,
            ]);

            $process->setTimeout($this->timeout);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new \RuntimeException('FFmpeg failed: ' . $process->getErrorOutput());
            }

            $files        = glob($hlsDir . '/*');
            $segmentCount = 0;
            foreach ($files as $file) {
                $filename   = basename($file);
                $remotePath = sprintf('lessons/%d/%s', $lesson->id, $filename);
                if (str_starts_with($filename, 'segment_')) {
                    $remotePath = sprintf('lessons/%d/segments/%s', $lesson->id, $filename);
                    $segmentCount++;
                } elseif ($filename === 'master.m3u8') {
                    $manifestContents = file_get_contents($file);
                    $manifestContents = $this->rewriteSegmentUrls($manifestContents, $lesson->id);
                    $storage->put($asset->manifest_path, $manifestContents);
                    continue;
                }

                $storage->put($remotePath, file_get_contents($file));
            }

            $asset->segment_count    = $segmentCount;
            $asset->transcode_status = 'ready';
            $asset->duration_seconds = $this->extractDuration($playlist);
            $asset->file_size_mb     = (int) ceil(filesize($sourceFile) / 1024 / 1024);
            $asset->transcode_log    = $process->getOutput();
            $asset->save();

            LoggingService::logPerformance('lesson_transcode_complete', 0.0, [
                'lesson_id' => $lesson->id,
                'segments'  => $segmentCount,
            ]);
        } finally {
            $this->cleanupDirectory($tmpDir);
        }
    }

    private function rewriteSegmentUrls(string $manifest, int $lessonId): string
    {
        $base = rtrim(config('app.url'), '/') . '/api/lessons/' . $lessonId . '/segments/';
        return preg_replace_callback('/^(segment_\d+\.ts)$/m', function ($matches) use ($base) {
            return $base . $matches[1];
        }, $manifest);
    }

    private function extractDuration(string $playlistPath): int
    {
        $contents = file_get_contents($playlistPath);
        preg_match_all('/#EXTINF:([0-9.]+)/', $contents, $matches);
        $seconds = array_sum(array_map('floatval', $matches[1] ?? []));
        return (int) round($seconds);
    }

    private function cleanupDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $fileInfo) {
            $todo = ($fileInfo->isDir() ? 'rmdir' : 'unlink');
            $todo($fileInfo->getRealPath());
        }

        @rmdir($dir);
    }
}
