<?php

namespace Vds\LaravelEnterpriseGovernance\Policies;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Vds\LaravelEnterpriseGovernance\AIRequest;
use Vds\LaravelEnterpriseGovernance\Contracts\AIReviewPolicy;
use Vds\LaravelEnterpriseGovernance\PolicyResult;

final readonly class BlockedPatternPolicy implements AIReviewPolicy
{
    public function __construct(private ConfigRepository $config) {}

    public function evaluate(AIRequest $request): PolicyResult
    {
        $content = $request->content();

        foreach ($this->config->get('enterprise-governance.ai.blocked_patterns', []) as $name => $pattern) {
            if (! is_string($pattern) || $pattern === '') {
                continue;
            }

            if (@preg_match($pattern, $content) === 1) {
                return PolicyResult::deny(
                    'blocked_pattern.'.$name,
                    "AI request matched blocked governance pattern [{$name}].",
                    ['pattern' => (string) $name],
                );
            }
        }

        return PolicyResult::allow('blocked_patterns.clear');
    }
}
