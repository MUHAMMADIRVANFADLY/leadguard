<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'workspace_id',
        'subject_type',
        'subject_id',
        'event',
        'description',
        'meta_json',
    ];

    protected function casts(): array
    {
        return [
            'meta_json' => 'array',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public static function record(
        Workspace $workspace,
        string $event,
        string $description,
        ?Model $subject = null,
        array $meta = []
    ): self {
        return self::create([
            'workspace_id' => $workspace->id,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'event' => $event,
            'description' => $description,
            'meta_json' => $meta ?: null,
        ]);
    }
}
