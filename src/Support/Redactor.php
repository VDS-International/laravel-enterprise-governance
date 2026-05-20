<?php

namespace Vds\LaravelEnterpriseGovernance\Support;

use Illuminate\Contracts\Config\Repository as ConfigRepository;

final readonly class Redactor
{
    public function __construct(private ConfigRepository $config) {}

    public function redact(string $content): RedactionResult
    {
        if (! $this->config->get('enterprise-governance.redaction.enabled', true)) {
            return new RedactionResult($content);
        }

        $redacted = $content;
        $findings = [];

        foreach ($this->config->get('enterprise-governance.redaction.patterns', []) as $name => $definition) {
            $pattern = is_array($definition) ? ($definition['pattern'] ?? null) : $definition;
            $replacement = is_array($definition) ? ($definition['replacement'] ?? "[redacted:{$name}]") : "[redacted:{$name}]";

            if (! is_string($pattern) || $pattern === '') {
                continue;
            }

            $count = 0;
            $result = @preg_replace($pattern, (string) $replacement, $redacted, -1, $count);

            if ($result === null) {
                continue;
            }

            $redacted = $result;

            if ($count > 0) {
                $findings[(string) $name] = ($findings[(string) $name] ?? 0) + $count;
            }
        }

        return new RedactionResult($redacted, $findings);
    }
}
