<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
        'description',
    ];

    /**
     * Retrieve a setting value by key, with an optional default.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $setting = static::where('key', $key)->first();

            if ($setting === null || $setting->value === null || $setting->value === '') {
                return $default;
            }

            return $setting->value;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * Store or update a setting value.
     */
    public static function set(string $key, mixed $value, ?string $description = null): static
    {
        \Illuminate\Support\Facades\Cache::forget('public_settings');

        $attributes = ['value' => $value];
        if ($description !== null) {
            $attributes['description'] = $description;
        }

        return static::updateOrCreate(
            ['key' => $key],
            $attributes
        );
    }

    /**
     * Returns public settings exposed to the frontend / client apps.
     *
     * @return array<string, mixed>
     */
    public static function getPublicSettings(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('public_settings', 86400, function () {
            $rawNumber = (string) (static::get('whatsapp_number') ?? env('WHATSAPP_NUMBER', ''));
            $cleanNumber = preg_replace('/[^\d]/', '', $rawNumber);

            return [
                'whatsapp_number' => $rawNumber,
                'whatsapp_clean_number' => $cleanNumber,
                'whatsapp_url' => $cleanNumber !== '' ? 'https://wa.me/'.$cleanNumber : (string) env('VITE_WHATSAPP_URL', ''),
            ];
        });
    }
}
