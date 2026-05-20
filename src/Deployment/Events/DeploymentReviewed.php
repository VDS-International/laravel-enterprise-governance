<?php

namespace Vds\LaravelEnterpriseGovernance\Deployment\Events;

use Vds\LaravelEnterpriseGovernance\Deployment\DeploymentManifest;
use Vds\LaravelEnterpriseGovernance\GovernanceDecision;

final readonly class DeploymentReviewed
{
    public function __construct(
        public DeploymentManifest $manifest,
        public GovernanceDecision $decision,
    ) {}
}
