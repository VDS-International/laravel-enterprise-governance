<?php

namespace Vds\LaravelEnterpriseGovernance\Audit;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Vds\LaravelEnterpriseGovernance\AIRequest;
use Vds\LaravelEnterpriseGovernance\Deployment\DeploymentManifest;
use Vds\LaravelEnterpriseGovernance\GovernanceDecision;
use Vds\LaravelEnterpriseGovernance\Support\RedactionResult;

final readonly class AuditLogger
{
    public function __construct(private ConfigRepository $config) {}

    public function record(AuditEvent $event): string|int|null
    {
        if (! $this->config->get('enterprise-governance.audit.enabled', true)) {
            return null;
        }

        $driver = $this->config->get('enterprise-governance.audit.driver', 'log');
        $payload = [
            'uuid' => (string) Str::uuid(),
            ...$event->toPayload(),
        ];

        if ($driver === 'database') {
            return DB::connection($this->config->get('enterprise-governance.audit.connection'))
                ->table($this->config->get('enterprise-governance.audit.table', 'enterprise_governance_audits'))
                ->insertGetId($this->databasePayload($payload));
        }

        if ($driver === 'log') {
            $channel = $this->config->get('enterprise-governance.audit.log_channel');
            $logger = $channel ? Log::channel($channel) : Log::getFacadeRoot();
            $logger->info('Enterprise governance event', $payload);
        }

        return null;
    }

    public function recordAiReview(AIRequest $request, GovernanceDecision $decision, RedactionResult $redaction): string|int|null
    {
        return $this->record(new AuditEvent(
            eventType: 'ai.review',
            payload: [
                'use_case' => $request->useCase,
                'provider' => $request->provider,
                'model' => $request->model,
                'classification' => $request->classification,
                'request' => $request->metadata,
                'decision' => $decision->metadata,
                'tags' => $request->tags,
            ],
            subjectType: 'ai_request',
            subjectId: $request->useCase,
            actorId: $request->userId,
            allowed: $decision->allowed,
            reasons: $decision->reasons,
            redactions: $decision->redactions,
            content: $this->contentForAudit($redaction->content),
        ));
    }

    public function recordDeploymentReview(DeploymentManifest $manifest, GovernanceDecision $decision): string|int|null
    {
        return $this->record(new AuditEvent(
            eventType: 'deployment.review',
            payload: [
                'version' => $manifest->version,
                'changes' => $manifest->changes,
                'approvals' => $manifest->approvals,
                'scheduled_at' => $manifest->scheduledAt,
                'decision' => $decision->metadata,
            ],
            subjectType: 'deployment',
            subjectId: $manifest->version,
            actorId: $manifest->actorId,
            environment: $manifest->environment,
            allowed: $decision->allowed,
            reasons: $decision->reasons,
            redactions: $decision->redactions,
            content: $this->contentForAudit(json_encode($manifest->toArray()) ?: null),
        ));
    }

    private function databasePayload(array $payload): array
    {
        return [
            ...$payload,
            'reasons' => json_encode($payload['reasons']),
            'redactions' => json_encode($payload['redactions']),
            'metadata' => json_encode($payload['metadata']),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function contentForAudit(?string $content): ?string
    {
        return $this->config->get('enterprise-governance.audit.store_content', 'redacted') === 'redacted'
            ? $content
            : null;
    }
}
