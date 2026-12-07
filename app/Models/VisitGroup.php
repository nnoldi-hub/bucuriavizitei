<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\GroupType;
use App\Enums\PreferredTime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Grupă de vizitare: cuplu, doi frați, două surori… */
class VisitGroup extends Model
{
    protected $fillable = [
        'service_group_id', 'name', 'type', 'zone', 'max_visits_per_campaign', 'available_days',
        'preferred_time', 'active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => GroupType::class,
            'preferred_time' => PreferredTime::class,
            'available_days' => 'array',
            'active' => 'boolean',
        ];
    }

    public function serviceGroup(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ServiceGroup::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Publisher::class, 'visit_group_members')->withTimestamps();
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    /** Absențele membrilor care ating perioada dată. */
    public function absencesBetween(\Carbon\CarbonInterface $start, \Carbon\CarbonInterface $end): \Illuminate\Support\Collection
    {
        return Absence::whereIn('publisher_id', $this->members->pluck('id'))->overlapping($start, $end)->get();
    }

    public function hasCar(): bool
    {
        return $this->members->contains(fn (Publisher $p) => $p->has_car);
    }

    public function effectiveZone(): ?string
    {
        return $this->zone ?: $this->members->first()?->zone;
    }

    public function membersLabel(): string
    {
        return $this->members->map(fn (Publisher $p) => $p->full_name)->implode(' & ');
    }

    /** Deduce tipul grupei din membri (și numele, dacă lipsește). */
    public static function detectType(iterable $members): ?GroupType
    {
        $members = collect($members);
        $men = $members->where('gender', Gender::Frate)->count();
        $women = $members->where('gender', Gender::Sora)->count();

        if ($members->isEmpty()) {
            return null;
        }
        if ($members->count() === 1) {
            return $men ? GroupType::Frate : GroupType::Sora;
        }
        if ($women === 0) {
            return GroupType::DoiFrati;
        }
        if ($men === 0) {
            return GroupType::DouaSurori;
        }

        // mixt: e cuplu doar dacă sunt exact 2 și sunt soți
        if ($members->count() === 2) {
            [$a, $b] = $members->values()->all();
            if ($a->spouse_id === $b->id || $b->spouse_id === $a->id) {
                return GroupType::Cuplu;
            }
        }

        return GroupType::Mixt;
    }

    public function refreshComposition(): void
    {
        $this->load('members');
        $type = static::detectType($this->members);

        $name = $this->name;
        if (blank($name)) {
            $name = $type === GroupType::Cuplu
                ? 'Familia '.$this->members->first()->last_name
                : $this->membersLabel();
        }

        // grupa de serviciu = cea mai frecventă printre membri
        $serviceGroup = $this->members->pluck('service_group_id')->filter()->countBy()->sortDesc()->keys()->first();

        $this->updateQuietly(['type' => $type, 'name' => $name, 'service_group_id' => $serviceGroup ?? $this->service_group_id]);
    }
}
