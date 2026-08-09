<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'logo_path',
        'primary_color',
        'phone',
        'address_line',
        'city',
        'postal_code',
        'country',
        'latitude',
        'longitude',
        'opening_hours',
        'welcome_message',
        'arrival_instructions',
        'arrival_radius_m',
        'map_enabled',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'opening_hours' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            'map_enabled' => 'boolean',
            'is_active' => 'boolean',
            'arrival_radius_m' => 'integer',
        ];
    }

    public function visitSessions(): HasMany
    {
        return $this->hasMany(VisitSession::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }

    public function fullAddress(): string
    {
        return trim("{$this->address_line}, {$this->postal_code} {$this->city}, {$this->country}");
    }

    public function setting(string $key, ?string $default = null): ?string
    {
        $setting = $this->settings->firstWhere('key', $key);

        return $setting?->value ?? $default;
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'logo_path' => $this->logo_path,
            'primary_color' => $this->primary_color,
            'phone' => $this->phone,
            'address_line' => $this->address_line,
            'city' => $this->city,
            'postal_code' => $this->postal_code,
            'country' => $this->country,
            'full_address' => $this->fullAddress(),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'opening_hours' => $this->opening_hours,
            'welcome_message' => $this->welcome_message,
            'arrival_instructions' => $this->arrival_instructions,
            'arrival_radius_m' => $this->arrival_radius_m,
            'map_enabled' => $this->map_enabled,
            'settings' => [
                'cta_label' => $this->setting('cta_label', 'Je viens'),
                'permission_text' => $this->setting(
                    'permission_text',
                    'Pour calculer votre trajet vers notre bureau, activez votre position.'
                ),
                'arrival_title' => $this->setting('arrival_title', 'Bienvenue'),
                'show_hours' => $this->setting('show_hours', '1') === '1',
            ],
        ];
    }
}
