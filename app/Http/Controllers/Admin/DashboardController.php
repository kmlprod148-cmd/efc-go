<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\AnalyticsService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(AnalyticsService $analytics): Response
    {
        $company = Company::query()->where('slug', 'efc-go')->with('settings')->firstOrFail();

        return Inertia::render('Admin/Dashboard', [
            'company' => $company->toPublicArray(),
            'stats' => $analytics->dashboard($company),
            'series' => $analytics->series($company, 'week'),
        ]);
    }
}
