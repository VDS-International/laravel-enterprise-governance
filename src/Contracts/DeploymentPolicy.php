<?php

namespace Vds\LaravelEnterpriseGovernance\Contracts;

use Vds\LaravelEnterpriseGovernance\Deployment\DeploymentManifest;
use Vds\LaravelEnterpriseGovernance\PolicyResult;

interface DeploymentPolicy
{
    public function evaluate(DeploymentManifest $manifest): PolicyResult;
}
