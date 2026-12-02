<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TenantUser extends Model
{
    use HasUuids;

    protected $table = 'tenant_user';
    public $timestamps = false;

    protected $fillable = ['tenant_id', 'user_id', 'status', 'joined_at'];

    protected $casts = ['joined_at' => 'datetime'];

    public function tenant() { return $this->belongsTo(Tenant::class, 'tenant_id'); }
    public function user()   { return $this->belongsTo(AppUser::class, 'user_id'); }
}
