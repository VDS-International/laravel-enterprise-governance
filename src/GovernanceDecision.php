<?php

namespace Vds\LaravelEnterpriseGovernance;

use Vds\LaravelEnterpriseGovernance\Exceptions\GovernanceException;
use Vds\LaravelEnterpriseGovernance\Support\RedactionResult;

final readonly class GovernanceDecision
{
    public function __construct(
        public bool $allowed,
        public array $reasons = [],
        public array $redactions = [],
        public array $policyResults = [],
        public array $metadata = [],
        public string|int|null $auditId = null,
    ) {}

    public static function allow(array $metadata = []): self
    {
        return new self(allowed: true, metadata: $metadata);
    }

    public static function fromPolicyResults(array $policyResults, ?RedactionResult $redaction = null): self
    {
        $reasons = [];
        $results = [];

        foreach ($policyResults as $result) {
            $results[] = $result->toArray();

            if (! $result->allowed) {
                $reasons[] = [
                    'code' => $result->code,
                    'message' => $result->message,
                    'metadata' => $result->metadata,
                ];
            }
        }

        return new self(
            allowed: $reasons === [],
            reasons: $reasons,
            redactions: $redaction?->redactions ?? [],
            policyResults: $results,
            metadata: $redaction === null ? [] : [
                'redacted_content_hash' => hash('sha256', $redaction->content),
            ],
        );
    }

    public function allowed(): bool
    {
        return $this->allowed;
    }

    public function denied(): bool
    {
        return ! $this->allowed;
    }

    public function messages(): array
    {
        return array_values(array_map(
            fn (array $reason): string => (string) ($reason['message'] ?? $reason['code'] ?? 'Governance review denied.'),
            $this->reasons,
        ));
    }

    public function throwIfDenied(): self
    {
        if ($this->denied()) {
            throw new GovernanceException($this);
        }

        return $this;
    }

    public function withAuditId(string|int $auditId): self
    {
        return new self(
            allowed: $this->allowed,
            reasons: $this->reasons,
            redactions: $this->redactions,
            policyResults: $this->policyResults,
            metadata: $this->metadata,
            auditId: $auditId,
        );
    }

    public function toArray(): array
    {
        return [
            'allowed' => $this->allowed,
            'reasons' => $this->reasons,
            'redactions' => $this->redactions,
            'policy_results' => $this->policyResults,
            'metadata' => $this->metadata,
            'audit_id' => $this->auditId,
        ];
    }
}
