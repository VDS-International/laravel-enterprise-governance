<?php

namespace Vds\LaravelEnterpriseGovernance\Deployment;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use InvalidArgumentException;
use Vds\LaravelEnterpriseGovernance\Audit\AuditLogger;
use Vds\LaravelEnterpriseGovernance\Contracts\DeploymentPolicy;
use Vds\LaravelEnterpriseGovernance\Deployment\Events\DeploymentDenied;
use Vds\LaravelEnterpriseGovernance\Deployment\Events\DeploymentReviewed;
use Vds\LaravelEnterpriseGovernance\GovernanceDecision;

final readonly class DeploymentGovernance
{
    public function __construct(
        private Container $container,
        private ConfigRepository $config,
        private AuditLogger $auditLogger,
        private Dispatcher $events,
    ) {}

    public function review(DeploymentManifest|array $manifest): GovernanceDecision
    {
        $manifest = $manifest instanceof DeploymentManifest
            ? $manifest
            : DeploymentManifest::fromArray($manifest);

        if (! $this->config->get('enterprise-governance.enabled', true)) {
            $decision = GovernanceDecision::allow(metadata: ['reason' => 'governance_disabled']);
            $this->events->dispatch(new DeploymentReviewed($manifest, $decision));

            return $decision;
        }

        $policyResults = [];

        foreach ($this->config->get('enterprise-governance.deployment.policies', []) as $policyClass) {
            $policy = is_string($policyClass)
                ? $this->container->make($policyClass)
                : $policyClass;

            if (! $policy instanceof DeploymentPolicy) {
                throw new InvalidArgumentException(sprintf(
                    'Deployment policy [%s] must implement %s.',
                    is_object($policy) ? $policy::class : get_debug_type($policy),
                    DeploymentPolicy::class,
                ));
            }

            $policyResults[] = $policy->evaluate($manifest);
        }

        $decision = GovernanceDecision::fromPolicyResults($policyResults);
        $auditId = $this->auditLogger->recordDeploymentReview($manifest, $decision);

        if ($auditId !== null) {
            $decision = $decision->withAuditId($auditId);
        }

        $this->events->dispatch(new DeploymentReviewed($manifest, $decision));

        if ($decision->denied()) {
            $this->events->dispatch(new DeploymentDenied($manifest, $decision));
        }

        return $decision;
    }

    public function assertAllowed(DeploymentManifest|array $manifest): GovernanceDecision
    {
        return $this->review($manifest)->throwIfDenied();
    }
}
