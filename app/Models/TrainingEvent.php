<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingEvent extends Model
{
    use SoftDeletes, UsesUuid;

    protected $fillable = ['organization_id', 'training_type_id', 'name', 'starts_at', 'ends_at', 'location', 'approval_status', 'submitted_by', 'reviewed_by', 'review_note'];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(TrainingType::class, 'training_type_id');
    }

    public function proposalDocuments(): BelongsToMany
    {
        return $this->belongsToMany(Document::class, 'training_documents', 'training_event_id', 'document_id')
            ->wherePivot('document_type', 'proposal')
            ->withPivot('document_type');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(TrainingParticipant::class);
    }
}
