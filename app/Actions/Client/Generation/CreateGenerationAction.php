<?php

namespace App\Actions\Client\Generation;

use App\Jobs\SubmitGeneration;
use App\Models\Generation;
use App\Models\User;
use App\Services\GenerationPricing;
use App\Services\PixelforgeClient;
use Illuminate\Support\Str;

class CreateGenerationAction
{
    public function __construct(private PixelforgeClient $client, private GenerationPricing $money) {}

    /** Record the estimate and queue the provider request.
     *
     * @param User $user Generation owner.
     * @param array<string, mixed> $input Validated form values.
     *
     * @return Generation Created local generation.
     */
    public function execute(User $user, array $input): Generation
    {
        $images = $input['reference_images'] ?? [];
        $generation = Generation::create([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'prompt' => $input['prompt'],
            'size' => $input['size'],
            'quality' => $input['quality'],
            'reference_images' => $images,
            'estimated_nanos' => $this->money->estimate(
                $this->client->pricing(), $input['prompt'], $input['size'], $input['quality'], count($images)
            ),
        ]);

        SubmitGeneration::dispatch($generation->id);

        return $generation;
    }
}
