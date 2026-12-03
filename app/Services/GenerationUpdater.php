<?php

namespace App\Services;

use App\Models\Generation;
use Illuminate\Support\Facades\DB;

class GenerationUpdater
{
    /** Apply provider state atomically without rolling a terminal state backwards.
     *
     * @param array<string, mixed> $object Provider generation object.
     */
    public function apply(array $object): void
    {
        $id = $object['metadata']['generation_id'] ?? null;
        if (! is_string($id) || ! in_array($object['status'] ?? null, ['queued', 'processing', 'succeeded', 'failed'], true)) {
            return;
        }

        DB::transaction(function () use ($id, $object): void {
            $generation = Generation::query()->lockForUpdate()->find($id);
            if (! $generation || ($generation->provider_id && $generation->provider_id !== $object['id'])) {
                return;
            }

            if (in_array($generation->status, ['succeeded', 'failed'], true)) {
                return;
            }

            $generation->provider_id = $object['id'];
            $generation->rates = $object['rates'];
            $status = $object['status'];
            if ($status === 'succeeded') {
                if (! isset($object['usage'], $object['rates'], $object['completed_at'])) {
                    throw new \UnexpectedValueException('Successful generation is missing billing data.');
                }
                $providerCost = app(GenerationPricing::class)->providerCost($object['usage'], $object['rates']);
                $generation->provider_nanos = $providerCost;
                $generation->charged_nanos = app(GenerationPricing::class)->charge($providerCost);
                $generation->usage = $object['usage'];
                $generation->image_url = $object['image_url'];
                $generation->completed_at = $object['completed_at'];
            } elseif ($status === 'failed') {
                $generation->provider_nanos = 0;
                $generation->charged_nanos = 0;
                $generation->error_message = $object['error']['message'] ?? 'Generation failed. You were not charged.';
                $generation->completed_at = $object['completed_at'] ?? now();
            }

            if ($status !== 'queued' || $generation->status === 'queued') {
                $generation->status = $status;
            }
            $generation->save();
        });
    }
}
