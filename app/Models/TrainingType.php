<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Model;

class TrainingType extends Model
{
    use UsesUuid;

    protected $fillable = ['body', 'code', 'name', 'minimum_organizer_level', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
