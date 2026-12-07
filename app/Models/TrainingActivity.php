<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingActivity extends Model
{
    public const SOURCES = ['manual' => 'Adăugat de îndrumător', 'pastorire' => 'Vizită de păstorire', 'vizita' => 'Vizită de încurajare', 'nevoie' => 'Ajutor practic'];

    protected $fillable = ['training_plan_id', 'done_on', 'area', 'description', 'feedback', 'source', 'source_id'];

    protected function casts(): array
    {
        return ['done_on' => 'date'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(TrainingPlan::class, 'training_plan_id');
    }

    public function areaLabel(): string
    {
        return config("vizite.training_areas.{$this->area}", $this->area);
    }
}
