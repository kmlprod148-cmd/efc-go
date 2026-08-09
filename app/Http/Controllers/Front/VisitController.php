<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\VisitSessionService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VisitController extends Controller
{
    public function __construct(
        private readonly VisitSessionService $visits,
    ) {}

    public function show(Request $request): Response
    {
        return $this->renderVisit($request, false);
    }

    public function arrived(Request $request): Response
    {
        return $this->renderVisit($request, true);
    }

    private function renderVisit(Request $request, bool $forceArrived): Response
    {
        $company = Company::query()
            ->where('slug', 'efc-go')
            ->where('is_active', true)
            ->with('settings')
            ->firstOrFail();

        $token = $request->query('token');
        $session = $token ? $this->visits->findByToken($token) : null;

        return Inertia::render('Public/Visit', [
            'company' => $company->toPublicArray(),
            'sessionToken' => $session?->session_token,
            'initialStatus' => $forceArrived ? 'arrived' : ($session?->status ?? 'gps_pending'),
            'forceArrived' => $forceArrived,
        ]);
    }
}
