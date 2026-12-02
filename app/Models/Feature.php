<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Feature extends Model
{
    use HasUuids;

    protected $table = 'feature';
    public $timestamps = false;

    protected $fillable = ['code', 'name', 'pricing_type', 'limit_unit', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
