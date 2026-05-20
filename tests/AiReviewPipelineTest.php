<?php

namespace Vds\LaravelEnterpriseGovernance\Tests;

use Vds\LaravelEnterpriseGovernance\EnterpriseGovernance;
use Vds\LaravelEnterpriseGovernance\Exceptions\GovernanceException;
use Vds\LaravelEnterpriseGovernance\Facades\EnterpriseGovernance as EnterpriseGovernanceFacade;

final class AiReviewPipelineTest extends TestCase
{
    public function test_it_allows_clean_ai_requests(): void
    {
        $decision = $this->app->make(EnterpriseGovernance::class)->reviewAi([
            'use_case' => 'support.reply',
            'provider' => 'openai',
            'model' => 'gpt-5.2',
            'prompt' => 'Write a concise customer support reply.',
        ]);

        $this->assertTrue($decision->allowed());
        $this->assertFalse($decision->denied());
    }

    public function test_it_denies_blocked_prompt_patterns(): void
    {
        config()->set('enterprise-governance.ai.blocked_patterns', [
            'internal_secret' => '/do not send/i',
        ]);

        $decision = $this->app->make(EnterpriseGovernance::class)->reviewAi([
            'provider' => 'openai',
            'model' => 'gpt-5.2',
            'prompt' => 'This contains text we do not send to an AI provider.',
        ]);

        $this->assertTrue($decision->denied());
        $this->assertSame('blocked_pattern.internal_secret', $decision->reasons[0]['code']);
    }

    public function test_it_enforces_provider_and_model_allow_lists(): void
    {
        config()->set('enterprise-governance.ai.allowed_providers', ['openai']);
        config()->set('enterprise-governance.ai.allowed_models', [
            'openai' => ['gpt-5.2'],
        ]);

        $providerDecision = $this->app->make(EnterpriseGovernance::class)->reviewAi([
            'provider' => 'unknown-provider',
            'model' => 'some-model',
            'prompt' => 'Hello.',
        ]);

        $modelDecision = $this->app->make(EnterpriseGovernance::class)->reviewAi([
            'provider' => 'openai',
            'model' => 'not-approved',
            'prompt' => 'Hello.',
        ]);

        $this->assertTrue($providerDecision->denied());
        $this->assertSame('provider.not_allowed', $providerDecision->reasons[0]['code']);

        $this->assertTrue($modelDecision->denied());
        $this->assertSame('model.not_allowed', $modelDecision->reasons[0]['code']);
    }

    public function test_it_enforces_prompt_length_limits(): void
    {
        config()->set('enterprise-governance.ai.limits.max_prompt_characters', 10);

        $decision = $this->app->make(EnterpriseGovernance::class)->reviewAi([
            'provider' => 'openai',
            'model' => 'gpt-5.2',
            'prompt' => 'This prompt is too long.',
        ]);

        $this->assertTrue($decision->denied());
        $this->assertSame('prompt_length.exceeded', $decision->reasons[0]['code']);
    }

    public function test_it_reports_redactions_without_blocking_the_request(): void
    {
        $decision = $this->app->make(EnterpriseGovernance::class)->reviewAi([
            'provider' => 'openai',
            'model' => 'gpt-5.2',
            'prompt' => 'Contact ada@example.com with the summary.',
        ]);

        $this->assertTrue($decision->allowed());
        $this->assertSame(1, $decision->redactions['email']);
    }

    public function test_assert_allowed_throws_when_request_is_denied(): void
    {
        config()->set('enterprise-governance.ai.allowed_providers', ['openai']);

        $this->expectException(GovernanceException::class);

        $this->app->make(EnterpriseGovernance::class)->assertAiAllowed([
            'provider' => 'shadow-ai',
            'model' => 'unknown',
            'prompt' => 'Hello.',
        ]);
    }

    public function test_facade_resolves_the_governance_service(): void
    {
        $decision = EnterpriseGovernanceFacade::reviewAi([
            'provider' => 'openai',
            'model' => 'gpt-5.2',
            'prompt' => 'Hello.',
        ]);

        $this->assertTrue($decision->allowed());
    }
}
