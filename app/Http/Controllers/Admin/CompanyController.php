<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function edit(): Response
    {
        $company = Company::query()->where('slug', 'efc-go')->with('settings')->firstOrFail();

        return Inertia::render('Admin/Company', [
            'company' => $company,
            'settings' => [
                'cta_label' => $company->setting('cta_label', 'Je viens'),
                'permission_text' => $company->setting('permission_text', ''),
                'arrival_title' => $company->setting('arrival_title', 'Bienvenue'),
                'show_hours' => $company->setting('show_hours', '1') === '1',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $company = Company::query()->where('slug', 'efc-go')->firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address_line' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'postal_code' => ['required', 'string', 'max:20'],
            'country' => ['required', 'string', 'max:120'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'primary_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'welcome_message' => ['nullable', 'string'],
            'arrival_instructions' => ['nullable', 'string'],
            'arrival_radius_m' => ['required', 'integer', 'min:20', 'max:500'],
            'map_enabled' => ['required', 'boolean'],
            'opening_hours' => ['nullable', 'array'],
            'cta_label' => ['required', 'string', 'max:60'],
            'permission_text' => ['required', 'string', 'max:500'],
            'arrival_title' => ['required', 'string', 'max:120'],
            'show_hours' => ['required', 'boolean'],
        ]);

        $company->update([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'address_line' => $data['address_line'],
            'city' => $data['city'],
            'postal_code' => $data['postal_code'],
            'country' => $data['country'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'primary_color' => $data['primary_color'],
            'welcome_message' => $data['welcome_message'] ?? null,
            'arrival_instructions' => $data['arrival_instructions'] ?? null,
            'arrival_radius_m' => $data['arrival_radius_m'],
            'map_enabled' => $data['map_enabled'],
            'opening_hours' => $data['opening_hours'] ?? $company->opening_hours,
        ]);

        foreach ([
            'cta_label' => $data['cta_label'],
            'permission_text' => $data['permission_text'],
            'arrival_title' => $data['arrival_title'],
            'show_hours' => $data['show_hours'] ? '1' : '0',
        ] as $key => $value) {
            Setting::query()->updateOrCreate(
                ['company_id' => $company->id, 'key' => $key],
                ['value' => $value],
            );
        }

        return redirect()->route('admin.company.edit')->with('success', 'Entreprise mise à jour.');
    }
}
