<?php

use Vds\LaravelEnterpriseGovernance\Deployment\Policies\BlockedPathsPolicy;
use Vds\LaravelEnterpriseGovernance\Deployment\Policies\ChangeWindowPolicy;
use Vds\LaravelEnterpriseGovernance\Deployment\Policies\MigrationReviewPolicy;
use Vds\LaravelEnterpriseGovernance\Deployment\Policies\RequiredApprovalsPolicy;
use Vds\LaravelEnterpriseGovernance\Policies\BlockedPatternPolicy;
use Vds\LaravelEnterpriseGovernance\Policies\PromptLengthPolicy;
use Vds\LaravelEnterpriseGovernance\Policies\ProviderModelPolicy;

return [
    'enabled' => env('ENTERPRISE_GOVERNANCE_ENABLED', true),

    'ai' => [
        'defaults' => [
            'provider' => env('ENTERPRISE_GOVERNANCE_AI_PROVIDER', 'unknown'),
            'model' => env('ENTERPRISE_GOVERNANCE_AI_MODEL', 'unknown'),
            'classification' => env('ENTERPRISE_GOVERNANCE_AI_CLASSIFICATION', 'internal'),
        ],

        'request_prompt_keys' => [
            'prompt',
            'input',
            'message',
            'messages',
        ],

        'limits' => [
            'max_prompt_characters' => env('ENTERPRISE_GOVERNANCE_AI_MAX_PROMPT_CHARACTERS'),
        ],

        'allowed_providers' => [
            // 'openai',
            // 'anthropic',
        ],

        'allowed_models' => [
            // 'openai' => ['gpt-5.2', 'gpt-5.4'],
            // 'anthropic' => ['claude-sonnet-4.5'],
        ],

        'blocked_patterns' => [
            'private_key' => '/-----BEGIN (RSA |EC |OPENSSH |DSA )?PRIVATE KEY-----/',
        ],

        'policies' => [
            PromptLengthPolicy::class,
            BlockedPatternPolicy::class,
            ProviderModelPolicy::class,
        ],
    ],

    'deployment' => [
        'protected_environments' => [
            'production',
        ],

        'required_approvals' => env('ENTERPRISE_GOVERNANCE_DEPLOYMENT_REQUIRED_APPROVALS', 1),

        'blocked_paths' => [
            '.env',
            'storage/*.key',
            'storage/oauth-*.key',
        ],

        'migration_review_required' => env('ENTERPRISE_GOVERNANCE_MIGRATION_REVIEW_REQUIRED', true),

        'migration_paths' => [
            'database/migrations/*',
        ],

        'change_windows' => [
            // 'production' => [
            //     [
            //         'days' => ['Mon', 'Tue', 'Wed', 'Thu'],
            //         'start' => '09:00',
            //         'end' => '17:00',
            //         'timezone' => env('APP_TIMEZONE', 'UTC'),
            //     ],
            // ],
        ],

        'policies' => [
            BlockedPathsPolicy::class,
            RequiredApprovalsPolicy::class,
            ChangeWindowPolicy::class,
            MigrationReviewPolicy::class,
        ],
    ],

    'redaction' => [
        'enabled' => true,

        'patterns' => [
            'email' => [
                'pattern' => '/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i',
                'replacement' => '[redacted:email]',
            ],
            'credit_card' => [
                'pattern' => '/\b(?:\d[ -]*?){13,19}\b/',
                'replacement' => '[redacted:card]',
            ],
            'phone' => [
                'pattern' => '/(?<!\d)(?:\+?\d[\d .()-]{7,}\d)(?!\d)/',
                'replacement' => '[redacted:phone]',
            ],
        ],
    ],

    'audit' => [
        'enabled' => env('ENTERPRISE_GOVERNANCE_AUDIT_ENABLED', true),
        'driver' => env('ENTERPRISE_GOVERNANCE_AUDIT_DRIVER', 'log'),
        'log_channel' => env('ENTERPRISE_GOVERNANCE_AUDIT_LOG_CHANNEL'),
        'connection' => env('ENTERPRISE_GOVERNANCE_AUDIT_CONNECTION'),
        'table' => env('ENTERPRISE_GOVERNANCE_AUDIT_TABLE', 'enterprise_governance_audits'),
        'store_content' => env('ENTERPRISE_GOVERNANCE_AUDIT_STORE_CONTENT', 'redacted'),
    ],

    'operations' => [
        'doctor_checks' => [
            'config',
            'audit',
            'deployment',
            'ai',
        ],
    ],
];
