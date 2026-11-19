<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\RoleAccess;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasFullAccess(): bool
    {
        return $this->isSuperAdmin() || $this->isAdmin();
    }

    public function isRegional(): bool
    {
        return in_array($this->role, RoleAccess::REGIONAL_ROLES, true);
    }

    public function roleLabel(): string
    {
        return RoleAccess::roleLabel($this->role);
    }

    public function wilayah(): ?string
    {
        return RoleAccess::wilayahForRole($this->role);
    }

    public function allowedBranches(): ?array
    {
        return RoleAccess::allowedBranchesForRole($this->role);
    }

    public function canAccessRoute(?string $routeName): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->isAdmin()) {
            return ! in_array($routeName, RoleAccess::SUPER_ADMIN_ONLY_ROUTES, true);
        }

        if ($this->isRegional()) {
            return in_array($routeName, RoleAccess::REGIONAL_ALLOWED_ROUTES, true);
        }

        return false;
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
}
