<?php

namespace Vds\LaravelEnterpriseGovernance\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Vds\LaravelEnterpriseGovernance\EnterpriseGovernance;

final readonly class EnsureAiRequestAllowed
{
    public function __construct(private EnterpriseGovernance $governance) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $decision = $this->governance->review([
            'use_case' => $request->route()?->getName() ?? $request->path(),
            'provider' => $request->input('provider', config('enterprise-governance.ai.defaults.provider', 'unknown')),
            'model' => $request->input('model', config('enterprise-governance.ai.defaults.model', 'unknown')),
            'prompt' => $this->promptFrom($request),
            'metadata' => [
                'ip' => $request->ip(),
                'route' => $request->route()?->getName(),
            ],
            'classification' => $request->input('classification', config('enterprise-governance.ai.defaults.classification', 'internal')),
            'user_id' => $request->user()?->getAuthIdentifier(),
        ]);

        if ($decision->denied()) {
            throw ValidationException::withMessages([
                'enterprise_governance' => $decision->messages(),
            ]);
        }

        $request->attributes->set('enterprise_governance_decision', $decision);

        return $next($request);
    }

    private function promptFrom(Request $request): string
    {
        foreach (config('enterprise-governance.ai.request_prompt_keys', []) as $key) {
            $value = $request->input($key);

            if (is_string($value) && $value !== '') {
                return $value;
            }

            if (is_array($value) && $value !== []) {
                return json_encode($value) ?: '';
            }
        }

        return $request->getContent() ?: '';
    }
}
