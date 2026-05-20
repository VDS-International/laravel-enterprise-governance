<?php

namespace Vds\LaravelEnterpriseGovernance\Contracts;

use Vds\LaravelEnterpriseGovernance\AIRequest;
use Vds\LaravelEnterpriseGovernance\PolicyResult;

interface AIReviewPolicy
{
    public function evaluate(AIRequest $request): PolicyResult;
}
