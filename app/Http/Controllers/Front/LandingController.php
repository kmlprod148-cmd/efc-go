<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LandingController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $company = Company::query()
            ->where('slug', 'efc-go')
            ->where('is_active', true)
            ->with('settings')
            ->firstOrFail();

        return Inertia::render('Public/Landing', [
            'company' => $company->toPublicArray(),
        ]);
    }
}
