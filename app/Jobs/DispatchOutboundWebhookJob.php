<?php

namespace App\Jobs;

use App\Models\ActivityLog;
use App\Models\WebhookDelivery;
use App\Services\WebhookDispatcherService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class DispatchOutboundWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [5, 15, 30];

    public function __construct(public readonly int $deliveryId)
    {
    }

    public function handle(): void
    {
        $delivery = WebhookDelivery::with('workspace')->find($this->deliveryId);
        if (! $delivery || ! $delivery->workspace) {
            return;
        }

        $delivery->increment('attempts');
        $target = (string) $delivery->target_url;
        $signature = WebhookDispatcherService::signPayload(
            $delivery->payload_json ?? [],
            $delivery->workspace->webhook_secret
        );

        // Built-in virtual demo sinks prevent single-threaded local server deadlocks while simulating real outcomes.
        if (Str::startsWith($target, 'demo://')) {
            if (Str::contains($target, 'fail')) {
                $this->markFailed($delivery, 500, 'Simulated downstream 500 Internal Server Error');
                if ($this->attempts() < $this->tries && ! app()->runningUnitTests()) {
                    $this->release($this->backoff[$this->attempts() - 1] ?? 15);
                }

                return;
            }

            $this->markDelivered($delivery, 200);

            return;
        }

        try {
            $response = Http::timeout(8)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-LeadGuard-Event' => $delivery->event_type,
                    'X-LeadGuard-Signature' => $signature,
                ])
                ->post($target, $delivery->payload_json ?? []);

            if ($response->successful()) {
                $this->markDelivered($delivery, $response->status());

                return;
            }

            $this->markFailed($delivery, $response->status(), "HTTP {$response->status()}: ".Str::limit($response->body(), 180));
        } catch (Throwable $e) {
            $this->markFailed($delivery, null, Str::limit($e->getMessage(), 200));
        }

        if ($this->attempts() < $this->tries && $delivery->attempts < $delivery->max_attempts && ! app()->runningUnitTests()) {
            $delay = $this->backoff[$this->attempts() - 1] ?? 15;
            $delivery->update(['next_retry_at' => now()->addSeconds($delay)]);
            $this->release($delay);
        }
    }

    private function markDelivered(WebhookDelivery $delivery, int $status): void
    {
        $delivery->update([
            'status' => 'delivered',
            'http_status' => $status,
            'last_error' => null,
            'next_retry_at' => null,
            'delivered_at' => now(),
        ]);

        ActivityLog::record(
            $delivery->workspace,
            'webhook.delivered',
            "Webhook {$delivery->event_type} delivered (HTTP {$status}) on attempt #{$delivery->attempts}.",
            $delivery
        );
    }

    private function markFailed(WebhookDelivery $delivery, ?int $status, string $error): void
    {
        $delivery->update([
            'status' => 'failed',
            'http_status' => $status,
            'last_error' => $error,
        ]);

        ActivityLog::record(
            $delivery->workspace,
            'webhook.failed',
            "Webhook {$delivery->event_type} failed (attempt #{$delivery->attempts}): {$error}",
            $delivery
        );
    }
}
