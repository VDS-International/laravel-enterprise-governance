<?php

namespace Vds\LaravelEnterpriseGovernance;

use Illuminate\Contracts\Config\Repository as ConfigRepository;

final readonly class AIRequest
{
    public function __construct(
        public string $useCase,
        public string $provider,
        public string $model,
        public string $prompt = '',
        public array $messages = [],
        public array $metadata = [],
        public ?string $classification = null,
        public string|int|null $userId = null,
        public array $tags = [],
    ) {}

    public static function fromArray(array $data, ?ConfigRepository $config = null): self
    {
        return new self(
            useCase: (string) ($data['use_case'] ?? $data['useCase'] ?? 'default'),
            provider: (string) ($data['provider'] ?? $config?->get('enterprise-governance.ai.defaults.provider', 'unknown') ?? 'unknown'),
            model: (string) ($data['model'] ?? $config?->get('enterprise-governance.ai.defaults.model', 'unknown') ?? 'unknown'),
            prompt: (string) ($data['prompt'] ?? ''),
            messages: is_array($data['messages'] ?? null) ? $data['messages'] : [],
            metadata: is_array($data['metadata'] ?? null) ? $data['metadata'] : [],
            classification: (string) ($data['classification'] ?? $config?->get('enterprise-governance.ai.defaults.classification', 'internal') ?? 'internal'),
            userId: $data['user_id'] ?? $data['userId'] ?? null,
            tags: is_array($data['tags'] ?? null) ? $data['tags'] : [],
        );
    }

    public function content(): string
    {
        $parts = [];

        if ($this->prompt !== '') {
            $parts[] = $this->prompt;
        }

        foreach ($this->messages as $message) {
            $content = $this->extractMessageContent($message);

            if ($content !== '') {
                $parts[] = $content;
            }
        }

        return trim(implode("\n", $parts));
    }

    public function toArray(): array
    {
        return [
            'use_case' => $this->useCase,
            'provider' => $this->provider,
            'model' => $this->model,
            'prompt' => $this->prompt,
            'messages' => $this->messages,
            'metadata' => $this->metadata,
            'classification' => $this->classification,
            'user_id' => $this->userId,
            'tags' => $this->tags,
        ];
    }

    private function extractMessageContent(mixed $message): string
    {
        if (is_string($message)) {
            return $message;
        }

        if (! is_array($message)) {
            return '';
        }

        $content = $message['content'] ?? $message['text'] ?? '';

        if (is_string($content)) {
            return $content;
        }

        if (is_array($content)) {
            return trim(implode("\n", array_map(
                fn (mixed $part): string => $this->extractMessageContent($part),
                $content,
            )));
        }

        return '';
    }
}
