<?php

namespace App\Actions\Admin;

use App\Services\GenerationPricing;
use Illuminate\Support\Facades\DB;

class BuildGenerationReportAction
{
    /** Aggregate successful charges by provider completion day in UTC and user.
     *
     * @param GenerationPricing $money Exact money formatter.
     *
     * @return array<string, mixed> Daily rows, user rows, and overall totals.
     */
    public function execute(GenerationPricing $money): array
    {
        $rows = DB::table('generations')
            ->join('users', 'users.id', '=', 'generations.user_id')
            ->where('generations.status', 'succeeded')
            ->whereNotNull('generations.completed_at')
            ->selectRaw('DATE(generations.completed_at) as day, users.id as user_id, users.name as user_name, users.email as user_email, COUNT(*) as generations_count, SUM(generations.provider_nanos) as provider_nanos, SUM(generations.charged_nanos) as charged_nanos')
            ->groupByRaw('DATE(generations.completed_at), users.id, users.name, users.email')
            ->orderByDesc('day')
            ->orderBy('users.email')
            ->get();

        $days = [];
        $users = [];
        $totals = ['generations' => 0, 'provider_nanos' => 0, 'charged_nanos' => 0];

        foreach ($rows as $row) {
            $provider = (int) $row->provider_nanos;
            $charged = (int) $row->charged_nanos;
            $count = (int) $row->generations_count;
            $day = $row->day;

            if (! isset($days[$day])) {
                $days[$day] = ['day' => $day, 'generations' => 0, 'provider_nanos' => 0, 'charged_nanos' => 0];
            }
            $days[$day]['generations'] += $count;
            $days[$day]['provider_nanos'] += $provider;
            $days[$day]['charged_nanos'] += $charged;

            $users[] = [
                'day' => $day,
                'name' => $row->user_name,
                'email' => $row->user_email,
                'generations' => $count,
                'provider' => $money->dollars($provider),
                'charged' => $money->dollars($charged),
                'profit' => $money->dollars($charged - $provider),
            ];

            $totals['generations'] += $count;
            $totals['provider_nanos'] += $provider;
            $totals['charged_nanos'] += $charged;
        }

        return [
            'days' => array_map(fn (array $day) => $this->formatAmounts($day, $money), array_values($days)),
            'users' => $users,
            'totals' => $this->formatAmounts($totals, $money),
        ];
    }

    /** Format nanodollar aggregates without losing fractional cents.
     *
     * @param array<string, int|string> $row Aggregated counts and amounts.
     * @param GenerationPricing $money Exact money formatter.
     *
     * @return array<string, int|string> Formatted aggregate.
     */
    private function formatAmounts(array $row, GenerationPricing $money): array
    {
        $provider = $row['provider_nanos'];
        $charged = $row['charged_nanos'];
        unset($row['provider_nanos'], $row['charged_nanos']);

        return $row + [
            'provider' => $money->dollars($provider),
            'charged' => $money->dollars($charged),
            'profit' => $money->dollars($charged - $provider),
        ];
    }
}
