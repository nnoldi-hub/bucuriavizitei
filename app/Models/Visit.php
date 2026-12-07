<?php

namespace App\Models;

use App\Enums\VisitStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Visit extends Model
{
    protected $fillable = [
        'campaign_id', 'visitee_id', 'visit_group_id', 'scheduled_at', 'status',
        'objectives', 'objective_met', 'needs_help', 'needs_transport', 'report',
        'completed_at', 'notified_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
            'notified_at' => 'datetime',
            'objective_met' => 'boolean',
            'needs_help' => 'boolean',
            'needs_transport' => 'boolean',
            'status' => VisitStatus::class,
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function visitee(): BelongsTo
    {
        return $this->belongsTo(Visitee::class);
    }

    public function visitGroup(): BelongsTo
    {
        return $this->belongsTo(VisitGroup::class);
    }

    public function markCompleted(array $data = []): void
    {
        $this->update([
            'status' => VisitStatus::Efectuata,
            'completed_at' => now(),
            'report' => $data['report'] ?? null,
            'objective_met' => $data['objective_met'] ?? null,
            'needs_help' => (bool) ($data['needs_help'] ?? false),
            'needs_transport' => (bool) ($data['needs_transport'] ?? false),
        ]);

        // Frații tineri din echipă: vizita se trece în parcursul lor de instruire
        app(\App\Services\TrainingLog::class)->fromVisit($this->loadMissing(['visitGroup.members', 'visitee']));

        // Nevoile raportate devin sarcini de urmărit (o singură dată pe vizită)
        if ($this->needs_transport && ! $this->needs()->where('type', \App\Enums\NeedType::Transport->value)->exists()) {
            $this->needs()->create([
                'visitee_id' => $this->visitee_id,
                'type' => \App\Enums\NeedType::Transport,
                'description' => 'Raportat la vizită'.($this->report ? ': '.$this->report : ''),
            ]);
        }
        if ($this->needs_help && ! $this->needs()->where('type', '!=', \App\Enums\NeedType::Transport->value)->exists()) {
            $this->needs()->create([
                'visitee_id' => $this->visitee_id,
                'type' => \App\Enums\NeedType::tryFrom($data['help_type'] ?? '') ?? \App\Enums\NeedType::Altul,
                'description' => $data['help_details'] ?? ($this->report ?: 'Are nevoie de ajutor (raportat la vizită)'),
            ]);
        }
    }

    public function needs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Need::class);
    }
}
