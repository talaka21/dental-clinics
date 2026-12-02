<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserRole extends Model
{
    use HasUuids;

    protected $table = 'user_role';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id', 'user_id', 'role_id', 'branch_id',
        'assigned_by', 'assigned_at',
    ];

    protected $casts = ['assigned_at' => 'datetime'];

    public function user()   { return $this->belongsTo(AppUser::class, 'user_id'); }
    public function role()   { return $this->belongsTo(Role::class, 'role_id'); }
    public function branch() { return $this->belongsTo(ClinicBranch::class, 'branch_id'); }
}
