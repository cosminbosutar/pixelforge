<?php

namespace App\Http\Controllers\Client;

use App\Actions\Client\Generation\CreateGenerationAction;
use App\Http\Requests\Client\StoreGenerationRequest;
use App\Models\Generation;
use App\Services\GenerationPricing;
use App\Services\PixelforgeClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

class GenerationController extends Controller
{
    /** Show the generator and the signed-in user's history.
     *
     * @param Request $request Current request.
     * @param PixelforgeClient $client Pricing API client.
     * @param GenerationPricing $money Exact money formatter.
     *
     * @return Response Inertia page.
     */
    public function index(Request $request, PixelforgeClient $client, GenerationPricing $money): Response
    {
        $pricing = $client->pricing();
        $generations = Generation::query()->where('user_id', $request->user()->id)->latest()->limit(50)->get()
            ->map(fn (Generation $generation) => [
                'id' => $generation->id,
                'prompt' => $generation->prompt,
                'size' => $generation->size,
                'quality' => $generation->quality,
                'status' => $generation->status,
                'estimated' => $money->dollars($generation->estimated_nanos),
                'actual' => $money->dollars($generation->charged_nanos),
                'image_url' => $generation->image_url,
                'error' => $generation->error_message,
                'created_at' => $generation->created_at->toIso8601String(),
            ]);

        return Inertia::render('Studio', ['pricing' => $pricing, 'generations' => $generations, 'user' => $request->user()->only('name', 'email', 'is_admin')]);
    }

    /** Validate and enqueue a generation without blocking the UI on Pixelforge.
     *
     * @param StoreGenerationRequest $request Validated form request.
     * @param CreateGenerationAction $action Generation creation action.
     *
     * @return RedirectResponse Redirect to live history.
     */
    public function store(StoreGenerationRequest $request, CreateGenerationAction $action): RedirectResponse
    {
        $action->execute($request->user(), $request->validated());

        return redirect()->route('studio');
    }
}
