<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\JsonResponse;

class CompanyApiController extends Controller
{
    public function show(string $slug): JsonResponse
    {
        $company = Company::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with('settings')
            ->firstOrFail();

        return response()->json($company->toPublicArray());
    }
}
