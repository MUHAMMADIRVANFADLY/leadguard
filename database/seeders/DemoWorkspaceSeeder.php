<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\WebhookDelivery;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoWorkspaceSeeder extends Seeder
{
    public function run(): void
    {
        $apex = Workspace::updateOrCreate(
            ['slug' => 'apex-b2b'],
            [
                'name' => 'Apex Digital & Home Services',
                'tagline' => 'B2B Automation, Web Systems & Service Operations (Global USD Demo)',
                'locale' => 'en',
                'currency' => 'USD',
                'booking_url' => 'https://cal.com/leadguard-demo/15min',
                'outbound_webhook_url' => 'demo://sink/ok',
                'webhook_secret' => 'lg_demo_secret_apex_2026',
                'is_default' => true,
                'service_catalog_json' => [
                    ['name' => 'Speed-to-Lead & CRM Pipeline', 'base_price' => 1500, 'unit' => 'project'],
                    ['name' => 'WooCommerce Order Sync Middleware', 'base_price' => 1200, 'unit' => 'project'],
                    ['name' => 'Automated Invoice Chaser Setup', 'base_price' => 950, 'unit' => 'project'],
                    ['name' => 'Monthly Reliability Retainer', 'base_price' => 300, 'unit' => 'month'],
                ],
            ]
        );

        $utama = Workspace::updateOrCreate(
            ['slug' => 'utama-powder-coating'],
            [
                'name' => 'Utama Powder Coating — Serpong',
                'tagline' => 'Studi Kasus UMKM Nyata: Restorasi & Finishing Logam (ID/IDR)',
                'locale' => 'id',
                'currency' => 'IDR',
                'booking_url' => 'https://wa.me/6289638224696',
                'outbound_webhook_url' => 'demo://sink/ok',
                'webhook_secret' => 'lg_demo_secret_utama_2026',
                'is_default' => false,
                'service_catalog_json' => [
                    ['name' => 'Repaint Velg Motor (Powder Coating)', 'base_price' => 300000, 'unit' => 'set'],
                    ['name' => 'Vapor Blasting Blok Mesin', 'base_price' => 250000, 'unit' => 'unit'],
                    ['name' => 'Sandblasting & Coating Rangka Motor', 'base_price' => 450000, 'unit' => 'unit'],
                    ['name' => 'Anodize / Zinc Plating Part', 'base_price' => 200000, 'unit' => 'paket'],
                ],
            ]
        );

        if ($apex->leads()->count() === 0) {
            $this->seedApexData($apex);
        }

        if ($utama->leads()->count() === 0) {
            $this->seedUtamaData($utama);
        }
    }

    private function seedApexData(Workspace $apex): void
    {
        $lead1 = Lead::create([
            'workspace_id' => $apex->id,
            'name' => 'Daniel Carter',
            'email' => 'daniel@northstarhvac.example',
            'phone' => '+1-503-555-0142',
            'company' => 'NorthStar HVAC & Plumbing',
            'service_type' => 'Speed-to-Lead & CRM Pipeline',
            'message' => 'We run Google Local Ads and lose inquiries when techs are in the field. Need urgent <60s SMS/email auto-response + CRM sync.',
            'source' => 'webhook',
            'urgency' => 'high',
            'estimated_value' => 1500,
            'ai_summary' => 'High-priority HVAC contractor losing paid ad leads due to slow manual follow-up.',
            'suggested_reply' => 'Hi Daniel, thanks for reaching out to Apex Digital & Home Services! We reviewed your request for Speed-to-Lead & CRM Pipeline (~$1,500). Grab a quick slot here: https://cal.com/leadguard-demo/15min',
            'triage_provider' => 'rule_fallback',
            'status' => 'won',
            'response_latency_ms' => 420,
            'responded_at' => now()->subDays(12),
        ]);

        $lead2 = Lead::create([
            'workspace_id' => $apex->id,
            'name' => 'Sarah Jenkins',
            'email' => 'sarah@brightlinecreative.example',
            'phone' => '+1-415-555-0198',
            'company' => 'Brightline Creative Agency',
            'service_type' => 'Automated Invoice Chaser Setup',
            'message' => 'Our retainers are averaging 40 days overdue. Need automated reminders with a pause button when clients question line items.',
            'source' => 'web_form',
            'urgency' => 'high',
            'estimated_value' => 950,
            'ai_summary' => 'High-priority agency dealing with 40-day DSO and manual invoice follow-ups.',
            'suggested_reply' => 'Hi Sarah, thanks for reaching out! We can set up automated overdue chasing with instant dispute-pause protection (~$950). Book a 15-min review: https://cal.com/leadguard-demo/15min',
            'triage_provider' => 'rule_fallback',
            'status' => 'quoted',
            'response_latency_ms' => 380,
            'responded_at' => now()->subDays(5),
        ]);

        $lead3 = Lead::create([
            'workspace_id' => $apex->id,
            'name' => 'Marcus Reed',
            'email' => 'marcus@oakridgegoods.example',
            'phone' => '+1-312-555-0177',
            'company' => 'Oakridge Goods (WooCommerce)',
            'service_type' => 'WooCommerce Order Sync Middleware',
            'message' => 'Order webhooks occasionally drop during traffic spikes across 2 stores. Looking for retry queue + failure alerts.',
            'source' => 'webhook',
            'urgency' => 'medium',
            'estimated_value' => 1620,
            'ai_summary' => 'Multi-store WooCommerce operator needing reliable PHP/webhook middleware with retry queue.',
            'suggested_reply' => 'Hi Marcus, we specialize in bulletproof WooCommerce webhook middleware with retry queues (~$1,620). Book a slot: https://cal.com/leadguard-demo/15min',
            'triage_provider' => 'rule_fallback',
            'status' => 'quoted',
            'response_latency_ms' => 510,
            'responded_at' => now()->subDays(3),
        ]);

        $inv1 = Invoice::create([
            'workspace_id' => $apex->id,
            'lead_id' => $lead1->id,
            'invoice_number' => 'INV-APX-1001',
            'title' => 'Speed-to-Lead & CRM Pipeline Implementation',
            'amount' => 1500,
            'status' => 'paid',
            'due_date' => now()->subDays(6)->toDateString(),
            'reminder_paused' => true,
            'last_reminded_at' => now()->subDays(8),
            'reminder_count' => 1,
            'payment_token' => Str::random(32),
            'paid_at' => now()->subDays(5),
        ]);

        $inv2 = Invoice::create([
            'workspace_id' => $apex->id,
            'lead_id' => $lead2->id,
            'invoice_number' => 'INV-APX-1002',
            'title' => 'Invoice Chaser Deposit (50%)',
            'amount' => 475,
            'status' => 'overdue',
            'due_date' => now()->subDays(4)->toDateString(),
            'reminder_paused' => false,
            'last_reminded_at' => now()->subDays(2),
            'reminder_count' => 1,
            'payment_token' => Str::random(32),
        ]);

        $inv3 = Invoice::create([
            'workspace_id' => $apex->id,
            'lead_id' => $lead3->id,
            'invoice_number' => 'INV-APX-1003',
            'title' => 'WooCommerce Sync Middleware Phase 1',
            'amount' => 1200,
            'status' => 'disputed',
            'due_date' => now()->subDays(2)->toDateString(),
            'reminder_paused' => true,
            'pause_reason' => 'Client replied asking to confirm multi-store staging credentials on line item 2.',
            'last_reminded_at' => now()->subDays(3),
            'reminder_count' => 1,
            'payment_token' => Str::random(32),
        ]);

        WebhookDelivery::create([
            'workspace_id' => $apex->id,
            'direction' => 'outbound',
            'event_type' => 'lead.responded',
            'target_url' => 'demo://sink/ok',
            'payload_json' => ['lead_id' => $lead1->id, 'urgency' => 'high', 'latency_ms' => 420],
            'http_status' => 200,
            'attempts' => 1,
            'max_attempts' => 3,
            'status' => 'delivered',
            'delivered_at' => now()->subDays(12),
        ]);

        WebhookDelivery::create([
            'workspace_id' => $apex->id,
            'direction' => 'outbound',
            'event_type' => 'invoice.reminder_sent',
            'target_url' => 'demo://sink/fail',
            'payload_json' => ['invoice_number' => $inv2->invoice_number, 'amount' => 475],
            'http_status' => 500,
            'attempts' => 3,
            'max_attempts' => 3,
            'status' => 'failed',
            'last_error' => 'Simulated downstream 500 Internal Server Error (click Replay after switching sink to OK)',
        ]);

        ActivityLog::record($apex, 'invoice.paid', "Invoice {$inv1->invoice_number} ($1,500) paid by NorthStar HVAC.", $inv1);
        ActivityLog::record($apex, 'invoice.dispute_paused', "Auto-chasing paused on {$inv3->invoice_number} after client question.", $inv3);
    }

    private function seedUtamaData(Workspace $utama): void
    {
        $lead1 = Lead::create([
            'workspace_id' => $utama->id,
            'name' => 'Rizky Pratama',
            'email' => null,
            'phone' => '0812-8890-4411',
            'company' => 'Pribadi (NMax 155)',
            'service_type' => 'Repaint Velg Motor (Powder Coating)',
            'message' => 'Bang mau powder coating velg NMax depan belakang warna bronze matte, bisa selesai kapan ya?',
            'source' => 'web_form',
            'urgency' => 'high',
            'estimated_value' => 300000,
            'ai_summary' => 'Prospek HIGH via Form membutuhkan Repaint Velg Motor (Powder Coating). Estimasi Rp 300.000.',
            'suggested_reply' => 'Halo Rizky Pratama, terima kasih sudah menghubungi Utama Powder Coating — Serpong! Untuk Repaint Velg Motor (Powder Coating), estimasi awal Rp 300.000/set (pengerjaan 2-3 hari kerja). Silakan kirim foto velg via https://wa.me/6289638224696 agar langsung kami jadwalkan.',
            'triage_provider' => 'rule_fallback',
            'status' => 'won',
            'response_latency_ms' => 390,
            'responded_at' => now()->subDays(4),
        ]);

        $lead2 = Lead::create([
            'workspace_id' => $utama->id,
            'name' => 'Bengkel Jaya Motor BSD',
            'email' => null,
            'phone' => '0813-7712-9004',
            'company' => 'Bengkel Rekanan BSD',
            'service_type' => 'Vapor Blasting Blok Mesin',
            'message' => 'Ada 3 blok mesin motor tua perlu vapor blasting segera minggu ini untuk proyek restorasi.',
            'source' => 'webhook',
            'urgency' => 'high',
            'estimated_value' => 750000,
            'ai_summary' => 'Order B2B bengkel rekanan (3 unit blok mesin vapor blasting) butuh jadwal minggu ini.',
            'suggested_reply' => 'Halo Bengkel Jaya Motor BSD, terima kasih sudah menghubungi Utama Powder Coating! Untuk 3 blok mesin vapor blasting estimasi Rp 750.000. Kirim foto part lewat WA https://wa.me/6289638224696 untuk slot prioritas.',
            'triage_provider' => 'rule_fallback',
            'status' => 'quoted',
            'response_latency_ms' => 450,
            'responded_at' => now()->subDays(2),
        ]);

        $inv1 = Invoice::create([
            'workspace_id' => $utama->id,
            'lead_id' => $lead1->id,
            'invoice_number' => 'INV-UPC-2001',
            'title' => 'Powder Coating Velg NMax (Bronze Matte)',
            'amount' => 300000,
            'status' => 'paid',
            'due_date' => now()->subDays(1)->toDateString(),
            'reminder_paused' => true,
            'last_reminded_at' => now()->subDays(1),
            'reminder_count' => 1,
            'payment_token' => Str::random(32),
            'paid_at' => now()->subDays(1),
        ]);

        $inv2 = Invoice::create([
            'workspace_id' => $utama->id,
            'lead_id' => $lead2->id,
            'invoice_number' => 'INV-UPC-2002',
            'title' => 'DP Vapor Blasting 3 Blok Mesin (Jaya Motor)',
            'amount' => 375000,
            'status' => 'overdue',
            'due_date' => now()->subDays(2)->toDateString(),
            'reminder_paused' => false,
            'last_reminded_at' => now()->subDays(1),
            'reminder_count' => 1,
            'payment_token' => Str::random(32),
        ]);

        ActivityLog::record($utama, 'invoice.paid', "Order {$inv1->invoice_number} (Rp 300.000) lunas. Siap kirim link Google Review Maps ke pelanggan.", $inv1);
    }
}
