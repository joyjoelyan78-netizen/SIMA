<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpkRunCriterion extends Model
{
    protected $table = 'spk_run_criteria';

    protected $fillable = ['spk_run_id', 'spk_criterion_id', 'code', 'name', 'weight', 'type', 'sort_order'];

    protected function casts(): array
    {
        return [
            'weight' => 'float',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(SpkRun::class, 'spk_run_id');
    }
}
