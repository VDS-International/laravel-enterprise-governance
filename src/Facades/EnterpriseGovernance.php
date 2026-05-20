<?php

namespace Vds\LaravelEnterpriseGovernance\Facades;

use Illuminate\Support\Facades\Facade;

final class EnterpriseGovernance extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'enterprise-governance';
    }
}
