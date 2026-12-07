<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Grupă de serviciu (supraveghetor + asistent). */
class ServiceGroup extends Model
{
    protected $fillable = ['name', 'overseer_id', 'assistant_id', 'sort', 'notes'];

    public function overseer(): BelongsTo
    {
        return $this->belongsTo(Publisher::class, 'overseer_id');
    }

    public function assistant(): BelongsTo
    {
        return $this->belongsTo(Publisher::class, 'assistant_id');
    }

    /** Grupele vecine (relație în ambele sensuri – vezi syncNeighbors). */
    public function neighbors(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(ServiceGroup::class, 'service_group_neighbors', 'service_group_id', 'neighbor_id');
    }

    /** Salvează vecinii simetric: dacă 3 e vecină cu 4, și 4 e vecină cu 3. */
    public function syncNeighbors(array $ids): void
    {
        $ids = array_values(array_diff(array_map('intval', $ids), [$this->id]));
        $old = $this->neighbors()->pluck('service_groups.id')->all();

        $this->neighbors()->sync($ids);
        foreach ($ids as $id) {
            static::find($id)?->neighbors()->syncWithoutDetaching([$this->id]);
        }
        foreach (array_diff($old, $ids) as $id) {
            static::find($id)?->neighbors()->detach($this->id);
        }
    }

    public function publishers(): HasMany
    {
        return $this->hasMany(Publisher::class);
    }

    public function visitees(): HasMany
    {
        return $this->hasMany(Visitee::class);
    }

    public function needs(): HasMany
    {
        return $this->hasMany(Need::class);
    }

    public function visitGroups(): HasMany
    {
        return $this->hasMany(VisitGroup::class);
    }

    /** Găsește sau creează grupa după nume („Grupa 4”, „grupa 4”, „4”). */
    public static function findOrCreateByName(?string $name): ?self
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $name));
        if ($name === '' || preg_match('/^(nerepartizat|-)/iu', $name)) {
            return null;
        }
        if (ctype_digit($name)) {
            $name = "Grupa {$name}";
        }

        return static::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first()
            ?? static::create(['name' => $name, 'sort' => (int) preg_replace('/\D/', '', $name) ?: 99]);
    }
}
