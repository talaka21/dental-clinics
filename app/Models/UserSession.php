<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserSession extends Model
{
    use HasUuids;

    protected $table = 'user_session';
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'tenant_id', 'branch_id', 'session_scope',
        'refresh_token_hash', 'ip_address', 'user_agent',
        'expires_at', 'revoked_at',
    ];

    protected $hidden = ['refresh_token_hash'];

    protected $casts = [
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user() { return $this->belongsTo(AppUser::class, 'user_id'); }
}
