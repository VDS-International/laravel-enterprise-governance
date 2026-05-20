<?php

namespace Vds\LaravelEnterpriseGovernance\Deployment\Policies;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Vds\LaravelEnterpriseGovernance\Contracts\DeploymentPolicy;
use Vds\LaravelEnterpriseGovernance\Deployment\DeploymentManifest;
use Vds\LaravelEnterpriseGovernance\PolicyResult;

final readonly class ChangeWindowPolicy implements DeploymentPolicy
{
    public function __construct(private ConfigRepository $config) {}

    public function evaluate(DeploymentManifest $manifest): PolicyResult
    {
        $windows = $this->config->get("enterprise-governance.deployment.change_windows.{$manifest->environment}", []);

        if ($windows === []) {
            return PolicyResult::allow('deployment.change_window.not_configured');
        }

        foreach ($windows as $window) {
            if (! is_array($window)) {
                continue;
            }

            $timezone = (string) ($window['timezone'] ?? config('app.timezone', 'UTC'));
            $scheduledAt = $manifest->scheduledAt === null
                ? CarbonImmutable::now($timezone)
                : CarbonImmutable::parse($manifest->scheduledAt, $timezone);

            if ($this->withinWindow($scheduledAt, $window)) {
                return PolicyResult::allow('deployment.change_window.open', metadata: [
                    'scheduled_at' => $scheduledAt->toIso8601String(),
                ]);
            }
        }

        return PolicyResult::deny(
            'deployment.change_window.closed',
            "Deployment to [{$manifest->environment}] is outside the configured change window.",
            ['scheduled_at' => $manifest->scheduledAt],
        );
    }

    private function withinWindow(CarbonImmutable $scheduledAt, array $window): bool
    {
        $days = $window['days'] ?? [];

        if (is_array($days) && $days !== [] && ! in_array($scheduledAt->format('D'), $days, true)) {
            return false;
        }

        $start = (string) ($window['start'] ?? '00:00');
        $end = (string) ($window['end'] ?? '23:59');
        $time = $scheduledAt->format('H:i');

        return $time >= $start && $time <= $end;
    }
}
