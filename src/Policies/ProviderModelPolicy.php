<?php

namespace Vds\LaravelEnterpriseGovernance\Policies;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Vds\LaravelEnterpriseGovernance\AIRequest;
use Vds\LaravelEnterpriseGovernance\Contracts\AIReviewPolicy;
use Vds\LaravelEnterpriseGovernance\PolicyResult;

final readonly class ProviderModelPolicy implements AIReviewPolicy
{
    public function __construct(private ConfigRepository $config) {}

    public function evaluate(AIRequest $request): PolicyResult
    {
        $allowedProviders = $this->config->get('enterprise-governance.ai.allowed_providers', []);

        if ($allowedProviders !== [] && ! in_array($request->provider, $allowedProviders, true)) {
            return PolicyResult::deny(
                'provider.not_allowed',
                "AI provider [{$request->provider}] is not in the allowed providers list.",
                ['provider' => $request->provider],
            );
        }

        $allowedModels = $this->modelsForProvider($request->provider);

        if ($allowedModels !== [] && ! in_array($request->model, $allowedModels, true)) {
            return PolicyResult::deny(
                'model.not_allowed',
                "AI model [{$request->model}] is not in the allowed models list for provider [{$request->provider}].",
                ['provider' => $request->provider, 'model' => $request->model],
            );
        }

        return PolicyResult::allow('provider_model.allowed');
    }

    private function modelsForProvider(string $provider): array
    {
        $configured = $this->config->get('enterprise-governance.ai.allowed_models', []);

        if ($configured === []) {
            return [];
        }

        if ($this->isList($configured)) {
            return $configured;
        }

        return is_array($configured[$provider] ?? null)
            ? $configured[$provider]
            : [];
    }

    private function isList(array $items): bool
    {
        return array_keys($items) === range(0, count($items) - 1);
    }
}
