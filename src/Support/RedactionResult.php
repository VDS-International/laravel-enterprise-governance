<?php

namespace Vds\LaravelEnterpriseGovernance\Support;

final readonly class RedactionResult
{
    public function __construct(
        public string $content,
        public array $redactions = [],
    ) {}
}
