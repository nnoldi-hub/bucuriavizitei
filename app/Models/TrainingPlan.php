<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Parcursul de instruire al unui frate tânăr capabil. */
class TrainingPlan extends Model
{
    protected $fillable = ['publisher_id', 'mentor_id', 'started_on', 'areas', 'goals', 'active'];

    protected function casts(): array
    {
        return ['started_on' => 'date', 'areas' => 'array', 'active' => 'boolean'];
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(Publisher::class, 'mentor_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(TrainingActivity::class)->orderByDesc('done_on');
    }

    /** Bătrânii văd toate; un îndrumător (ex. slujitor) doar fratele pe care îl îndrumă. */
    public function scopeVisibleTo(Builder $q): Builder
    {
        if (\App\Support\Access::isElder()) {
            return $q;
        }

        return $q->where('mentor_id', \App\Support\Access::myPublisherId() ?? 0);
    }

    /** @return array<string,int> număr de activități pe domeniu în ultimele 12 luni */
    public function progress(): array
    {
        return $this->activities()->where('done_on', '>=', now()->subYear())
            ->selectRaw('area, COUNT(*) as total')->groupBy('area')->pluck('total', 'area')
            ->map(fn ($v) => (int) $v)->all();
    }
}
