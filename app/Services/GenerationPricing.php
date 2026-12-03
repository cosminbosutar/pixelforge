<?php

namespace App\Services;

class GenerationPricing
{
    /** Estimate the customer charge using the midpoint of variable token ranges.
     *
     * @param array<string, mixed> $pricing Current public pricing response.
     * @param string $prompt Prompt text.
     * @param string $size Image dimensions.
     * @param string $quality Image quality.
     * @param int $images Reference image count.
     *
     * @return int Customer charge in nanodollars.
     */
    public function estimate(array $pricing, string $prompt, string $size, string $quality, int $images): int
    {
        $tokens = $pricing['tokens'];
        $reasoning = $tokens['reasoning'][$quality];
        $usage = [
            'input_text_tokens' => (int) ceil(mb_strlen($prompt) / $tokens['characters_per_text_token']),
            'input_image_tokens' => $images * $tokens['per_reference_image'],
            'output_tokens' => $tokens['output'][$quality][$size],
            'reasoning_tokens' => intdiv($reasoning['min'] + $reasoning['max'], 2),
        ];

        return $this->charge($this->providerCost($usage, $pricing['rates']));
    }

    /** Calculate the exact provider charge without floating point.
     *
     * @param array<string, int> $usage Actual token counts.
     * @param array<string, string> $rates Rates in dollars per million tokens.
     *
     * @return int Provider cost in nanodollars.
     */
    public function providerCost(array $usage, array $rates): int
    {
        $total = 0;
        foreach (['input_text_tokens', 'input_image_tokens', 'output_tokens', 'reasoning_tokens'] as $type) {
            [$dollars, $cents] = array_pad(explode('.', $rates[$type], 2), 2, '0');
            $rateCents = ((int) $dollars * 100) + (int) str_pad($cents, 2, '0');
            // One cent per million tokens is 10 nanodollars per token.
            $total += (int) $usage[$type] * $rateCents * 10;
        }

        return $total;
    }

    /** Apply a 25 percent markup to an exact provider cost.
     *
     * @param int $providerNanos Provider cost in nanodollars.
     *
     * @return int Customer charge in nanodollars.
     */
    public function charge(int $providerNanos): int
    {
        return intdiv($providerNanos * 5, 4);
    }

    /** Present a nanodollar value as an exact nine-decimal dollar string.
     *
     * @param int|null $nanos Amount or null for unfinished generations.
     *
     * @return string|null Exact decimal amount.
     */
    public function dollars(?int $nanos): ?string
    {
        return ($nanos === null) ? null : (intdiv($nanos, 1000000000).'.'.str_pad((string) ($nanos % 1000000000), 9, '0', STR_PAD_LEFT));
    }
}
