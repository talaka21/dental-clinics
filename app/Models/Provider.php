<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Provider extends Model
{
    use HasUuids;

    protected $table = 'provider';

    public $timestamps = false; // only created_at exists in the migration

    protected $fillable = [
        'tenant_id', 'user_id', 'provider_type', 'specialty', 'license_number', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
