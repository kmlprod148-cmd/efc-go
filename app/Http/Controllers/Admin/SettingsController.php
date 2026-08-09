<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(): Response
    {
        $company = Company::query()->where('slug', 'efc-go')->with('settings')->firstOrFail();

        return Inertia::render('Admin/Settings', [
            'company' => [
                'map_enabled' => $company->map_enabled,
                'is_active' => $company->is_active,
                'arrival_radius_m' => $company->arrival_radius_m,
            ],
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
            'map_enabled' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'arrival_radius_m' => ['required', 'integer', 'min:20', 'max:500'],
            'cta_label' => ['required', 'string', 'max:60'],
            'permission_text' => ['required', 'string', 'max:500'],
            'arrival_title' => ['required', 'string', 'max:120'],
            'show_hours' => ['required', 'boolean'],
        ]);

        $company->update([
            'map_enabled' => $data['map_enabled'],
            'is_active' => $data['is_active'],
            'arrival_radius_m' => $data['arrival_radius_m'],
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

        return redirect()->route('admin.settings.edit')->with('success', 'Paramètres enregistrés.');
    }
}
