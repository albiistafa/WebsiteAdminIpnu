<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Model;

class SecurityEvent extends Model
{
    use UsesUuid;

    public $timestamps = false;

    protected $fillable = ['user_id', 'event_type', 'severity', 'ip_address', 'user_agent', 'context', 'created_at'];

    protected function casts(): array
    {
        return ['context' => 'array', 'created_at' => 'datetime'];
    }
}
