<?php

namespace Vds\LaravelEnterpriseGovernance\Deployment\Policies;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Support\Str;
use Vds\LaravelEnterpriseGovernance\Contracts\DeploymentPolicy;
use Vds\LaravelEnterpriseGovernance\Deployment\DeploymentManifest;
use Vds\LaravelEnterpriseGovernance\PolicyResult;

final readonly class MigrationReviewPolicy implements DeploymentPolicy
{
    public function __construct(private ConfigRepository $config) {}

    public function evaluate(DeploymentManifest $manifest): PolicyResult
    {
        if (! $this->config->get('enterprise-governance.deployment.migration_review_required', true)) {
            return PolicyResult::allow('deployment.migration_review.not_required');
        }

        $migrationPaths = $this->config->get('enterprise-governance.deployment.migration_paths', []);
        $changedMigration = $this->firstMatchingPath($manifest->changedPaths(), $migrationPaths);

        if ($changedMigration === null) {
            return PolicyResult::allow('deployment.migration_review.no_migrations');
        }

        if (($manifest->metadata['migration_reviewed'] ?? false) === true) {
            return PolicyResult::allow('deployment.migration_review.satisfied', metadata: [
                'path' => $changedMigration,
            ]);
        }

        return PolicyResult::deny(
            'deployment.migration_review.missing',
            'Deployment includes database migrations without migration_reviewed metadata.',
            ['path' => $changedMigration],
        );
    }

    private function firstMatchingPath(array $paths, array $patterns): ?string
    {
        foreach ($paths as $path) {
            foreach ($patterns as $pattern) {
                if (is_string($pattern) && Str::is($pattern, $path)) {
                    return $path;
                }
            }
        }

        return null;
    }
}
