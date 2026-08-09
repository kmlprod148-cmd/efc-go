<?php

namespace App\Services;

use App\Models\Company;
use App\Models\VisitEvent;
use App\Models\VisitSession;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function dashboard(Company $company): array
    {
        $sessions = VisitSession::query()->where('company_id', $company->id);

        $totalClicks = (clone $sessions)->count();
        $started = (clone $sessions)->whereIn('status', [
            VisitSession::STATUS_EN_ROUTE,
            VisitSession::STATUS_NEAR_ARRIVAL,
            VisitSession::STATUS_ARRIVED,
            VisitSession::STATUS_ENDED,
        ])->count();
        $arrived = (clone $sessions)->whereIn('status', [
            VisitSession::STATUS_ARRIVED,
            VisitSession::STATUS_ENDED,
        ])->whereNotNull('arrived_at')->count();
        $today = (clone $sessions)->whereDate('started_at', today())->count();
        $todayArrivals = (clone $sessions)
            ->whereDate('arrived_at', today())
            ->count();

        return [
            'total_clicks' => $totalClicks,
            'routes_started' => $started,
            'arrivals' => $arrived,
            'arrival_rate' => $totalClicks > 0 ? round(($arrived / $totalClicks) * 100, 1) : 0,
            'today_sessions' => $today,
            'today_arrivals' => $todayArrivals,
            'mobile_share' => $this->deviceShare($company),
        ];
    }

    public function series(Company $company, string $period = 'day'): array
    {
        $days = match ($period) {
            'week' => 7,
            'month' => 30,
            default => 14,
        };

        $start = Carbon::today()->subDays($days - 1);

        $rows = VisitSession::query()
            ->select(
                DB::raw('date(started_at) as day'),
                DB::raw('count(*) as sessions'),
                DB::raw("sum(case when arrived_at is not null then 1 else 0 end) as arrivals"),
            )
            ->where('company_id', $company->id)
            ->where('started_at', '>=', $start)
            ->groupBy(DB::raw('date(started_at)'))
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i)->toDateString();
            $row = $rows->get($day);
            $series[] = [
                'date' => $day,
                'sessions' => (int) ($row->sessions ?? 0),
                'arrivals' => (int) ($row->arrivals ?? 0),
            ];
        }

        return $series;
    }

    public function eventCounts(Company $company): array
    {
        return VisitEvent::query()
            ->select('type', DB::raw('count(*) as total'))
            ->whereHas('visitSession', fn ($q) => $q->where('company_id', $company->id))
            ->groupBy('type')
            ->pluck('total', 'type')
            ->all();
    }

    private function deviceShare(Company $company): array
    {
        $total = VisitSession::query()->where('company_id', $company->id)->count();
        $mobile = VisitSession::query()
            ->where('company_id', $company->id)
            ->where('device_type', 'mobile')
            ->count();

        return [
            'mobile' => $mobile,
            'desktop' => max(0, $total - $mobile),
            'mobile_percent' => $total > 0 ? round(($mobile / $total) * 100, 1) : 0,
        ];
    }
}
