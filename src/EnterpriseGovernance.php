<?php

namespace Vds\LaravelEnterpriseGovernance;

use Vds\LaravelEnterpriseGovernance\Audit\AuditEvent;
use Vds\LaravelEnterpriseGovernance\Audit\AuditLogger;
use Vds\LaravelEnterpriseGovernance\Deployment\DeploymentGovernance;
use Vds\LaravelEnterpriseGovernance\Deployment\DeploymentManifest;

final class EnterpriseGovernance
{
    public function __construct(
        private readonly AIReviewPipeline $aiReviewPipeline,
        private readonly DeploymentGovernance $deploymentGovernance,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function reviewAi(AIRequest|array $request): GovernanceDecision
    {
        return $this->aiReviewPipeline->review($request);
    }

    public function assertAiAllowed(AIRequest|array $request): GovernanceDecision
    {
        return $this->aiReviewPipeline->assertAllowed($request);
    }

    public function reviewDeployment(DeploymentManifest|array $manifest): GovernanceDecision
    {
        return $this->deploymentGovernance->review($manifest);
    }

    public function assertDeploymentAllowed(DeploymentManifest|array $manifest): GovernanceDecision
    {
        return $this->deploymentGovernance->assertAllowed($manifest);
    }

    public function audit(string $eventType, array $payload = []): string|int|null
    {
        return $this->auditLogger->record(new AuditEvent($eventType, $payload));
    }

    public function review(AIRequest|array $request): GovernanceDecision
    {
        return $this->reviewAi($request);
    }

    public function assertAllowed(AIRequest|array $request): GovernanceDecision
    {
        return $this->assertAiAllowed($request);
    }
}
