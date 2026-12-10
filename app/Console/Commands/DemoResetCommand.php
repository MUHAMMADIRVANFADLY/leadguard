<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\WebhookDelivery;
use App\Models\Workspace;
use Database\Seeders\DemoWorkspaceSeeder;
use Illuminate\Console\Command;

class DemoResetCommand extends Command
{
    protected $signature = 'leadguard:reset-demo';

    protected $description = 'Reset LeadGuard demo workspaces to clean seeded data.';

    public function handle(): int
    {
        ActivityLog::query()->delete();
        WebhookDelivery::query()->delete();
        Invoice::query()->delete();
        Lead::query()->delete();
        Workspace::query()->delete();

        $this->call('db:seed', ['--class' => DemoWorkspaceSeeder::class, '--force' => true]);
        $this->info('LeadGuard demo data reset cleanly.');

        return self::SUCCESS;
    }
}
