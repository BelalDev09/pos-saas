<?php 

namespace App\Services\Tenant;
use App\Models\Tenant;
class TenantService
{
    public function createTenant(array $data)
    {
        return Tenant::create($data);
    }

    public function updateTenant(Tenant $tenant, array $data)
    {
        $tenant->update($data);
        return $tenant;
    }

    public function deleteTenant(Tenant $tenant)
    {
        return $tenant->delete();
    }
}