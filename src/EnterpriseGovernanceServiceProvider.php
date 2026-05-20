<?php

namespace Vds\LaravelEnterpriseGovernance;

use Illuminate\Support\ServiceProvider;
use Vds\LaravelEnterpriseGovernance\Audit\AuditLogger;
use Vds\LaravelEnterpriseGovernance\Console\DeploymentCheckCommand;
use Vds\LaravelEnterpriseGovernance\Console\DoctorCommand;
use Vds\LaravelEnterpriseGovernance\Console\InstallCommand;
use Vds\LaravelEnterpriseGovernance\Deployment\DeploymentGovernance;
use Vds\LaravelEnterpriseGovernance\Support\Redactor;

final class EnterpriseGovernanceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/enterprise-governance.php', 'enterprise-governance');

        $this->app->singleton(Redactor::class);
        $this->app->singleton(AuditLogger::class);
        $this->app->singleton(AIReviewPipeline::class);
        $this->app->singleton(DeploymentGovernance::class);
        $this->app->singleton(EnterpriseGovernance::class);
        $this->app->alias(EnterpriseGovernance::class, 'enterprise-governance');
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/enterprise-governance.php' => config_path('enterprise-governance.php'),
        ], 'enterprise-governance-config');

        $this->publishes([
            __DIR__.'/../database/migrations/create_enterprise_governance_audits_table.php.stub' => database_path('migrations/'.date('Y_m_d_His').'_create_enterprise_governance_audits_table.php'),
        ], 'enterprise-governance-migrations');

        $this->commands([
            DeploymentCheckCommand::class,
            DoctorCommand::class,
            InstallCommand::class,
        ]);
    }
}
