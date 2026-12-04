<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Membership extends Model
{
    use SoftDeletes, UsesUuid;

    protected $fillable = ['person_id', 'organization_id', 'body', 'member_number', 'joined_at', 'status'];

    protected function casts(): array
    {
        return ['joined_at' => 'date'];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
