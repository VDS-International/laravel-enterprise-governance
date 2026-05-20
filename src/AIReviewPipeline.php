<?php

namespace Vds\LaravelEnterpriseGovernance;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use InvalidArgumentException;
use Vds\LaravelEnterpriseGovernance\Audit\AuditLogger;
use Vds\LaravelEnterpriseGovernance\Contracts\AIReviewPolicy;
use Vds\LaravelEnterpriseGovernance\Events\AIRequestDenied;
use Vds\LaravelEnterpriseGovernance\Events\AIRequestReviewed;
use Vds\LaravelEnterpriseGovernance\Support\Redactor;

final class AIReviewPipeline
{
    public function __construct(
        private readonly Container $container,
        private readonly ConfigRepository $config,
        private readonly Redactor $redactor,
        private readonly AuditLogger $auditLogger,
        private readonly Dispatcher $events,
    ) {}

    public function review(AIRequest|array $request): GovernanceDecision
    {
        $request = $request instanceof AIRequest
            ? $request
            : AIRequest::fromArray($request, $this->config);

        if (! $this->config->get('enterprise-governance.enabled', true)) {
            $decision = GovernanceDecision::allow(metadata: ['reason' => 'governance_disabled']);
            $this->events->dispatch(new AIRequestReviewed($request, $decision));

            return $decision;
        }

        $policyResults = [];

        foreach ($this->config->get('enterprise-governance.ai.policies', []) as $policyClass) {
            $policy = is_string($policyClass)
                ? $this->container->make($policyClass)
                : $policyClass;

            if (! $policy instanceof AIReviewPolicy) {
                throw new InvalidArgumentException(sprintf(
                    'AI review policy [%s] must implement %s.',
                    is_object($policy) ? $policy::class : get_debug_type($policy),
                    AIReviewPolicy::class,
                ));
            }

            $policyResults[] = $policy->evaluate($request);
        }

        $redaction = $this->redactor->redact($request->content());
        $decision = GovernanceDecision::fromPolicyResults($policyResults, $redaction);
        $auditId = $this->auditLogger->recordAiReview($request, $decision, $redaction);

        if ($auditId !== null) {
            $decision = $decision->withAuditId($auditId);
        }

        $this->events->dispatch(new AIRequestReviewed($request, $decision));

        if ($decision->denied()) {
            $this->events->dispatch(new AIRequestDenied($request, $decision));
        }

        return $decision;
    }

    public function assertAllowed(AIRequest|array $request): GovernanceDecision
    {
        return $this->review($request)->throwIfDenied();
    }
}
