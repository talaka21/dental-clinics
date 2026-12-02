<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserOtp extends Model
{
    use HasUuids;

    protected $table = 'user_otp';
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'purpose', 'code_hash', 'expires_at',
        'used_at', 'attempt_count',
    ];

    protected $hidden = ['code_hash'];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at'    => 'datetime',
    ];
}
