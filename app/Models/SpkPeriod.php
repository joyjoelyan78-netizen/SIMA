<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpkPeriod extends Model
{
    protected $table = 'spk_periods';

    protected $fillable = ['spk_scheme_id', 'semester_id', 'name', 'status', 'created_by'];

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(SpkScheme::class, 'spk_scheme_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function alternatives(): HasMany
    {
        return $this->hasMany(SpkAlternative::class, 'spk_period_id');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(SpkRun::class, 'spk_period_id');
    }
}
