<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory;

    public const STATUSES = ['draft', 'sent', 'paid', 'overdue', 'disputed'];

    protected $fillable = [
        'workspace_id',
        'lead_id',
        'invoice_number',
        'title',
        'amount',
        'status',
        'due_date',
        'reminder_paused',
        'pause_reason',
        'last_reminded_at',
        'reminder_count',
        'payment_token',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'due_date' => 'date',
            'reminder_paused' => 'boolean',
            'last_reminded_at' => 'datetime',
            'reminder_count' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function isPastDue(): bool
    {
        return $this->due_date->isPast() && ! in_array($this->status, ['paid', 'disputed'], true);
    }
}
