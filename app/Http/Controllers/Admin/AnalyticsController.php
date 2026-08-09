<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\VisitSession;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public function __invoke(Request $request, AnalyticsService $analytics): Response|StreamedResponse
    {
        $company = Company::query()->where('slug', 'efc-go')->firstOrFail();
        $period = $request->string('period', 'week')->toString();

        if ($request->boolean('export')) {
            return $this->exportCsv($company);
        }

        return Inertia::render('Admin/Analytics', [
            'stats' => $analytics->dashboard($company),
            'series' => $analytics->series($company, $period),
            'events' => $analytics->eventCounts($company),
            'period' => $period,
        ]);
    }

    private function exportCsv(Company $company): StreamedResponse
    {
        $filename = 'visits-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($company) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'token', 'status', 'source', 'device', 'started_at', 'arrived_at',
                'distance_m_initial', 'eta_seconds_initial', 'duration_seconds',
            ]);

            VisitSession::query()
                ->where('company_id', $company->id)
                ->orderByDesc('id')
                ->chunk(200, function ($rows) use ($out) {
                    foreach ($rows as $row) {
                        fputcsv($out, [
                            $row->session_token,
                            $row->status,
                            $row->source,
                            $row->device_type,
                            optional($row->started_at)?->toDateTimeString(),
                            optional($row->arrived_at)?->toDateTimeString(),
                            $row->distance_m_initial,
                            $row->eta_seconds_initial,
                            $row->duration_seconds,
                        ]);
                    }
                });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
