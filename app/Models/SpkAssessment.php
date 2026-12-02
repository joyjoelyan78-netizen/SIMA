<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpkAssessment extends Model
{
    protected $table = 'spk_assessments';

    protected $fillable = ['spk_run_id', 'spk_alternative_id', 'spk_run_criterion_id', 'value', 'source_note'];

    protected function casts(): array
    {
        return [
            'value' => 'float',
        ];
    }

    public function alternative(): BelongsTo
    {
        return $this->belongsTo(SpkAlternative::class, 'spk_alternative_id');
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(SpkRunCriterion::class, 'spk_run_criterion_id');
    }
}
