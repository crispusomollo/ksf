<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasApiTokens, Notifiable;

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
        ];
    }


    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    public function entityRoles()
    {
        return $this->hasMany(EntityUserRole::class);
    }

    public function isGroupAdmin(): bool
    {
        return $this->entityRoles()->where('role', 'group_admin')->exists();
    }

    public function accessibleEntityIds(): array
    {
        if ($this->isGroupAdmin()) {
            return Entity::where('is_active', true)->pluck('id')->all();
        }

        return $this->entityRoles()
            ->whereNotNull('entity_id')
            ->pluck('entity_id')
            ->unique()
            ->values()
            ->all();
    }

    public function canPostToEntity(int $entityId): bool
    {
        if ($this->isGroupAdmin()) {
            return true;
        }

        return $this->entityRoles()
            ->where('entity_id', $entityId)
            ->whereIn('role', ['entity_manager', 'finance_officer'])
            ->exists();
    }

    public function hasEntityRole(int $entityId, array $roles): bool
    {
        if ($this->isGroupAdmin()) {
            return true;
        }

        return $this->entityRoles()
            ->where('entity_id', $entityId)
            ->whereIn('role', $roles)
            ->exists();
    }

    public function canConfigureEntity(int $entityId): bool
    {
        return $this->hasEntityRole($entityId, ['entity_manager']);
    }

    public function canManageOperations(int $entityId): bool
    {
        return $this->hasEntityRole($entityId, ['entity_manager', 'clerk']);
    }

    public function canRecordPayments(int $entityId): bool
    {
        return $this->hasEntityRole($entityId, ['entity_manager', 'finance_officer', 'cashier']);
    }

}
