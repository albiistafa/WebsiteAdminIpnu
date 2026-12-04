<?php

namespace App\Providers;

use App\Models\Disposition;
use App\Models\Document;
use App\Models\Letter;
use App\Models\LetterSigner;
use App\Models\ManagementAssignment;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\OrganizationPeriod;
use App\Models\SecurityEvent;
use App\Models\TrainingEvent;
use App\Models\TrainingParticipant;
use App\Models\User;
use App\Models\UserOrganizationAccess;
use App\Observers\AuditObserver;
use App\Observers\SecurityEventObserver;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Events\PasswordUpdatedViaController;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(fn (User $user) => $user->isSuperadmin() ? true : null);

        foreach ([User::class, Organization::class, OrganizationPeriod::class, ManagementAssignment::class, Membership::class, UserOrganizationAccess::class, TrainingEvent::class, TrainingParticipant::class, Letter::class, LetterSigner::class, Disposition::class, Document::class] as $model) {
            $model::observe(AuditObserver::class);
        }
        SecurityEvent::observe(SecurityEventObserver::class);

        Event::listen(Login::class, function (Login $event): void {
            $event->user->update(['last_login_at' => now()]);
            $this->securityEvent('login_success', 'info', $event->user->id);
        });
        Event::listen(Failed::class, function (): void {
            $key = 'login-failed:'.request()->ip();
            RateLimiter::hit($key, 300);
            $this->securityEvent(RateLimiter::attempts($key) >= 5 ? 'login_failed_repeatedly' : 'login_failed', 'warning');
        });
        Event::listen(Logout::class, fn (Logout $event) => $this->securityEvent('logout', 'info', $event->user?->id));
        Event::listen(PasswordUpdatedViaController::class, fn ($event) => $this->securityEvent('password_changed', 'info', $event->user->id));
        Event::listen(TwoFactorAuthenticationEnabled::class, fn ($event) => $this->securityEvent('mfa_enabled', 'info', $event->user->id));
        Event::listen(TwoFactorAuthenticationDisabled::class, fn ($event) => $this->securityEvent('mfa_disabled', 'warning', $event->user->id));
        Event::listen(TwoFactorAuthenticationFailed::class, function ($event): void {
            $key = 'mfa-failed:'.$event->user->id;
            RateLimiter::hit($key, 300);
            $this->securityEvent(RateLimiter::attempts($key) >= 3 ? 'mfa_failed_repeatedly' : 'mfa_failed', 'warning', $event->user->id);
        });
    }

    private function securityEvent(string $type, string $severity, ?string $userId = null): void
    {
        try {
            SecurityEvent::create([
                'user_id' => $userId, 'event_type' => $type, 'severity' => $severity,
                'ip_address' => request()?->ip(), 'user_agent' => request()?->userAgent(),
                'context' => [], 'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Security logging must not expose or interrupt authentication during bootstrap.
        }
    }
}
