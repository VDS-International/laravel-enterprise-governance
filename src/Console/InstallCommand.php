<?php

namespace Vds\LaravelEnterpriseGovernance\Console;

use Illuminate\Console\Command;

final class InstallCommand extends Command
{
    protected $signature = 'enterprise-governance:install {--force : Overwrite existing published files}';

    protected $description = 'Publish Laravel Enterprise Governance configuration and audit migration.';

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        $this->call('vendor:publish', [
            '--tag' => 'enterprise-governance-config',
            '--force' => $force,
        ]);

        $this->call('vendor:publish', [
            '--tag' => 'enterprise-governance-migrations',
            '--force' => $force,
        ]);

        $this->components->info('Laravel Enterprise Governance installed.');

        return self::SUCCESS;
    }
}
