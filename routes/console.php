<?php

use App\Http\Controllers\Admin\MediaCaptureController;
use App\Models\AnalyticsEvent;
use App\Services\Orders\OrderWorkflowService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;

// Stock is reserved at placement; unverified reservations must not hold inventory forever.
Schedule::call(fn (OrderWorkflowService $workflow) => $workflow->releaseExpiredReservations())
    ->hourly()
    ->name('naqsha:release-expired-reservations')
    ->withoutOverlapping();

// The privacy policy promises that usage data is deleted after a fixed period.
Schedule::command('model:prune', ['--model' => [AnalyticsEvent::class]])
    ->daily()
    ->name('naqsha:prune-usage-data')
    ->withoutOverlapping();

// An abandoned shoot leaves frames in storage; sweep them so a phone that lost signal
// mid-capture does not quietly fill the disk.
Schedule::call(function (): void {
    $root = storage_path('app/capture');

    if (! File::exists($root)) {
        return;
    }

    foreach (File::directories($root) as $userDir) {
        foreach (File::directories($userDir) as $productDir) {
            foreach (File::directories($productDir) as $sessionDir) {
                if (File::lastModified($sessionDir) < now()->subHours(MediaCaptureController::STALE_AFTER_HOURS)->getTimestamp()) {
                    File::deleteDirectory($sessionDir);
                }
            }
        }
    }
})->hourly()->name('naqsha:sweep-abandoned-captures')->withoutOverlapping();
