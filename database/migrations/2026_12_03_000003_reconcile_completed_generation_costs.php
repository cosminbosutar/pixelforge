<?php

use App\Models\Generation;
use App\Services\GenerationPricing;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** Recalculate completed charges from the saved provider usage and rates. */
    public function up(): void
    {
        $pricing = app(GenerationPricing::class);

        Generation::query()->where('status', 'succeeded')->whereNotNull('usage')->whereNotNull('rates')
            ->chunkById(100, function ($generations) use ($pricing): void {
                foreach ($generations as $generation) {
                    $providerCost = $pricing->providerCost($generation->usage, $generation->rates);
                    $generation->update([
                        'provider_nanos' => $providerCost,
                        'charged_nanos' => $pricing->charge($providerCost),
                    ]);
                }
            });
    }

    /** Do not restore incorrect billing amounts. */
    public function down(): void
    {
        // The provider usage and original rates remain the billing source of truth.
    }
};
