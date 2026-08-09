<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@efc-go.test'],
            [
                'name' => 'Admin EFC',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $company = Company::query()->updateOrCreate(
            ['slug' => 'efc-go'],
            [
                'name' => 'EFC Auto-École',
                'logo_path' => null,
                'primary_color' => '#0D7377',
                'phone' => '+33123456789',
                'address_line' => '7 Rue Paul Gauguin',
                'city' => 'Mantes-la-Jolie',
                'postal_code' => '78200',
                'country' => 'France',
                // Campus Cézanne area
                'latitude' => 48.9892100,
                'longitude' => 1.7178200,
                'opening_hours' => [
                    'lun' => '09:00 – 18:00',
                    'mar' => '09:00 – 18:00',
                    'mer' => '09:00 – 18:00',
                    'jeu' => '09:00 – 18:00',
                    'ven' => '09:00 – 17:00',
                    'sam' => '09:00 – 12:00',
                    'dim' => 'Fermé',
                ],
                'welcome_message' => 'Bienvenue chez EFC Auto-École',
                'arrival_instructions' => 'Campus Cézanne — entrez par l’accueil principal, sonnez à l’interphone EFC.',
                'arrival_radius_m' => 80,
                'map_enabled' => true,
                'is_active' => true,
            ],
        );

        $defaults = [
            'cta_label' => 'Je viens',
            'permission_text' => 'Pour calculer votre trajet vers EFC Auto-École, activez votre position.',
            'arrival_title' => 'Vous êtes arrivé',
            'show_hours' => '1',
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->updateOrCreate(
                ['company_id' => $company->id, 'key' => $key],
                ['value' => $value],
            );
        }
    }
}
