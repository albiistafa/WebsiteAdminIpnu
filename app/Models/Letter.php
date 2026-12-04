<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Letter extends Model
{
    use SoftDeletes, UsesUuid;

    protected $fillable = ['organization_id', 'recipient_organization_id', 'period_id', 'body', 'direction', 'letter_type', 'letter_number', 'subject', 'letter_date', 'sender_name', 'recipient_name', 'content', 'status', 'final_document_id'];

    protected function casts(): array
    {
        return ['letter_date' => 'date', 'sent_at' => 'datetime'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class)->withTrashed();
    }

    public function recipientOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'recipient_organization_id')->withTrashed();
    }

    public function finalDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'final_document_id');
    }

    public function signers(): HasMany
    {
        return $this->hasMany(LetterSigner::class);
    }

    public function dispositions(): HasMany
    {
        return $this->hasMany(Disposition::class);
    }
}
