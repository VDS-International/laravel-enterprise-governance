<?php

namespace Vds\LaravelEnterpriseGovernance\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Vds\LaravelEnterpriseGovernance\Facades\EnterpriseGovernance;

final class AuditLoggerTest extends TestCase
{
    public function test_it_writes_generic_audit_events_to_database(): void
    {
        $this->createAuditTable();

        config()->set('enterprise-governance.audit.enabled', true);
        config()->set('enterprise-governance.audit.driver', 'database');

        $id = EnterpriseGovernance::audit('ops.runbook.generated', [
            'runbook' => 'production-deploy',
        ]);

        $this->assertIsInt($id);

        $event = DB::table('enterprise_governance_audits')->first();

        $this->assertSame('ops.runbook.generated', $event->event_type);
        $this->assertStringContainsString('production-deploy', $event->metadata);
    }

    private function createAuditTable(): void
    {
        Schema::create('enterprise_governance_audits', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('event_type')->index();
            $table->string('subject_type')->nullable()->index();
            $table->string('subject_id')->nullable()->index();
            $table->string('actor_id')->nullable()->index();
            $table->string('environment')->nullable()->index();
            $table->boolean('allowed')->nullable()->index();
            $table->json('reasons')->nullable();
            $table->json('redactions')->nullable();
            $table->json('metadata')->nullable();
            $table->char('content_hash', 64)->nullable()->index();
            $table->text('content_excerpt')->nullable();
            $table->timestamps();
        });
    }
}
