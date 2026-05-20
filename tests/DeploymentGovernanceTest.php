<?php

namespace Vds\LaravelEnterpriseGovernance\Tests;

use Vds\LaravelEnterpriseGovernance\EnterpriseGovernance;
use Vds\LaravelEnterpriseGovernance\Exceptions\GovernanceException;

final class DeploymentGovernanceTest extends TestCase
{
    public function test_it_denies_production_deployments_without_required_approvals(): void
    {
        $decision = $this->app->make(EnterpriseGovernance::class)->reviewDeployment([
            'environment' => 'production',
            'version' => 'v1.2.3',
            'changes' => ['app/Http/Controllers/CheckoutController.php'],
        ]);

        $this->assertTrue($decision->denied());
        $this->assertSame('deployment.approvals.missing', $decision->reasons[0]['code']);
    }

    public function test_it_allows_reviewed_production_deployments(): void
    {
        $decision = $this->app->make(EnterpriseGovernance::class)->reviewDeployment([
            'environment' => 'production',
            'version' => 'v1.2.3',
            'changes' => ['app/Http/Controllers/CheckoutController.php'],
            'approvals' => ['cto'],
        ]);

        $this->assertTrue($decision->allowed());
    }

    public function test_it_denies_blocked_deployment_paths(): void
    {
        $decision = $this->app->make(EnterpriseGovernance::class)->reviewDeployment([
            'environment' => 'production',
            'version' => 'v1.2.3',
            'changes' => ['.env'],
            'approvals' => ['cto'],
        ]);

        $this->assertTrue($decision->denied());
        $this->assertSame('deployment.blocked_path', $decision->reasons[0]['code']);
    }

    public function test_it_denies_deployments_outside_change_windows(): void
    {
        config()->set('enterprise-governance.deployment.change_windows.production', [
            [
                'days' => ['Mon'],
                'start' => '09:00',
                'end' => '10:00',
                'timezone' => 'UTC',
            ],
        ]);

        $decision = $this->app->make(EnterpriseGovernance::class)->reviewDeployment([
            'environment' => 'production',
            'version' => 'v1.2.3',
            'changes' => ['app/Services/Billing.php'],
            'approvals' => ['cto'],
            'scheduled_at' => '2026-05-20T12:00:00+00:00',
        ]);

        $this->assertTrue($decision->denied());
        $this->assertSame('deployment.change_window.closed', $decision->reasons[0]['code']);
    }

    public function test_it_requires_migration_review_metadata_for_database_changes(): void
    {
        $decision = $this->app->make(EnterpriseGovernance::class)->reviewDeployment([
            'environment' => 'production',
            'version' => 'v1.2.3',
            'changes' => ['database/migrations/2026_05_20_000000_add_orders_table.php'],
            'approvals' => ['cto'],
        ]);

        $this->assertTrue($decision->denied());
        $this->assertSame('deployment.migration_review.missing', $decision->reasons[0]['code']);
    }

    public function test_assert_deployment_allowed_throws_when_denied(): void
    {
        $this->expectException(GovernanceException::class);

        $this->app->make(EnterpriseGovernance::class)->assertDeploymentAllowed([
            'environment' => 'production',
            'version' => 'v1.2.3',
            'changes' => ['.env'],
            'approvals' => ['cto'],
        ]);
    }
}
