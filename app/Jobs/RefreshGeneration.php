<?php

namespace App\Jobs;

use App\Models\Generation;
use App\Services\GenerationUpdater;
use App\Services\PixelforgeClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RefreshGeneration implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public string $generationId) {}

    /** Reconcile a pending record when webhooks are missing.
     *
     * @param PixelforgeClient $client Provider client.
     * @param GenerationUpdater $updater Atomic updater.
     */
    public function handle(PixelforgeClient $client, GenerationUpdater $updater): void
    {
        $generation = Generation::find($this->generationId);
        if (! $generation || ! $generation->provider_id || in_array($generation->status, ['succeeded', 'failed'], true)) {
            return;
        }
        $response = $client->retrieve($generation->provider_id);
        if ($response->successful()) {
            $updater->apply($response->json());
        }
    }
}
