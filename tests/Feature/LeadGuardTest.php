<?php

namespace Tests\Feature;

use App\Jobs\ProcessInboundLeadJob;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\WebhookDelivery;
use App\Models\Workspace;
use App\Services\InvoiceChaserService;
use App\Services\WebhookDispatcherService;
use Database\Seeders\DemoWorkspaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class LeadGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoWorkspaceSeeder::class);
    }

    public function test_dashboard_renders_both_global_usd_and_utama_idr_presets(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Apex Digital & Home Services')
            ->assertSee('INV-APX-1002');

        $this->get('/?workspace=utama-powder-coating')
            ->assertOk()
            ->assertSee('Utama Powder Coating')
            ->assertSee('INV-UPC-2001');
    }

    public function test_inbound_webhook_validates_hmac_and_triages_lead_with_fallback(): void
    {
        $workspace = Workspace::where('slug', 'apex-b2b')->firstOrFail();

        $payload = [
            'workspace' => 'apex-b2b',
            'name' => 'Jordan Blake',
            'email' => 'jordan@example.com',
            'service_type' => 'Speed-to-Lead & CRM Pipeline',
            'message' => 'Urgent request: we need instant lead response across 3 workflows today.',
        ];

        $signature = WebhookDispatcherService::signPayload($payload, $workspace->webhook_secret);

        $response = $this->withHeaders([
            'X-LeadGuard-Signature' => $signature,
            'X-Require-Signature' => 'true',
        ])->postJson('/api/webhooks/leads', $payload);

        $response->assertStatus(202)
            ->assertJsonPath('workspace', 'apex-b2b');

        $lead = Lead::findOrFail($response->json('lead_id'));
        $this->assertSame('qualified', $lead->status);
        $this->assertSame('high', $lead->urgency);
        $this->assertSame('rule_fallback', $lead->triage_provider);
        $this->assertNotNull($lead->suggested_reply);
        $this->assertGreaterThan(0, $lead->estimated_value);
    }

    public function test_inbound_webhook_rejects_invalid_hmac_signature(): void
    {
        $payload = [
            'workspace' => 'apex-b2b',
            'name' => 'Bad Actor',
            'service_type' => 'Speed-to-Lead & CRM Pipeline',
            'message' => 'Testing bad signature',
        ];

        $this->withHeaders([
            'X-LeadGuard-Signature' => 'invalid-signature',
        ])->postJson('/api/webhooks/leads', $payload)
            ->assertStatus(401);
    }

    public function test_ai_triage_uses_gemini_response_when_configured(): void
    {
        config([
            'services.leadguard_ai.provider' => 'gemini',
            'services.leadguard_ai.api_key' => 'test-gemini-key',
            'services.leadguard_ai.model' => 'gemini-2.5-flash',
            'services.leadguard_ai.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'urgency' => 'high',
                                'estimated_value' => 2400,
                                'ai_summary' => 'Urgent multi-store sync scope.',
                                'suggested_reply' => 'Hi Taylor, we can start today. Book here: https://cal.com/leadguard-demo/15min',
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $workspace = Workspace::where('slug', 'apex-b2b')->firstOrFail();
        $lead = Lead::create([
            'workspace_id' => $workspace->id,
            'name' => 'Taylor Swiftly',
            'service_type' => 'WooCommerce Order Sync Middleware',
            'message' => 'Need fast WooCommerce integration.',
            'source' => 'web_form',
            'status' => 'new',
        ]);

        ProcessInboundLeadJob::dispatchSync($lead->id);

        $lead->refresh();
        $this->assertSame('gemini', $lead->triage_provider);
        $this->assertSame(2400, $lead->estimated_value);
        $this->assertSame('Urgent multi-store sync scope.', $lead->ai_summary);
    }

    public function test_outbound_webhook_logs_failure_and_recovers_on_replay(): void
    {
        Http::fake([
            'hooks.example.test/*' => Http::sequence()
                ->push('Server Error', 500)
                ->push(['ok' => true], 200),
        ]);

        $workspace = Workspace::where('slug', 'apex-b2b')->firstOrFail();
        $workspace->update(['outbound_webhook_url' => 'https://hooks.example.test/lead']);

        /** @var WebhookDispatcherService $dispatcher */
        $dispatcher = app(WebhookDispatcherService::class);
        $delivery = $dispatcher->queueOutbound($workspace, 'lead.responded', ['lead_id' => 99]);

        $this->assertNotNull($delivery);
        $delivery->refresh();
        $this->assertSame('failed', $delivery->status);
        $this->assertSame(500, $delivery->http_status);
        $this->assertSame(1, $delivery->attempts);

        $replayed = $dispatcher->replay($delivery);
        $this->assertSame('delivered', $replayed->status);
        $this->assertSame(200, $replayed->http_status);
        $this->assertSame(2, $replayed->attempts);
    }

    public function test_invoice_chaser_reminds_overdue_and_skips_disputed_invoices(): void
    {
        Queue::fake();

        $workspace = Workspace::where('slug', 'apex-b2b')->firstOrFail();
        $overdueInvoice = Invoice::where('invoice_number', 'INV-APX-1002')->firstOrFail();
        $disputedInvoice = Invoice::where('invoice_number', 'INV-APX-1003')->firstOrFail();

        $initialOverdueCount = $overdueInvoice->reminder_count;
        $initialDisputedCount = $disputedInvoice->reminder_count;

        /** @var InvoiceChaserService $chaser */
        $chaser = app(InvoiceChaserService::class);
        $summary = $chaser->run($workspace, force: true);

        $overdueInvoice->refresh();
        $disputedInvoice->refresh();

        $this->assertSame(1, $summary['reminded']);
        $this->assertSame(1, $summary['skipped_paused']);
        $this->assertSame($initialOverdueCount + 1, $overdueInvoice->reminder_count);
        $this->assertSame($initialDisputedCount, $disputedInvoice->reminder_count);
    }

    public function test_public_payment_portal_allows_dispute_pause_and_settlement(): void
    {
        $invoice = Invoice::where('invoice_number', 'INV-APX-1002')->firstOrFail();

        $this->get("/pay/{$invoice->payment_token}")
            ->assertOk()
            ->assertSee($invoice->invoice_number);

        $this->post("/pay/{$invoice->payment_token}/dispute", [
            'reason' => 'Need PO number added to invoice.',
        ])->assertRedirect("/pay/{$invoice->payment_token}");

        $invoice->refresh();
        $this->assertSame('disputed', $invoice->status);
        $this->assertTrue($invoice->reminder_paused);

        $this->post("/pay/{$invoice->payment_token}/confirm")
            ->assertRedirect("/pay/{$invoice->payment_token}");

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertNotNull($invoice->paid_at);
    }
}
