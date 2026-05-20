<?php

namespace Vds\LaravelEnterpriseGovernance\Events;

use Vds\LaravelEnterpriseGovernance\AIRequest;
use Vds\LaravelEnterpriseGovernance\GovernanceDecision;

final readonly class AIRequestReviewed
{
    public function __construct(
        public AIRequest $request,
        public GovernanceDecision $decision,
    ) {}
}
