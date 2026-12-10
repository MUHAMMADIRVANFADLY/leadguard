<?php

namespace App\Console\Commands;

use App\Models\Workspace;
use App\Services\InvoiceChaserService;
use Illuminate\Console\Command;

class RunInvoiceChaserCommand extends Command
{
    protected $signature = 'leadguard:chase-invoices {--workspace= : Workspace slug} {--force : Ignore same-day cooldown}';

    protected $description = 'Check due/overdue invoices and dispatch automated reminders while respecting dispute pauses.';

    public function handle(InvoiceChaserService $chaser): int
    {
        $slug = $this->option('workspace');
        $workspace = $slug ? Workspace::where('slug', $slug)->first() : null;

        if ($slug && ! $workspace) {
            $this->error("Workspace '{$slug}' not found.");

            return self::FAILURE;
        }

        $summary = $chaser->run($workspace, (bool) $this->option('force'));

        $this->info(sprintf(
            'Invoice chaser completed: reminded=%d, skipped_paused=%d, marked_overdue=%d',
            $summary['reminded'],
            $summary['skipped_paused'],
            $summary['marked_overdue']
        ));

        return self::SUCCESS;
    }
}
