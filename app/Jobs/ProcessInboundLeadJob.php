<?php

namespace App\Jobs;

use App\Models\ActivityLog;
use App\Models\Lead;
use App\Services\LeadTriageService;
use App\Services\WebhookDispatcherService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessInboundLeadJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [5, 15, 30];

    public function __construct(public readonly int $leadId)
    {
    }

    public function handle(LeadTriageService $triageService, WebhookDispatcherService $webhooks): void
    {
        $startedAt = microtime(true);

        $lead = Lead::with('workspace')->find($this->leadId);
        if (! $lead || ! $lead->workspace) {
            return;
        }

        $workspace = $lead->workspace;
        $result = $triageService->triage($lead, $workspace);

        $elapsedMs = max(1, (int) round((microtime(true) - $startedAt) * 1000));
        $createdToNowMs = $lead->created_at ? (int) $lead->created_at->diffInMilliseconds(now()) : $elapsedMs;
        $latencyMs = max($elapsedMs, $createdToNowMs);

        $lead->update([
            'urgency' => $result['urgency'],
            'estimated_value' => $result['estimated_value'],
            'ai_summary' => $result['ai_summary'],
            'suggested_reply' => $result['suggested_reply'],
            'triage_provider' => $result['triage_provider'],
            'status' => $lead->status === 'new' ? 'qualified' : $lead->status,
            'response_latency_ms' => $latencyMs,
            'responded_at' => now(),
        ]);

        ActivityLog::record(
            $workspace,
            'lead.auto_triaged',
            "Auto-triaged {$lead->name} ({$lead->urgency}) in {$latencyMs}ms via {$result['triage_provider']}.",
            $lead,
            ['latency_ms' => $latencyMs, 'provider' => $result['triage_provider']]
        );

        $webhooks->queueOutbound($workspace, 'lead.responded', [
            'event' => 'lead.responded',
            'workspace' => $workspace->slug,
            'lead_id' => $lead->id,
            'name' => $lead->name,
            'urgency' => $lead->urgency,
            'estimated_value' => $lead->estimated_value,
            'currency' => $workspace->currency,
            'suggested_reply' => $lead->suggested_reply,
            'response_latency_ms' => $latencyMs,
        ]);
    }
}
