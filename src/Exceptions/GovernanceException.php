<?php

namespace Vds\LaravelEnterpriseGovernance\Exceptions;

use RuntimeException;
use Vds\LaravelEnterpriseGovernance\GovernanceDecision;

final class GovernanceException extends RuntimeException
{
    public function __construct(public readonly GovernanceDecision $decision)
    {
        parent::__construct('AI request denied: '.implode('; ', $decision->messages()));
    }
}
