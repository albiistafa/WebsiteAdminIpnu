<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use SoftDeletes, UsesUuid;

    protected $fillable = ['organization_id', 'uploaded_by', 'category', 'title', 'document_number', 'issued_at', 'effective_from', 'effective_until', 'version', 'access_level', 'status', 'original_filename', 'storage_path', 'mime_type', 'size_bytes', 'sha256', 'scan_status', 'scanned_at'];

    protected function casts(): array
    {
        return ['issued_at' => 'date', 'effective_from' => 'date', 'effective_until' => 'date', 'scanned_at' => 'datetime'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
