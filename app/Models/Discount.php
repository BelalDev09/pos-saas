<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $fillable = ['tenant_id', 'name', 'type', 'value'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
