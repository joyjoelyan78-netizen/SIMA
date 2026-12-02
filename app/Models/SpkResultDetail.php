<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpkResultDetail extends Model
{
    protected $table = 'spk_result_details';

    protected $fillable = ['spk_result_id', 'spk_run_criterion_id', 'raw_value', 'normalized', 'weighted'];

    protected function casts(): array
    {
        return [
            'raw_value' => 'float',
            'normalized' => 'float',
            'weighted' => 'float',
        ];
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(SpkResult::class, 'spk_result_id');
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(SpkRunCriterion::class, 'spk_run_criterion_id');
    }
}
