<?php

namespace App\Models;

use App\Enums\NeedStatus;
use App\Enums\NeedType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** O nevoie apărută la o vizită, urmărită până se rezolvă. */
class Need extends Model
{
    protected $fillable = [
        'visitee_id', 'visit_id', 'service_group_id', 'type', 'description',
        'assigned_publisher_id', 'due_on', 'status', 'resolved_at', 'resolution', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => NeedType::class,
            'status' => NeedStatus::class,
            'due_on' => 'date',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Need $n) {
            $n->service_group_id ??= $n->visitee?->service_group_id;
            if (! \App\Support\Features::simple()) {
                $n->due_on ??= now()->addDays(7);
            }
            $n->created_by ??= auth()->id();
        });
    }

    public function visitee(): BelongsTo
    {
        return $this->belongsTo(Visitee::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function serviceGroup(): BelongsTo
    {
        return $this->belongsTo(ServiceGroup::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Publisher::class, 'assigned_publisher_id');
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('status', NeedStatus::openValues());
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, [NeedStatus::Deschisa, NeedStatus::InLucru], true)
            && $this->due_on && $this->due_on->isPast() && ! $this->due_on->isToday();
    }

    public function resolve(?string $resolution = null): void
    {
        $this->update(['status' => NeedStatus::Rezolvata, 'resolved_at' => now(), 'resolution' => $resolution]);
        app(\App\Services\TrainingLog::class)->fromNeed($this);
    }
}
