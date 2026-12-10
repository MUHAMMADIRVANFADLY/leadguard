<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessInboundLeadJob;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\WebhookDelivery;
use App\Models\Workspace;
use App\Services\InvoiceChaserService;
use App\Services\WebhookDispatcherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeadWebhookController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'workspace' => ['nullable', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company' => ['nullable', 'string', 'max:120'],
            'service_type' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $workspace = ! empty($validated['workspace'])
            ? Workspace::where('slug', $validated['workspace'])->first()
            : Workspace::where('is_default', true)->first();

        if (! $workspace) {
            return response()->json(['message' => 'Workspace not found.'], 404);
        }

        $signature = $request->header('X-LeadGuard-Signature');
        $requireSig = filter_var($request->header('X-Require-Signature', 'false'), FILTER_VALIDATE_BOOLEAN);

        if ($requireSig && empty($signature)) {
            return response()->json(['message' => 'Missing X-LeadGuard-Signature header.'], 401);
        }

        if (! empty($signature)) {
            $expected = WebhookDispatcherService::signPayload($request->all(), $workspace->webhook_secret);
            if (! hash_equals($expected, $signature)) {
                return response()->json(['message' => 'Invalid webhook HMAC signature.'], 401);
            }
        }

        $inboundLog = WebhookDelivery::create([
            'workspace_id' => $workspace->id,
            'direction' => 'inbound',
            'event_type' => 'lead.received',
            'target_url' => $request->fullUrl(),
            'payload_json' => $request->all(),
            'http_status' => 202,
            'attempts' => 1,
            'max_attempts' => 1,
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);

        $lead = Lead::create([
            'workspace_id' => $workspace->id,
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'company' => $validated['company'] ?? null,
            'service_type' => $validated['service_type'],
            'message' => $validated['message'],
            'source' => 'webhook',
            'status' => 'new',
        ]);

        ActivityLog::record(
            $workspace,
            'lead.webhook_received',
            "Inbound webhook lead received from {$lead->name} ({$lead->service_type}).",
            $lead
        );

        ProcessInboundLeadJob::dispatch($lead->id);

        return response()->json([
            'message' => 'Lead accepted for instant triage.',
            'workspace' => $workspace->slug,
            'lead_id' => $lead->id,
            'webhook_delivery_id' => $inboundLog->id,
        ], 202);
    }

    public function disputeInvoice(Request $request, Invoice $invoice, InvoiceChaserService $chaser): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $updated = $chaser->pauseForDispute($invoice, $validated['reason']);

        return response()->json([
            'message' => 'Invoice auto-chasing paused due to client dispute.',
            'invoice_number' => $updated->invoice_number,
            'status' => $updated->status,
            'reminder_paused' => $updated->reminder_paused,
        ]);
    }
}
