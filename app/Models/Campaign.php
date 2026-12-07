<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    protected $fillable = ['name', 'starts_on', 'ends_on', 'status', 'notes'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'status' => CampaignStatus::class,
        ];
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    /** Campania „curentă”: cea care cuprinde ziua de azi, altfel următoarea, altfel ultima. */
    public static function current(): ?self
    {
        $today = now()->toDateString();

        return static::whereDate('starts_on', '<=', $today)->whereDate('ends_on', '>=', $today)->orderByDesc('starts_on')->first()
            ?? static::whereDate('starts_on', '>', $today)->orderBy('starts_on')->first()
            ?? static::orderByDesc('starts_on')->first();
    }
}
