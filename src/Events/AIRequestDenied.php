<?php

namespace Vds\LaravelEnterpriseGovernance\Events;

use Vds\LaravelEnterpriseGovernance\AIRequest;
use Vds\LaravelEnterpriseGovernance\GovernanceDecision;

final readonly class AIRequestDenied
{
    public function __construct(
        public AIRequest $request,
        public GovernanceDecision $decision,
    ) {}
}
