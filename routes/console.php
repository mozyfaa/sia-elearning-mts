<?php

use App\Models\PpdbExamAttempt;
use App\Services\PpdbExamAttemptService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ppdb:expire-exams', function (PpdbExamAttemptService $service) {
    if (! Schema::hasColumn('ppdb_exam_answers', 'revision')) {
        $this->error('Finalisasi tes belum tersedia: skema revisi jawaban belum diterapkan.');

        return 1;
    }
    PpdbExamAttempt::where('status', 'in_progress')->where('expires_at', '<=', now())->orderBy('id')->chunkById(100, function ($attempts) use ($service) {
        foreach ($attempts as $attempt) {
            $service->expire($attempt->id);
        }
    });
})->purpose('Finalisasi tes PPDB yang melewati batas waktu');

Schedule::command('ppdb:expire-exams')->everyMinute()->withoutOverlapping();
