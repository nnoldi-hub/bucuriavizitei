<?php

namespace App\Models;

use App\Enums\Gender;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Notifications\Notifiable;

class Publisher extends Model
{
    use Notifiable;

    protected $fillable = [
        'user_id', 'service_group_id', 'household_id', 'first_name', 'last_name', 'gender', 'privilege', 'birth_date', 'visits_mode', 'phone', 'email',
        'address', 'city', 'zone', 'family', 'spouse_id',
        'has_car', 'can_visit', 'is_elderly', 'active', 'notes',
    ];

    protected $appends = ['full_name'];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'privilege' => \App\Enums\Privilege::class,
            'birth_date' => 'date',
            'has_car' => 'boolean',
            'can_visit' => 'boolean',
            'is_elderly' => 'boolean',
            'active' => 'boolean',
        ];
    }

    public const VISITS_MODES = [
        'auto' => 'Automat (după vârstă)',
        'da' => 'Da, indiferent de vârstă',
        'nu' => 'Nu',
    ];

    protected static function booted(): void
    {
        // „Vârstnic” se calculează: peste X ani (config/vizite.php) sau setat manual
        static::saving(function (Publisher $p) {
            $p->is_elderly = $p->computeElderly();
        });

        // La ștergere definitivă: închide întâi fișa de vizitare și grupele lui
        static::deleting(function (Publisher $p) {
            if ($p->active) {
                app(\App\Services\PublisherRemoval::class)->remove($p, 'altul', 'șters din aplicație');
            }
        });
    }

    public function computeElderly(): bool
    {
        return match ($this->visits_mode ?? 'auto') {
            'da' => true,
            'nu' => false,
            default => $this->birth_date
                ? $this->birth_date->age >= (int) config('vizite.elderly_age', 70)
                : (bool) $this->is_elderly,
        };
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date?->age;
    }

    public function household(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function isElder(): bool
    {
        return $this->privilege === \App\Enums\Privilege::Batran;
    }

    public function isServant(): bool
    {
        return $this->privilege === \App\Enums\Privilege::Slujitor;
    }

    public function trainingPlan(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(TrainingPlan::class)->where('active', true)->latestOfMany();
    }

    public function shepherdingVisits(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ShepherdingVisit::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    /** Ex.: „Fr. Ion Popescu” / „Sr. Maria Popescu” */
    public function getTitledNameAttribute(): string
    {
        return ($this->gender === Gender::Sora ? 'Sr. ' : 'Fr. ').$this->full_name;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function serviceGroup(): BelongsTo
    {
        return $this->belongsTo(ServiceGroup::class);
    }

    public function absences(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Absence::class)->orderBy('starts_on');
    }

    /** Absența de azi (dacă există). */
    public function currentAbsence(): ?Absence
    {
        return $this->absences->first(fn (Absence $a) => $a->covers(now()));
    }

    public function spouse(): BelongsTo
    {
        return $this->belongsTo(Publisher::class, 'spouse_id');
    }

    public function visitGroups(): BelongsToMany
    {
        return $this->belongsToMany(VisitGroup::class, 'visit_group_members')->withTimestamps();
    }

    public function visitees(): BelongsToMany
    {
        return $this->belongsToMany(Visitee::class, 'visitee_members')->withTimestamps();
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    public function scopeVisitors(Builder $q): Builder
    {
        return $q->where('active', true)->where('can_visit', true);
    }

    /** Leagă doi vestitori ca soți (în ambele sensuri). */
    public function marry(?Publisher $spouse): void
    {
        if ($this->spouse_id && $this->spouse_id !== $spouse?->id) {
            Publisher::whereKey($this->spouse_id)->update(['spouse_id' => null]);
        }

        $this->update(['spouse_id' => $spouse?->id]);
        $spouse?->update(['spouse_id' => $this->id]);
    }
}
