<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workspace extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'tagline',
        'locale',
        'currency',
        'booking_url',
        'outbound_webhook_url',
        'webhook_secret',
        'service_catalog_json',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'service_catalog_json' => 'array',
            'is_default' => 'boolean',
        ];
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function webhookDeliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Format integer amounts according to the workspace currency.
     */
    public function formatMoney(int $amount): string
    {
        if ($this->currency === 'IDR') {
            return 'Rp '.number_format($amount, 0, ',', '.');
        }

        return '$'.number_format($amount, 0, '.', ',');
    }
}
