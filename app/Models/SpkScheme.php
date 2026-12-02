<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpkScheme extends Model
{
    protected $table = 'spk_schemes';

    protected $fillable = ['code', 'name', 'subject_type', 'description', 'approver_role'];

    public function criteria(): HasMany
    {
        return $this->hasMany(SpkCriterion::class, 'spk_scheme_id');
    }

    public function periods(): HasMany
    {
        return $this->hasMany(SpkPeriod::class, 'spk_scheme_id');
    }
}
