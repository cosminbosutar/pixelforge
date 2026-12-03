<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\BuildGenerationReportAction;
use App\Services\GenerationPricing;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

class GenerationReportController extends Controller
{
    /** Show the operator billing report.
     *
     * @param BuildGenerationReportAction $report Aggregation action.
     * @param GenerationPricing $money Exact money formatter.
     *
     * @return Response Admin report page.
     */
    public function index(BuildGenerationReportAction $report, GenerationPricing $money): Response
    {
        return Inertia::render('Admin/GenerationReport', $report->execute($money));
    }
}
