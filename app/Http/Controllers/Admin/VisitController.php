<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\VisitSession;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VisitController extends Controller
{
    public function index(Request $request): Response
    {
        $company = Company::query()->where('slug', 'efc-go')->firstOrFail();

        $visits = VisitSession::query()
            ->where('company_id', $company->id)
            ->withCount('events')
            ->latest('started_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Visits/Index', [
            'visits' => $visits,
        ]);
    }

    public function show(VisitSession $visit): Response
    {
        $visit->load(['events' => fn ($q) => $q->latest('created_at')]);

        return Inertia::render('Admin/Visits/Show', [
            'visit' => $visit,
        ]);
    }
}
