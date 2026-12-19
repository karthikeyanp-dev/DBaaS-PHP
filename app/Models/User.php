<?php

namespace App\Models;

use App\Auth\Role;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * A person who signs in at /admin. People are switched off, never deleted, so their name stays with what they changed
 * (docs/decisions.md, "Sign-in and people"). The role and switching off are never mass-assigned.
 *
 * @property Role $role
 * @property Carbon|null $switched_off_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, InteractsWithAppAuthentication, Notifiable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'role' => 'editor',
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
            'role' => Role::class,
            'switched_off_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isSwitchedOff(): bool
    {
        return $this->switched_off_at !== null;
    }

    public function hasApp(): bool
    {
        return filled($this->getAppAuthenticationSecret());
    }

    /**
     * Read again at every request by the session guard, so switching somebody off counts at once.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return ! $this->isSwitchedOff();
    }
}
