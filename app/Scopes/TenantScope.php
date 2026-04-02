<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if ($tenantId = $this->resolveTenantId()) {
            $builder->where($model->getTable() . '.tenant_id', $tenantId);
        }
    }

    private function resolveTenantId(): ?int
    {
        // 1. From auth user (web requests)
        if (auth()->check()) {
            return auth()->user()->tenant_id;
        }

        // 2. From sanctum token ability (API requests)
        if (request()->bearerToken()) {
            return auth('sanctum')->user()?->tenant_id;
        }

        return null;
    }
}
