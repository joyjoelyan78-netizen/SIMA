<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpkCriterion extends Model
{
    protected $table = 'spk_criteria';

    protected $fillable = ['spk_scheme_id', 'code', 'name', 'weight', 'type', 'formula_note', 'sort_order'];

    protected function casts(): array
    {
        return [
            'weight' => 'float',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(SpkScheme::class, 'spk_scheme_id');
    }
}
