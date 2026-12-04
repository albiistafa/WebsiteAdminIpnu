<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterSigner extends Model
{
    use UsesUuid;

    protected $fillable = ['letter_id', 'person_id', 'position', 'signing_order'];

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }
}
