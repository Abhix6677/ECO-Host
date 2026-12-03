<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiSetting extends Model
{
    use HasFactory;

    protected $table = 'ai_settings';

    protected $fillable = [
        'provider',
        'base_url',
        'api_key',
        'model',
        'is_enabled',
        'timeout',
        'temperature',
    ];

    protected $casts = [
        'is_enabled'  => 'boolean',
        'timeout'     => 'integer',
        'temperature' => 'float',
    ];

    /**
     * Get the active AI configuration (sourced from .env / config/services.php with model fallback).
     */
    public static function current(): self
    {
        $setting = static::firstOrNew();

        // During automated tests, isolate from local developer .env variables
        if (app()->environment('testing')) {
            $setting->provider    = $setting->provider ?: 'openai_compatible';
            $setting->base_url    = $setting->base_url ?: 'https://api.openai.com/v1';
            $setting->api_key     = $setting->api_key ?: config('services.ai.api_key');
            $setting->model       = $setting->model ?: 'gpt-4o-mini';
            $setting->is_enabled  = $setting->exists ? (bool) $setting->is_enabled : true;
            $setting->timeout     = (int) ($setting->timeout ?: 30);
            $setting->temperature = (float) ($setting->temperature !== null ? $setting->temperature : 0.1);

            return $setting;
        }

        $envBaseUrl     = env('AI_BASE_URL');
        $envApiKey      = env('AI_API_KEY') ?: env('OPENAI_API_KEY');
        $envModel       = env('AI_MODEL_NAME') ?: env('AI_DEFAULT_MODEL');
        $envTimeout     = env('AI_TIMEOUT');
        $envTemperature = env('AI_TEMPERATURE');
        $envEnabled     = env('AI_ENABLED');

        $isDbDefaultBaseUrl = empty($setting->base_url) || $setting->base_url === 'https://api.openai.com/v1';
        $isDbDefaultModel   = empty($setting->model) || $setting->model === 'gpt-4o-mini';

        $setting->provider = $setting->provider ?: 'openai_compatible';

        if (!empty($envBaseUrl) && ($isDbDefaultBaseUrl || empty($setting->api_key))) {
            $setting->base_url = rtrim($envBaseUrl, '/');
        } elseif (empty($setting->base_url)) {
            $setting->base_url = config('services.ai.base_url', 'https://api.openai.com/v1');
        }

        if (!empty($envApiKey) && empty($setting->api_key)) {
            $setting->api_key = $envApiKey;
        }

        if (!empty($envModel) && $isDbDefaultModel) {
            $setting->model = $envModel;
        } elseif (empty($setting->model)) {
            $setting->model = config('services.ai.model', 'gpt-4o-mini');
        }

        if ($envEnabled !== null) {
            $setting->is_enabled = filter_var($envEnabled, FILTER_VALIDATE_BOOLEAN);
        } else {
            $setting->is_enabled = $setting->exists ? (bool) $setting->is_enabled : (bool) config('services.ai.is_enabled', true);
        }

        $setting->timeout     = (int) (!empty($envTimeout) ? $envTimeout : ($setting->timeout ?: config('services.ai.timeout', 30)));
        $setting->temperature = (float) ($envTemperature !== null ? $envTemperature : ($setting->temperature !== null ? $setting->temperature : config('services.ai.temperature', 0.1)));

        return $setting;
    }

    /**
     * Check if AI provider has required credentials.
     */
    public function isConfigured(): bool
    {
        return $this->is_enabled && !empty($this->base_url);
    }
}
