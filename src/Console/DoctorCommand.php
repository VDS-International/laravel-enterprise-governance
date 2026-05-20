<?php

namespace Vds\LaravelEnterpriseGovernance\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class DoctorCommand extends Command
{
    protected $signature = 'enterprise-governance:doctor';

    protected $description = 'Inspect Enterprise Governance configuration and operational readiness.';

    public function handle(): int
    {
        $this->components->info('Laravel Enterprise Governance');

        $this->line('Enabled: '.($this->enabled() ? 'yes' : 'no'));
        $this->line('Audit driver: '.config('enterprise-governance.audit.driver', 'log'));
        $this->line('Audit table: '.config('enterprise-governance.audit.table', 'enterprise_governance_audits'));
        $this->line('AI policies: '.count(config('enterprise-governance.ai.policies', [])));
        $this->line('Deployment policies: '.count(config('enterprise-governance.deployment.policies', [])));

        if (config('enterprise-governance.audit.driver') === 'database') {
            $this->line('Audit table exists: '.($this->auditTableExists() ? 'yes' : 'no'));
        }

        return self::SUCCESS;
    }

    private function enabled(): bool
    {
        return (bool) config('enterprise-governance.enabled', true);
    }

    private function auditTableExists(): bool
    {
        try {
            return Schema::connection(config('enterprise-governance.audit.connection'))
                ->hasTable(config('enterprise-governance.audit.table', 'enterprise_governance_audits'));
        } catch (Throwable) {
            return false;
        }
    }
}
