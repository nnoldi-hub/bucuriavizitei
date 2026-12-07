<?php

namespace App\Models;

use App\Enums\PreferredTime;
use App\Enums\VisiteeType;
use App\Enums\VisitStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Persoana sau familia vizitată. */
class Visitee extends Model
{
    protected $fillable = [
        'service_group_id', 'type', 'name', 'phone', 'address', 'city', 'zone', 'latitude', 'longitude',
        'preferred_time', 'visit_frequency_days', 'objectives', 'active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => VisiteeType::class,
            'preferred_time' => PreferredTime::class,
            'active' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function serviceGroup(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ServiceGroup::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Publisher::class, 'visitee_members')->withTimestamps();
    }

    public function excludedPublishers(): BelongsToMany
    {
        return $this->belongsToMany(Publisher::class, 'visitee_exclusions')
            ->withPivot('reason')->withTimestamps();
    }

    public function needs(): HasMany
    {
        return $this->hasMany(Need::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function lastCompletedVisit(): HasOne
    {
        return $this->hasOne(Visit::class)
            ->where('status', VisitStatus::Efectuata->value)
            ->latestOfMany('completed_at');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    public function daysSinceLastVisit(): ?int
    {
        $last = $this->lastCompletedVisit?->completed_at;

        return $last ? (int) $last->diffInDays(now()) : null;
    }

    public function fullAddress(): string
    {
        return collect([$this->address, $this->city, 'România'])->filter()->implode(', ');
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /** Link Waze: cu coordonate dacă există, altfel după adresă. */
    public function wazeUrl(): ?string
    {
        if ($this->hasLocation()) {
            return "https://waze.com/ul?ll={$this->latitude},{$this->longitude}&navigate=yes";
        }

        return $this->address ? 'https://waze.com/ul?q='.rawurlencode($this->fullAddress()).'&navigate=yes' : null;
    }

    public function mapsUrl(): ?string
    {
        if ($this->hasLocation()) {
            return "https://www.google.com/maps/search/?api=1&query={$this->latitude},{$this->longitude}";
        }

        return $this->address ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->fullAddress()) : null;
    }
}
