<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = $this->resolveTenantId();

        if ($tenantId !== null) {
            $builder->where(
                $model->getTable() . '.tenant_id',
                $tenantId
            );
        }
    }

    private function resolveTenantId(): ?int
    {
        // 1. From authenticated web user
        if (auth()->check() && !auth()->user()->is_super_admin) {
            return auth()->user()->tenant_id;
        }

        // 2. From Sanctum API token
        if (request()->bearerToken()) {
            $user = auth('sanctum')->user();
            if ($user && !$user->is_super_admin) {
                return $user->tenant_id;
            }
        }

        // 3. From request attribute set by IdentifyTenant middleware
        if (request()->attributes->has('tenant')) {
            return request()->attributes->get('tenant')->id;
        }

        return null;
    }
}
