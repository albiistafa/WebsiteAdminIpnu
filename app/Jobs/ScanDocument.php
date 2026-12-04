<?php

namespace App\Jobs;

use App\Models\Document;
use App\Models\SecurityEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Throwable;

class ScanDocument implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(public string $documentId) {}

    public function handle(): void
    {
        $document = Document::findOrFail($this->documentId);
        $document->update(['scan_status' => 'scanning']);
        $source = Storage::disk('quarantine')->path($document->storage_path);
        $process = new Process(['clamdscan', '--config-file=/etc/clamav/clamd-client.conf', '--stream', '--no-summary', $source]);
        $process->setTimeout(45);
        $process->run();

        if ($process->getExitCode() === 0) {
            $destination = 'documents/'.$document->storage_path;
            Storage::disk('private')->put($destination, Storage::disk('quarantine')->get($document->storage_path));
            Storage::disk('quarantine')->delete($document->storage_path);
            $document->update(['storage_path' => $destination, 'scan_status' => 'clean', 'scanned_at' => now()]);

            return;
        }

        $status = $process->getExitCode() === 1 ? 'rejected' : 'scan_error';
        $document->update(['scan_status' => $status, 'scanned_at' => now()]);
        SecurityEvent::create(['user_id' => $document->uploaded_by, 'event_type' => 'document_scan_'.$status, 'severity' => 'high', 'context' => ['document_id' => $document->id], 'created_at' => now()]);
    }

    public function failed(Throwable $exception): void
    {
        $document = Document::find($this->documentId);
        $document?->update(['scan_status' => 'scan_error', 'scanned_at' => now()]);
        SecurityEvent::create(['user_id' => $document?->uploaded_by, 'event_type' => 'document_scan_scan_error', 'severity' => 'high', 'context' => ['document_id' => $this->documentId], 'created_at' => now()]);
    }
}
