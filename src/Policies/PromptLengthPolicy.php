<?php

namespace Vds\LaravelEnterpriseGovernance\Policies;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Vds\LaravelEnterpriseGovernance\AIRequest;
use Vds\LaravelEnterpriseGovernance\Contracts\AIReviewPolicy;
use Vds\LaravelEnterpriseGovernance\PolicyResult;

final readonly class PromptLengthPolicy implements AIReviewPolicy
{
    public function __construct(private ConfigRepository $config) {}

    public function evaluate(AIRequest $request): PolicyResult
    {
        $limit = $this->config->get('enterprise-governance.ai.limits.max_prompt_characters');

        if ($limit === null || $limit === '') {
            return PolicyResult::allow('prompt_length.unlimited');
        }

        $limit = (int) $limit;
        $length = mb_strlen($request->content());

        if ($length <= $limit) {
            return PolicyResult::allow('prompt_length.allowed', metadata: [
                'length' => $length,
                'limit' => $limit,
            ]);
        }

        return PolicyResult::deny(
            'prompt_length.exceeded',
            "Prompt length of {$length} characters exceeds the configured limit of {$limit}.",
            ['length' => $length, 'limit' => $limit],
        );
    }
}
