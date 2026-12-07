<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** O familie din congregație (sau o persoană care locuiește singură). */
class Household extends Model
{
    protected $fillable = ['name', 'service_group_id', 'address', 'elder_id'];

    public function members(): HasMany
    {
        return $this->hasMany(Publisher::class)->orderByDesc('birth_date');
    }

    public function serviceGroup(): BelongsTo
    {
        return $this->belongsTo(ServiceGroup::class);
    }

    public function elder(): BelongsTo
    {
        return $this->belongsTo(Publisher::class, 'elder_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ShepherdingContact::class)->orderByDesc('contacted_on');
    }

    public function membersLabel(): string
    {
        return $this->members->where('active', true)->map(fn ($p) => $p->first_name)->implode(', ');
    }
}
