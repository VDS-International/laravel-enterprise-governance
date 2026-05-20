<?php

namespace Vds\LaravelEnterpriseGovernance\Deployment;

final readonly class DeploymentManifest
{
    public function __construct(
        public string $environment,
        public string $version,
        public string|int|null $actorId = null,
        public array $changes = [],
        public array $approvals = [],
        public array $metadata = [],
        public ?string $scheduledAt = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            environment: (string) ($data['environment'] ?? 'production'),
            version: (string) ($data['version'] ?? $data['release'] ?? 'unknown'),
            actorId: $data['actor_id'] ?? $data['actorId'] ?? null,
            changes: is_array($data['changes'] ?? null) ? $data['changes'] : [],
            approvals: is_array($data['approvals'] ?? null) ? $data['approvals'] : [],
            metadata: is_array($data['metadata'] ?? null) ? $data['metadata'] : [],
            scheduledAt: isset($data['scheduled_at'])
                ? (string) $data['scheduled_at']
                : (isset($data['scheduledAt']) ? (string) $data['scheduledAt'] : null),
        );
    }

    public function changedPaths(): array
    {
        return array_values(array_filter(array_map(function (mixed $change): ?string {
            if (is_string($change)) {
                return $change;
            }

            if (is_array($change) && is_string($change['path'] ?? null)) {
                return $change['path'];
            }

            return null;
        }, $this->changes)));
    }

    public function approvalCount(): int
    {
        $approvers = [];

        foreach ($this->approvals as $approval) {
            if (is_string($approval) || is_int($approval)) {
                $approvers[] = (string) $approval;
            }

            if (is_array($approval) && isset($approval['actor_id'])) {
                $approvers[] = (string) $approval['actor_id'];
            }
        }

        return count(array_unique($approvers));
    }

    public function toArray(): array
    {
        return [
            'environment' => $this->environment,
            'version' => $this->version,
            'actor_id' => $this->actorId,
            'changes' => $this->changes,
            'approvals' => $this->approvals,
            'metadata' => $this->metadata,
            'scheduled_at' => $this->scheduledAt,
        ];
    }
}
