<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class PixelforgeClient
{
    /** Read current pricing from the provider.
     *
     * @return array<string, mixed> Pricing response.
     */
    public function pricing(): array
    {
        return Http::timeout(8)->get(config('services.pixelforge.url').'/pricing')->throw()->json();
    }

    /** Submit a generation using its permanent local ID as the idempotency key.
     *
     * @param \App\Models\Generation $generation Pending generation.
     *
     * @return Response Provider response, including error headers.
     */
    public function create(\App\Models\Generation $generation): Response
    {
        return $this->request()->withHeaders(['Idempotency-Key' => $generation->id])->post('/generations', [
            'prompt' => $generation->prompt,
            'size' => $generation->size,
            'quality' => $generation->quality,
            'reference_images' => $generation->reference_images,
            'metadata' => ['generation_id' => $generation->id],
        ]);
    }

    /** Fetch the authoritative latest state of a generation.
     *
     * @param string $id Provider generation ID.
     *
     * @return Response Provider response.
     */
    public function retrieve(string $id): Response
    {
        return $this->request()->get('/generations/'.rawurlencode($id));
    }

    /** Create an authenticated provider request with a short timeout.
     *
     * @return \Illuminate\Http\Client\PendingRequest Authenticated request.
     */
    private function request(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::baseUrl(config('services.pixelforge.url'))
            ->withToken(config('services.pixelforge.key'))->acceptJson()->timeout(8);
    }
}
