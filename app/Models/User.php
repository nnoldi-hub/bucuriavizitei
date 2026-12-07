<?php

namespace App\Models;

use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function publisher(): HasOne
    {
        return $this->hasOne(Publisher::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isCoordinator(): bool
    {
        return in_array($this->role, [UserRole::Admin, UserRole::Coordonator], true);
    }

    /**
     * Etapa 1: doar admin și coordonator intră în panoul /admin.
     * Vestitorii vor avea propriul panou într-o etapă următoare.
     */
    /** Grupele de serviciu în care e supraveghetor sau asistent (după fișa lui de vestitor). */
    public function overseenGroupIds(): array
    {
        $publisherId = $this->publisher?->id;
        if (! $publisherId) {
            return [];
        }

        $ids = ServiceGroup::where('overseer_id', $publisherId)->orWhere('assistant_id', $publisherId)
            ->pluck('id')->all();

        // Bătrânii și slujitorii auxiliari îl ajută pe supraveghetor în grupa lor
        $p = $this->publisher;
        if ($p->privilege && $p->service_group_id) {
            $ids[] = $p->service_group_id;
        }

        return array_values(array_unique($ids));
    }

    /** Admin și coordonator văd tot; supraveghetorul doar grupa lui. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isCoordinator()
            || ($this->role === UserRole::Supraveghetor && $this->publisher?->active);
    }
}
