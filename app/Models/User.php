<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable, UsesUuid;

    protected $fillable = ['person_id', 'email', 'password', 'status', 'last_login_at'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function organizationAccess(): HasMany
    {
        return $this->hasMany(UserOrganizationAccess::class);
    }

    public function isSuperadmin(): bool
    {
        return $this->organizationAccess()->where('role', 'SUPERADMIN')->where('is_active', true)->exists();
    }

    public function hasRole(string $role): bool
    {
        return $this->organizationAccess()->where('role', $role)->where('is_active', true)->exists();
    }

    public function accessibleOrganizations(): Builder
    {
        if ($this->isSuperadmin() || $this->hasRole('PC_BPH')) {
            return Organization::query();
        }

        $ids = $this->organizationAccess()
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', today()))
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', today()))
            ->pluck('organization_id');

        return Organization::query()->whereIn('id', $ids);
    }

    public function canManageOrganization(Organization $organization): bool
    {
        if ($this->isSuperadmin()) {
            return true;
        }

        if ($this->hasRole('PC_BPH')) {
            $bodies = $this->organizationAccess()->where('role', 'PC_BPH')->where('is_active', true)
                ->with('organization')->get()->pluck('organization.body');

            return $bodies->contains($organization->body) || $organization->body === 'BERSAMA';
        }

        return $this->organizationAccess()->where('organization_id', $organization->id)
            ->where('role', 'ORG_ADMIN')->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', today()))->exists();
    }

    public function manageableOrganizations(): Builder
    {
        if ($this->isSuperadmin()) {
            return Organization::query();
        }

        if ($this->hasRole('PC_BPH')) {
            $bodies = $this->organizationAccess()->where('role', 'PC_BPH')->where('is_active', true)
                ->with('organization')->get()->pluck('organization.body');

            return Organization::query()->where(fn ($query) => $query->whereIn('body', $bodies)->orWhere('body', 'BERSAMA'));
        }

        $ids = $this->organizationAccess()->where('role', 'ORG_ADMIN')->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', today()))
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', today()))
            ->pluck('organization_id');

        return Organization::query()->whereIn('id', $ids);
    }

    public function memberOrganizations(): Builder
    {
        if ($this->isSuperadmin() || $this->hasRole('PC_BPH')) {
            return $this->accessibleOrganizations();
        }

        $ids = $this->accessibleOrganizations()->pluck('id');
        $adminIds = $this->manageableOrganizations()->pluck('id');

        return Organization::query()->whereIn('id', $ids->merge($this->descendantOrganizationIds($adminIds))->unique());
    }

    public function manageableMemberOrganizations(): Builder
    {
        if ($this->isSuperadmin() || $this->hasRole('PC_BPH')) {
            return $this->manageableOrganizations();
        }

        $ids = $this->manageableOrganizations()->pluck('id');

        return Organization::query()->whereIn('id', $ids->merge($this->descendantOrganizationIds($ids))->unique());
    }

    public function canManageMemberOrganization(Organization $organization): bool
    {
        return $this->manageableMemberOrganizations()->whereKey($organization->id)->exists();
    }

    private function descendantOrganizationIds(Collection $parentIds): Collection
    {
        $descendants = collect();
        foreach (Organization::whereIn('id', $parentIds)->get(['id', 'body'])->groupBy('body') as $body => $roots) {
            $pending = $roots->pluck('id');
            while ($pending->isNotEmpty()) {
                $pending = Organization::where('body', $body)->whereIn('parent_id', $pending)
                    ->pluck('id')->diff($descendants);
                $descendants = $descendants->merge($pending);
            }
        }

        return $descendants;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
