<?php

namespace Vds\LaravelEnterpriseGovernance\Deployment\Policies;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Vds\LaravelEnterpriseGovernance\Contracts\DeploymentPolicy;
use Vds\LaravelEnterpriseGovernance\Deployment\DeploymentManifest;
use Vds\LaravelEnterpriseGovernance\PolicyResult;

final readonly class RequiredApprovalsPolicy implements DeploymentPolicy
{
    public function __construct(private ConfigRepository $config) {}

    public function evaluate(DeploymentManifest $manifest): PolicyResult
    {
        if (! $this->isProtectedEnvironment($manifest->environment)) {
            return PolicyResult::allow('deployment.approvals.not_required');
        }

        $required = (int) $this->config->get('enterprise-governance.deployment.required_approvals', 1);
        $actual = $manifest->approvalCount();

        if ($actual >= $required) {
            return PolicyResult::allow('deployment.approvals.satisfied', metadata: [
                'required' => $required,
                'actual' => $actual,
            ]);
        }

        return PolicyResult::deny(
            'deployment.approvals.missing',
            "Deployment to [{$manifest->environment}] requires {$required} approval(s); {$actual} provided.",
            ['required' => $required, 'actual' => $actual],
        );
    }

    private function isProtectedEnvironment(string $environment): bool
    {
        return in_array(
            $environment,
            $this->config->get('enterprise-governance.deployment.protected_environments', []),
            true,
        );
    }
}
