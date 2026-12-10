<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    use HasFactory;

    public const STATUSES = ['new', 'qualified', 'quoted', 'won', 'lost'];

    public const URGENCIES = ['high', 'medium', 'low'];

    protected $fillable = [
        'workspace_id',
        'name',
        'email',
        'phone',
        'company',
        'service_type',
        'message',
        'source',
        'urgency',
        'estimated_value',
        'ai_summary',
        'suggested_reply',
        'triage_provider',
        'status',
        'response_latency_ms',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'estimated_value' => 'integer',
            'response_latency_ms' => 'integer',
            'responded_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
