<?php

namespace App\Services;

use App\Jobs\DispatchOutboundWebhookJob;
use App\Models\WebhookDelivery;
use App\Models\Workspace;

class WebhookDispatcherService
{
    public function queueOutbound(Workspace $workspace, string $eventType, array $payload): ?WebhookDelivery
    {
        if (empty($workspace->outbound_webhook_url)) {
            return null;
        }

        $delivery = WebhookDelivery::create([
            'workspace_id' => $workspace->id,
            'direction' => 'outbound',
            'event_type' => $eventType,
            'target_url' => $workspace->outbound_webhook_url,
            'payload_json' => $payload,
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        DispatchOutboundWebhookJob::dispatch($delivery->id);

        return $delivery;
    }

    public function replay(WebhookDelivery $delivery): WebhookDelivery
    {
        $delivery->update([
            'status' => 'pending',
            'last_error' => null,
            'next_retry_at' => null,
        ]);

        DispatchOutboundWebhookJob::dispatch($delivery->id);

        return $delivery->fresh();
    }

    public static function signPayload(array $payload, string $secret): string
    {
        return hash_hmac('sha256', json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $secret);
    }
}
