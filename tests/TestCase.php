<?php

namespace Vds\LaravelEnterpriseGovernance\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Vds\LaravelEnterpriseGovernance\EnterpriseGovernanceServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            EnterpriseGovernanceServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('enterprise-governance.audit.enabled', false);
    }
}
