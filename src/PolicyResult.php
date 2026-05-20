<?php

namespace Vds\LaravelEnterpriseGovernance;

final readonly class PolicyResult
{
    public function __construct(
        public bool $allowed,
        public ?string $code = null,
        public ?string $message = null,
        public array $metadata = [],
    ) {}

    public static function allow(?string $code = null, ?string $message = null, array $metadata = []): self
    {
        return new self(true, $code, $message, $metadata);
    }

    public static function deny(string $code, string $message, array $metadata = []): self
    {
        return new self(false, $code, $message, $metadata);
    }

    public function toArray(): array
    {
        return [
            'allowed' => $this->allowed,
            'code' => $this->code,
            'message' => $this->message,
            'metadata' => $this->metadata,
        ];
    }
}
