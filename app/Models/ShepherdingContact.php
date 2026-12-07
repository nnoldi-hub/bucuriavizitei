<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Contact scurt de păstorire: doar data, felul și bătrânul – fără conținut. */
class ShepherdingContact extends Model
{
    public const KINDS = [
        'intrunire' => 'Discuție la întrunire',
        'predicare' => 'Împreună în lucrarea de predicare',
        'telefon' => 'Telefon / mesaj',
        'vizita' => 'Vizită de păstorire',
        'altul' => 'Altă ocazie',
    ];

    protected $fillable = ['household_id', 'elder_id', 'contacted_on', 'kind', 'created_by'];

    protected function casts(): array
    {
        return ['contacted_on' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(fn (ShepherdingContact $c) => $c->created_by ??= auth()->id());
    }

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function elder(): BelongsTo
    {
        return $this->belongsTo(Publisher::class, 'elder_id');
    }
}
