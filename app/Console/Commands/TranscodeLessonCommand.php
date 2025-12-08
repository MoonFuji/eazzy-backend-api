<?php
namespace App\Console\Commands;

use App\Jobs\TranscodeLesson;
use Illuminate\Console\Command;

class TranscodeLessonCommand extends Command
{
    protected $signature = 'lesson:transcode {lesson : Lesson ID} {--sync : Run immediately instead of queueing}';

    protected $description = 'Dispatch FFmpeg job to transcode lesson video into encrypted HLS.';

    public function handle(): int
    {
        $lessonId = (int) $this->argument('lesson');

        if ($this->option('sync')) {
            (new TranscodeLesson($lessonId))->handle();
            $this->info("Lesson {$lessonId} transcoded synchronously.");
            return self::SUCCESS;
        }

        TranscodeLesson::dispatch($lessonId);
        $this->info("Lesson {$lessonId} queued for transcoding.");

        return self::SUCCESS;
    }
}
