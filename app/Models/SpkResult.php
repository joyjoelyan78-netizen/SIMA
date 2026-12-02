<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpkResult extends Model
{
    protected $table = 'spk_results';

    protected $fillable = ['spk_run_id', 'spk_alternative_id', 'is_complete', 'missing_note', 'preference', 'rank', 'is_tied'];

    protected function casts(): array
    {
        return [
            'is_complete' => 'boolean',
            'is_tied' => 'boolean',
            'preference' => 'float',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(SpkRun::class, 'spk_run_id');
    }

    public function alternative(): BelongsTo
    {
        return $this->belongsTo(SpkAlternative::class, 'spk_alternative_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(SpkResultDetail::class, 'spk_result_id');
    }
}
