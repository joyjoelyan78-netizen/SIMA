<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpkAlternative extends Model
{
    protected $table = 'spk_alternatives';

    protected $fillable = ['spk_period_id', 'subject_type', 'subject_id', 'label'];

    public function period(): BelongsTo
    {
        return $this->belongsTo(SpkPeriod::class, 'spk_period_id');
    }
}
