<?php

namespace App\Support;

use App\Models\Need;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitGroup;
use Illuminate\Database\Eloquent\Builder;

/**
 * Cine ce vede și ce poate modifica.
 *  - Admin / coordonator: vede și modifică tot.
 *  - Supraveghetor / asistent: VEDE toată congregația, dar MODIFICĂ doar în grupa (grupele) lui
 *    și vizitele făcute de echipele grupei lui (chiar dacă sunt la vârstnici din altă grupă).
 */
class Access
{
    protected static ?array $cache = null;

    protected static ?array $teamCache = null;

    public static function user(): ?User
    {
        return auth()->user();
    }

    public static function isCoordinator(): bool
    {
        return (bool) static::user()?->isCoordinator();
    }

    public static function isLimited(): bool
    {
        return static::user() !== null && ! static::isCoordinator();
    }

    /** Bătrân (după fișa de vestitor). Administratorul are acces la modulele bătrânilor. */
    public static function isElder(): bool
    {
        $u = static::user();

        return (bool) ($u?->isAdmin() || $u?->publisher?->isElder());
    }

    public static function isServant(): bool
    {
        return (bool) static::user()?->publisher?->isServant();
    }

    public static function myPublisherId(): ?int
    {
        return static::user()?->publisher?->id;
    }

    /** @return array<int,int> grupele de serviciu ale supraveghetorului */
    public static function groupIds(): array
    {
        return static::$cache ??= (static::user()?->overseenGroupIds() ?? []);
    }

    /** Prima grupă proprie (pentru filtrele implicite). */
    public static function myGroupId(): ?int
    {
        return static::isLimited() ? (static::groupIds()[0] ?? null) : null;
    }

    /** @return array<int,int> echipele din grupele lui */
    public static function myTeamIds(): array
    {
        return static::$teamCache ??= VisitGroup::whereIn('service_group_id', static::groupIds() ?: [0])->pluck('id')->all();
    }

    public static function ownsGroup(?int $serviceGroupId): bool
    {
        return static::isCoordinator() || ($serviceGroupId && in_array($serviceGroupId, static::groupIds(), true));
    }

    public static function canManageVisit(Visit $visit): bool
    {
        return static::isCoordinator()
            || static::ownsGroup($visit->visitee?->service_group_id)
            || ($visit->visit_group_id && in_array($visit->visit_group_id, static::myTeamIds(), true));
    }

    public static function canManageNeed(Need $need): bool
    {
        return static::isCoordinator()
            || static::ownsGroup($need->service_group_id)
            || ($need->assignee && static::ownsGroup($need->assignee->service_group_id));
    }

    /** Restrânge la grupa proprie (folosit la formulare, statistici „grupa mea”). */
    public static function scopeByGroup(Builder $query, string $column = 'service_group_id'): Builder
    {
        return static::isLimited() ? $query->whereIn($query->qualifyColumn($column), static::groupIds() ?: [0]) : $query;
    }

    /** Vizitele „mele”: la vârstnicii grupei mele SAU făcute de echipele grupei mele. */
    public static function scopeMyVisits(Builder $query): Builder
    {
        if (! static::isLimited()) {
            return $query;
        }

        return $query->where(fn ($q) => $q
            ->whereHas('visitee', fn ($v) => $v->whereIn('service_group_id', static::groupIds() ?: [0]))
            ->orWhereIn('visit_group_id', static::myTeamIds() ?: [0]));
    }

    /** Compatibilitate cu codul vechi. */
    public static function scopeVisits(Builder $query): Builder
    {
        return static::scopeMyVisits($query);
    }
}
