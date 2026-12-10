<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Workspace;
use Carbon\CarbonInterface;

class InvoiceChaserService
{
    public function __construct(private readonly WebhookDispatcherService $webhooks)
    {
    }

    /**
     * Evaluate due/overdue invoices and dispatch reminders while respecting dispute pauses.
     *
     * @return array{reminded: int, skipped_paused: int, marked_overdue: int}
     */
    public function run(?Workspace $workspace = null, bool $force = false, ?CarbonInterface $asOf = null): array
    {
        $now = $asOf ?? now();
        $query = Invoice::with(['workspace', 'lead'])
            ->whereIn('status', ['sent', 'overdue', 'disputed']);

        if ($workspace) {
            $query->where('workspace_id', $workspace->id);
        }

        $invoices = $query->get();
        $reminded = 0;
        $skippedPaused = 0;
        $markedOverdue = 0;

        foreach ($invoices as $invoice) {
            if ($invoice->due_date->lt($now->copy()->startOfDay()) && $invoice->status === 'sent') {
                $invoice->update(['status' => 'overdue']);
                $markedOverdue++;
            }

            if ($invoice->reminder_paused || $invoice->status === 'disputed') {
                $skippedPaused++;
                continue;
            }

            $daysUntilDue = (int) $now->copy()->startOfDay()->diffInDays($invoice->due_date->copy()->startOfDay(), false);
            $isReminderWindow = $daysUntilDue <= 3;

            if (! $isReminderWindow) {
                continue;
            }

            if (! $force && $invoice->last_reminded_at && $invoice->last_reminded_at->isSameDay($now)) {
                continue;
            }

            $invoice->update([
                'last_reminded_at' => $now,
                'reminder_count' => $invoice->reminder_count + 1,
            ]);

            $stage = $daysUntilDue < 0
                ? abs($daysUntilDue).'d overdue'
                : ($daysUntilDue === 0 ? 'due today' : "due in {$daysUntilDue}d");

            $formattedAmount = $invoice->workspace->formatMoney($invoice->amount);
            $payUrl = url("/pay/{$invoice->payment_token}");

            ActivityLog::record(
                $invoice->workspace,
                'invoice.reminder_sent',
                "Reminder #{$invoice->reminder_count} sent for {$invoice->invoice_number} ({$formattedAmount}, {$stage}). Payment link: {$payUrl}",
                $invoice,
                ['stage' => $stage, 'reminder_count' => $invoice->reminder_count]
            );

            $this->webhooks->queueOutbound($invoice->workspace, 'invoice.reminder_sent', [
                'event' => 'invoice.reminder_sent',
                'workspace' => $invoice->workspace->slug,
                'invoice_number' => $invoice->invoice_number,
                'lead_name' => $invoice->lead?->name,
                'amount' => $invoice->amount,
                'currency' => $invoice->workspace->currency,
                'stage' => $stage,
                'payment_url' => $payUrl,
            ]);

            $reminded++;
        }

        return [
            'reminded' => $reminded,
            'skipped_paused' => $skippedPaused,
            'marked_overdue' => $markedOverdue,
        ];
    }

    public function pauseForDispute(Invoice $invoice, string $reason): Invoice
    {
        $cleanReason = trim($reason) !== '' ? trim($reason) : 'Client flagged a billing question or dispute.';

        $invoice->update([
            'status' => 'disputed',
            'reminder_paused' => true,
            'pause_reason' => $cleanReason,
        ]);

        ActivityLog::record(
            $invoice->workspace,
            'invoice.dispute_paused',
            "Auto-chasing halted for {$invoice->invoice_number}: {$cleanReason}",
            $invoice
        );

        $this->webhooks->queueOutbound($invoice->workspace, 'invoice.disputed', [
            'event' => 'invoice.disputed',
            'workspace' => $invoice->workspace->slug,
            'invoice_number' => $invoice->invoice_number,
            'pause_reason' => $cleanReason,
        ]);

        return $invoice->fresh();
    }

    public function resumeReminders(Invoice $invoice): Invoice
    {
        $newStatus = $invoice->due_date->isPast() ? 'overdue' : 'sent';

        $invoice->update([
            'status' => $newStatus,
            'reminder_paused' => false,
            'pause_reason' => null,
        ]);

        ActivityLog::record(
            $invoice->workspace,
            'invoice.resumed',
            "Auto-chasing resumed for {$invoice->invoice_number} (status: {$newStatus}).",
            $invoice
        );

        return $invoice->fresh();
    }

    public function markPaid(Invoice $invoice): Invoice
    {
        $invoice->update([
            'status' => 'paid',
            'reminder_paused' => true,
            'pause_reason' => null,
            'paid_at' => now(),
        ]);

        if ($invoice->lead && $invoice->lead->status !== 'won') {
            $invoice->lead->update(['status' => 'won']);
        }

        $formattedAmount = $invoice->workspace->formatMoney($invoice->amount);

        ActivityLog::record(
            $invoice->workspace,
            'invoice.paid',
            "Invoice {$invoice->invoice_number} ({$formattedAmount}) marked paid. Google Review / onboarding trigger ready.",
            $invoice
        );

        $this->webhooks->queueOutbound($invoice->workspace, 'invoice.paid', [
            'event' => 'invoice.paid',
            'workspace' => $invoice->workspace->slug,
            'invoice_number' => $invoice->invoice_number,
            'amount' => $invoice->amount,
            'currency' => $invoice->workspace->currency,
            'paid_at' => $invoice->paid_at?->toIso8601String(),
        ]);

        return $invoice->fresh();
    }
}
