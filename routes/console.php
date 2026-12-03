<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Jobs\RefreshGeneration;
use App\Models\Generation;

Schedule::call(function (): void {
    Generation::query()->whereIn('status', ['queued', 'processing'])->whereNotNull('provider_id')
        ->where('created_at', '<', now()->subMinute())->chunkById(100, function ($generations): void {
            foreach ($generations as $generation) {
                RefreshGeneration::dispatch($generation->id);
            }
        }, 'id');
})->everyMinute();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
