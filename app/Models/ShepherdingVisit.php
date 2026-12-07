<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Vizită de păstorire. Se păstrează DOAR date organizatorice (cine, când, cu cine, dacă a avut loc),
 * niciodată conținutul discuției.
 */
class ShepherdingVisit extends Model
{
    public const STATUSES = ['planificata' => 'Planificată', 'efectuata' => 'A avut loc', 'anulata' => 'Anulată'];

    protected $fillable = [
        'publisher_id', 'with_family', 'elder_id', 'companion_id', 'scheduled_at', 'duration_minutes',
        'companion_prepares_idea', 'companion_closes_prayer', 'status', 'held_at',
        'follow_up_needed', 'follow_up_on', 'debrief_done', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'with_family' => 'boolean',
            'scheduled_at' => 'datetime',
            'held_at' => 'datetime',
            'follow_up_on' => 'date',
            'companion_prepares_idea' => 'boolean',
            'companion_closes_prayer' => 'boolean',
            'follow_up_needed' => 'boolean',
            'debrief_done' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (ShepherdingVisit $v) => $v->created_by ??= auth()->id());

        static::saving(function (ShepherdingVisit $v) {
            if ($v->status === 'efectuata' && ! $v->held_at) {
                $v->held_at = $v->scheduled_at && $v->scheduled_at->isPast() ? $v->scheduled_at : now();
            }
        });

        // Slujitorul auxiliar care a însoțit vizita: se trece în parcursul lui de instruire
        static::saved(function (ShepherdingVisit $v) {
            if ($v->status === 'efectuata' && $v->companion_id) {
                app(\App\Services\TrainingLog::class)->fromShepherding($v);
            }
            // vizita intră și în „ultimul contact” al familiei
            if ($v->status === 'efectuata' && ($hid = $v->publisher?->household_id)) {
                ShepherdingContact::firstOrCreate(
                    ['household_id' => $hid, 'kind' => 'vizita', 'contacted_on' => ($v->held_at ?? now())->toDateString()],
                    ['elder_id' => $v->elder_id],
                );
            }
        });
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    public function elder(): BelongsTo
    {
        return $this->belongsTo(Publisher::class, 'elder_id');
    }

    public function companion(): BelongsTo
    {
        return $this->belongsTo(Publisher::class, 'companion_id');
    }

    /** Bătrânii văd toate vizitele; slujitorii auxiliari doar pe cele la care sunt însoțitori. */
    public function scopeVisibleTo(Builder $q): Builder
    {
        if (\App\Support\Access::isElder()) {
            return $q;
        }

        return $q->where('companion_id', \App\Support\Access::myPublisherId() ?? 0);
    }

    public function visitedLabel(): string
    {
        return ($this->with_family ? 'Familia ' : '').$this->publisher?->full_name;
    }
}
