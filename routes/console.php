<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Schedule Configuration
|--------------------------------------------------------------------------
|
| Define all of your scheduled (queued) jobs and commands here.
| See the Laravel documentation for scheduling options.
|
*/

// Example: Schedule your TranscodeLessonCommand
// Schedule::command('transcode:lesson')->daily();
