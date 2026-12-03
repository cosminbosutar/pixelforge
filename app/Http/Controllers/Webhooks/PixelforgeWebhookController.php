<?php

namespace App\Http\Controllers\Webhooks;

use App\Services\GenerationUpdater;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class PixelforgeWebhookController extends Controller
{
    /** Verify and deduplicate an incoming Pixelforge event.
     *
     * @param Request $request Signed raw request.
     * @param GenerationUpdater $updater Atomic updater.
     *
     * @return \Illuminate\Http\Response Empty acknowledgement.
     */
    public function __invoke(Request $request, GenerationUpdater $updater): \Illuminate\Http\Response
    {
        $parts = [];
        foreach (explode(',', (string) $request->header('Pixelforge-Signature')) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $parts[$key] = $value;
        }
        $timestamp = $parts['t'] ?? '';
        $secret = config('services.pixelforge.webhook_secret');
        if (! $secret || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300 ||
            ! hash_equals(hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret), $parts['v1'] ?? '')) {
            abort(400, 'Invalid Pixelforge signature.');
        }

        $event = json_decode($request->getContent(), true);
        if (! is_array($event) || ! is_string($event['id'] ?? null)) {
            abort(400, 'Invalid event.');
        }

        DB::transaction(function () use ($event, $updater): void {
            $inserted = DB::table('pixelforge_events')->insertOrIgnore(['id' => $event['id'], 'created_at' => now(), 'updated_at' => now()]);
            if ($inserted && str_starts_with($event['type'] ?? '', 'generation.')) {
                $updater->apply($event['data']['object'] ?? []);
            }
        });

        return response()->noContent();
    }
}
