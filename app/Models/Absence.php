<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Perioadă în care un vestitor nu poate face vizite. */
class Absence extends Model
{
    protected $fillable = ['publisher_id', 'starts_on', 'ends_on', 'reason'];

    /** Câte vizite programate au fost semnalate la ultima salvare. */
    public int $flagged = 0;

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    protected static function booted(): void
    {
        // Vizitele deja programate în perioada absenței → „Echipa nu poate ajunge”, ca să le dai altei echipe
        static::saved(function (Absence $a) {
            $a->flagged = $a->flagAffectedVisits();
        });
    }

    /** @return int câte vizite au fost semnalate */
    public function flagAffectedVisits(): int
    {
        $groupIds = \Illuminate\Support\Facades\DB::table('visit_group_members')
            ->where('publisher_id', $this->publisher_id)->pluck('visit_group_id');

        return Visit::whereIn('visit_group_id', $groupIds)
            ->whereIn('status', [\App\Enums\VisitStatus::Programata->value, \App\Enums\VisitStatus::Reprogramata->value])
            ->whereBetween('scheduled_at', [$this->starts_on->copy()->startOfDay(), $this->ends_on->copy()->endOfDay()])
            ->update([
                'status' => \App\Enums\VisitStatus::NuPotAjunge->value,
                'unable_reason' => ($this->publisher?->full_name ?? 'Un membru').' e plecat '.$this->label(),
            ]);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    /** Absențe care se suprapun cu perioada [start, end]. */
    public function scopeOverlapping(Builder $q, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $q->whereDate('starts_on', '<=', $end)->whereDate('ends_on', '>=', $start);
    }

    public function covers(CarbonInterface $day): bool
    {
        return $day->betweenIncluded($this->starts_on->copy()->startOfDay(), $this->ends_on->copy()->endOfDay());
    }

    public function label(): string
    {
        return $this->starts_on->format('d.m').'–'.$this->ends_on->format('d.m.Y').($this->reason ? " ({$this->reason})" : '');
    }
}
