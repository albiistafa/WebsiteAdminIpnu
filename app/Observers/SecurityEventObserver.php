<?php

namespace App\Observers;

use App\Models\SecurityEvent;
use Illuminate\Support\Facades\Mail;

class SecurityEventObserver
{
    private const ALERTS = ['login_failed_repeatedly', 'mfa_failed_repeatedly', 'document_scan_rejected', 'document_scan_scan_error', 'superadmin_access_changed', 'workflow_bypass'];

    public function created(SecurityEvent $event): void
    {
        $recipient = config('security.alert_email');
        if (! $recipient || ! in_array($event->event_type, self::ALERTS, true)) {
            return;
        }

        try {
            Mail::raw("Kejadian keamanan: {$event->event_type}\nSeverity: {$event->severity}\nWaktu UTC: {$event->created_at?->utc()->toIso8601String()}\nID: {$event->id}",
                fn ($message) => $message->to($recipient)->subject('[Security] '.$event->event_type));
        } catch (\Throwable) {
            // The security event remains persisted when the alert channel is unavailable.
        }
    }
}
