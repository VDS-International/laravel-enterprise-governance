<?php

namespace Vds\LaravelEnterpriseGovernance\Deployment\Policies;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Support\Str;
use Vds\LaravelEnterpriseGovernance\Contracts\DeploymentPolicy;
use Vds\LaravelEnterpriseGovernance\Deployment\DeploymentManifest;
use Vds\LaravelEnterpriseGovernance\PolicyResult;

final readonly class BlockedPathsPolicy implements DeploymentPolicy
{
    public function __construct(private ConfigRepository $config) {}

    public function evaluate(DeploymentManifest $manifest): PolicyResult
    {
        $blockedPatterns = $this->config->get('enterprise-governance.deployment.blocked_paths', []);

        foreach ($manifest->changedPaths() as $path) {
            foreach ($blockedPatterns as $pattern) {
                if (is_string($pattern) && Str::is($pattern, $path)) {
                    return PolicyResult::deny(
                        'deployment.blocked_path',
                        "Deployment changes protected path [{$path}].",
                        ['path' => $path, 'pattern' => $pattern],
                    );
                }
            }
        }

        return PolicyResult::allow('deployment.blocked_paths.clear');
    }
}
