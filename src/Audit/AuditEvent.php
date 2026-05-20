<?php

namespace Vds\LaravelEnterpriseGovernance\Audit;

final readonly class AuditEvent
{
    public function __construct(
        public string $eventType,
        public array $payload = [],
        public ?string $subjectType = null,
        public string|int|null $subjectId = null,
        public string|int|null $actorId = null,
        public ?string $environment = null,
        public ?bool $allowed = null,
        public array $reasons = [],
        public array $redactions = [],
        public ?string $content = null,
    ) {}

    public function toPayload(): array
    {
        return [
            'event_type' => $this->eventType,
            'subject_type' => $this->subjectType,
            'subject_id' => $this->subjectId,
            'actor_id' => $this->actorId,
            'environment' => $this->environment,
            'allowed' => $this->allowed,
            'reasons' => $this->reasons,
            'redactions' => $this->redactions,
            'metadata' => $this->payload,
            'content_hash' => $this->content === null ? null : hash('sha256', $this->content),
            'content_excerpt' => $this->content === null ? null : mb_substr($this->content, 0, 2000),
        ];
    }
}
