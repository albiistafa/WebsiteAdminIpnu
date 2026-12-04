<?php

namespace App\Support;

use App\Jobs\ScanDocument;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use League\Flysystem\UnableToWriteFile;

class DocumentUpload
{
    public static function store(UploadedFile $file, User $user, array $data): Document
    {
        $path = $file->storeAs('', Str::uuid().'.'.strtolower($file->getClientOriginalExtension()), 'quarantine');
        if ($path === false) {
            throw UnableToWriteFile::atLocation('quarantine');
        }
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', basename($file->getClientOriginalName()));
        $document = Document::create([
            ...$data,
            'uploaded_by' => $user->id,
            'original_filename' => Str::limit($name, 255, ''),
            'storage_path' => $path,
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'sha256' => hash_file('sha256', $file->getRealPath()),
            'scan_status' => 'quarantined',
        ]);
        ScanDocument::dispatch($document->id)->afterCommit();

        return $document;
    }
}
