<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\MemberRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'current_organization_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $with = ['activeOrganization', 'organizations'];

    protected $appends = ['current_organization'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(JoinRequest::class);
    }

    /**
     * @return BelongsToMany<Organization, $this>
     */
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'memberships')->withPivot('role')->withTimestamps();
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function activeOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'current_organization_id');
    }

    /**
     * Switch the user's current organization context.
     */
    public function switchOrganization(int $organizationId): bool
    {
        if (! $this->organizations()->where('organization_id', $organizationId)->exists()) {
            return false;
        }

        return $this->forceFill([
            'current_organization_id' => $organizationId,
        ])->save();
    }

    /**
     * Determine if the user belongs to the given organization.
     */
    public function belongsToOrganization(Organization $organization): bool
    {
        return $this->organizations()->where('organization_id', $organization->id)->exists();
    }

    /**
     * Determine if the user has any of the given roles in the organization.
     *
     * @param  array<int, MemberRole>  $roles
     */
    public function hasOrganizationRole(Organization $organization, array $roles): bool
    {
        return $this->memberships()
            ->where('organization_id', $organization->id)
            ->whereIn('role', array_map(fn (MemberRole $role) => $role->value, $roles))
            ->exists();
    }

    /**
     * Get the user's role in the given organization.
     */
    public function organizationRole(Organization $organization): ?MemberRole
    {
        $membership = $this->memberships()
            ->where('organization_id', $organization->id)
            ->first();

        return $membership?->role;
    }

    public function getCurrentOrganizationAttribute()
    {
        return $this->activeOrganization;
    }
}
