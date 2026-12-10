<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessInboundLeadJob;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\WebhookDelivery;
use App\Models\Workspace;
use App\Services\InvoiceChaserService;
use App\Services\WebhookDispatcherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $workspaces = Workspace::orderByDesc('is_default')->orderBy('id')->get();
        $requestedSlug = $request->query('workspace', session('leadguard_workspace'));

        $workspace = $workspaces->firstWhere('slug', $requestedSlug)
            ?? $workspaces->firstWhere('is_default', true)
            ?? $workspaces->first();

        if (! $workspace) {
            Artisan::call('db:seed', ['--class' => 'DemoWorkspaceSeeder', '--force' => true]);
            $workspaces = Workspace::orderByDesc('is_default')->orderBy('id')->get();
            $workspace = $workspaces->first();
        }

        session(['leadguard_workspace' => $workspace->slug]);

        $leads = $workspace->leads()->latest()->take(20)->get();
        $invoices = $workspace->invoices()->with('lead')->latest()->take(20)->get();
        $webhooks = $workspace->webhookDeliveries()->latest()->take(15)->get();
        $activities = $workspace->activityLogs()->latest()->take(15)->get();

        $avgLatencyMs = (int) round((float) $workspace->leads()->whereNotNull('response_latency_ms')->avg('response_latency_ms'));
        $pipelineValue = (int) $workspace->leads()->whereNotIn('status', ['lost'])->sum('estimated_value');
        $paidRevenue = (int) $workspace->invoices()->where('status', 'paid')->sum('amount');
        $atRiskAr = (int) $workspace->invoices()->whereIn('status', ['sent', 'overdue', 'disputed'])->sum('amount');
        $failedWebhooks = $workspace->webhookDeliveries()->where('status', 'failed')->count();

        $activeTab = $request->query('tab', 'overview');
        if (! in_array($activeTab, ['overview', 'leads', 'invoices', 'webhooks', 'activity'], true)) {
            $activeTab = 'overview';
        }

        return view('dashboard', compact(
            'workspaces',
            'workspace',
            'leads',
            'invoices',
            'webhooks',
            'activities',
            'avgLatencyMs',
            'pipelineValue',
            'paidRevenue',
            'atRiskAr',
            'failedWebhooks',
            'activeTab'
        ));
    }

    public function submitLead(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'workspace_slug' => ['required', 'string', 'exists:workspaces,slug'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company' => ['nullable', 'string', 'max:120'],
            'service_type' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $workspace = Workspace::where('slug', $validated['workspace_slug'])->firstOrFail();

        $lead = Lead::create([
            'workspace_id' => $workspace->id,
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'company' => $validated['company'] ?? null,
            'service_type' => $validated['service_type'],
            'message' => $validated['message'],
            'source' => 'web_form',
            'status' => 'new',
        ]);

        // Run synchronously in interactive web demo so the visitor sees instant <1s triage output immediately.
        ProcessInboundLeadJob::dispatchSync($lead->id);

        return redirect()
            ->route('dashboard', ['workspace' => $workspace->slug, 'tab' => $request->input('tab', 'leads')])
            ->with('status', "Lead from {$lead->name} triaged and reply drafted in under 1 second.");
    }

    public function createInvoice(Request $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['nullable', 'integer', 'min:1'],
            'due_in_days' => ['required', 'integer', 'min:-30', 'max:60'],
        ]);

        $workspace = $lead->workspace;
        $amount = (int) ($validated['amount'] ?? ($lead->estimated_value > 0 ? $lead->estimated_value : 500));
        $dueDate = now()->addDays((int) $validated['due_in_days']);
        $isPastDue = $dueDate->lt(now()->startOfDay());

        $invoice = Invoice::create([
            'workspace_id' => $workspace->id,
            'lead_id' => $lead->id,
            'invoice_number' => 'INV-'.strtoupper(Str::random(3)).'-'.random_int(1000, 9999),
            'title' => "{$lead->service_type} ({$lead->name})",
            'amount' => $amount,
            'status' => $isPastDue ? 'overdue' : 'sent',
            'due_date' => $dueDate->toDateString(),
            'reminder_paused' => false,
            'payment_token' => Str::random(32),
        ]);

        $lead->update(['status' => 'quoted']);

        ActivityLog::record(
            $workspace,
            'invoice.created',
            "Created {$invoice->invoice_number} ({$workspace->formatMoney($amount)}, status: {$invoice->status}).",
            $invoice
        );

        return redirect()
            ->route('dashboard', ['workspace' => $workspace->slug, 'tab' => $request->input('tab', 'invoices')])
            ->with('status', "Invoice {$invoice->invoice_number} created.");
    }

    public function runChaser(Request $request, InvoiceChaserService $chaser): RedirectResponse
    {
        $workspace = Workspace::where('slug', $request->input('workspace_slug'))->firstOrFail();
        $summary = $chaser->run($workspace, force: true);

        return redirect()
            ->route('dashboard', ['workspace' => $workspace->slug, 'tab' => $request->input('tab', 'invoices')])
            ->with('status', "Invoice Chaser ran: {$summary['reminded']} reminder(s) sent, {$summary['skipped_paused']} paused/disputed safely skipped.");
    }

    public function toggleDispute(Request $request, Invoice $invoice, InvoiceChaserService $chaser): RedirectResponse
    {
        if ($invoice->reminder_paused || $invoice->status === 'disputed') {
            $chaser->resumeReminders($invoice);
            $msg = "Auto-chasing resumed for {$invoice->invoice_number}.";
        } else {
            $reason = (string) $request->input('reason', 'Manual pause: client requested clarification on scope/invoice.');
            $chaser->pauseForDispute($invoice, $reason);
            $msg = "Dispute Guard activated: auto-chasing halted for {$invoice->invoice_number}.";
        }

        return redirect()
            ->route('dashboard', ['workspace' => $invoice->workspace->slug, 'tab' => $request->input('tab', 'invoices')])
            ->with('status', $msg);
    }

    public function markPaid(Request $request, Invoice $invoice, InvoiceChaserService $chaser): RedirectResponse
    {
        $chaser->markPaid($invoice);

        return redirect()
            ->route('dashboard', ['workspace' => $invoice->workspace->slug, 'tab' => $request->input('tab', 'invoices')])
            ->with('status', "Invoice {$invoice->invoice_number} marked as paid.");
    }

    public function replayWebhook(Request $request, WebhookDelivery $delivery, WebhookDispatcherService $webhooks): RedirectResponse
    {
        if ($request->boolean('heal_demo_sink') && $delivery->target_url === 'demo://sink/fail') {
            $delivery->update(['target_url' => 'demo://sink/ok']);
        }

        $replayed = $webhooks->replay($delivery);

        return redirect()
            ->route('dashboard', ['workspace' => $delivery->workspace->slug, 'tab' => $request->input('tab', 'webhooks')])
            ->with('status', "Webhook #{$replayed->id} replayed (status: {$replayed->status}).");
    }

    public function updateWebhookSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'workspace_slug' => ['required', 'string', 'exists:workspaces,slug'],
            'outbound_webhook_url' => ['nullable', 'string', 'max:255'],
            'booking_url' => ['required', 'string', 'max:255'],
        ]);

        $workspace = Workspace::where('slug', $validated['workspace_slug'])->firstOrFail();
        $workspace->update([
            'outbound_webhook_url' => $validated['outbound_webhook_url'],
            'booking_url' => $validated['booking_url'],
        ]);

        ActivityLog::record(
            $workspace,
            'workspace.updated',
            "Updated outbound webhook sink to '{$workspace->outbound_webhook_url}'."
        );

        return redirect()
            ->route('dashboard', ['workspace' => $workspace->slug, 'tab' => $request->input('tab', 'webhooks')])
            ->with('status', 'Workspace integration settings saved.');
    }

    public function resetDemo(): RedirectResponse
    {
        Artisan::call('leadguard:reset-demo');

        return redirect()
            ->route('dashboard')
            ->with('status', 'All demo workspaces reset to clean default data.');
    }
}
