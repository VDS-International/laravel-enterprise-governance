<?php

namespace Vds\LaravelEnterpriseGovernance\Console;

use Illuminate\Console\Command;
use Vds\LaravelEnterpriseGovernance\EnterpriseGovernance;

final class DeploymentCheckCommand extends Command
{
    protected $signature = 'enterprise-governance:deployment-check
        {--environment=production : Target deployment environment}
        {--version= : Release version, commit SHA, or deployment identifier}
        {--actor= : Actor initiating the deployment}
        {--changed=* : Changed path, repeatable}
        {--approval=* : Approver id, repeatable}
        {--scheduled-at= : ISO-8601 deployment time}
        {--migration-reviewed : Mark database migrations as reviewed}';

    protected $description = 'Review a deployment manifest against enterprise governance policy.';

    public function handle(EnterpriseGovernance $governance): int
    {
        $decision = $governance->reviewDeployment([
            'environment' => (string) $this->option('environment'),
            'version' => (string) ($this->option('version') ?: 'manual-check'),
            'actor_id' => $this->option('actor'),
            'changes' => $this->option('changed') ?: [],
            'approvals' => $this->option('approval') ?: [],
            'scheduled_at' => $this->option('scheduled-at'),
            'metadata' => [
                'migration_reviewed' => (bool) $this->option('migration-reviewed'),
                'source' => 'artisan',
            ],
        ]);

        if ($decision->allowed()) {
            $this->components->info('Deployment allowed by enterprise governance policy.');

            return self::SUCCESS;
        }

        $this->components->error('Deployment denied by enterprise governance policy.');

        foreach ($decision->messages() as $message) {
            $this->line("- {$message}");
        }

        return self::FAILURE;
    }
}
