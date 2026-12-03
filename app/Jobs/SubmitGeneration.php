<?php

namespace App\Jobs;

use App\Models\Generation;
use App\Services\GenerationUpdater;
use App\Services\PixelforgeClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;

class SubmitGeneration implements ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    public function __construct(public string $generationId) {}

    /** Submit or safely replay the provider request.
     *
     * @param PixelforgeClient $client API client.
     * @param GenerationUpdater $updater Atomic generation updater.
     */
    public function handle(PixelforgeClient $client, GenerationUpdater $updater): void
    {
        $generation = Generation::find($this->generationId);
        if (! $generation || $generation->provider_id || in_array($generation->status, ['failed', 'succeeded'], true)) {
            return;
        }

        try {
            $response = $client->create($generation);
        } catch (ConnectionException $exception) {
            $this->retryOrFail($generation, 0, true);
            return;
        }

        if ($response->successful()) {
            $updater->apply($response->json());
            return;
        }

        $code = $response->json('error.code');
        if (in_array($code, ['rate_limit_exceeded', 'concurrency_limit_exceeded', 'overloaded'], true)) {
            $this->retryOrFail($generation, (int) $response->header('Retry-After'));
            return;
        }
        if ($response->serverError()) {
            $this->retryOrFail($generation, (int) $response->header('Retry-After'), true);
            return;
        }

        $this->failLocally($generation, $response->json('error.message') ?? 'Pixelforge rejected the request.');
    }

    /** Retry a bounded number of times after a provider limit or network failure.
     *
     * @param Generation $generation Pending record.
     * @param int $retryAfter Minimum delay in seconds.
     * @param bool $ambiguous Whether the provider might have accepted the request.
     */
    private function retryOrFail(Generation $generation, int $retryAfter = 0, bool $ambiguous = false): void
    {
        if ($this->attempts() >= $this->tries) {
            if ($ambiguous) {
                // Do not charge or claim failure when a timed-out request may have succeeded.
                $generation->update(['error_message' => 'Submission could not be confirmed. Support can reconcile this request.']);
            } else {
                $this->failLocally($generation, 'Pixelforge is busy. Please try again later.');
            }
            return;
        }

        $this->release(max($retryAfter, min(120, 2 ** $this->attempts() * 5)));
    }

    /** Mark an explicitly rejected request as free.
     *
     * @param Generation $generation Pending record.
     * @param string $message Provider error description.
     */
    private function failLocally(Generation $generation, string $message): void
    {
        Generation::query()->whereKey($generation->id)->whereNull('provider_id')->where('status', 'queued')->update([
            'status' => 'failed', 'provider_nanos' => 0, 'charged_nanos' => 0,
            'error_message' => $message, 'completed_at' => now(),
        ]);
    }
}
