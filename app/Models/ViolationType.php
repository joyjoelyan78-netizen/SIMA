<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ViolationType extends Model
{
    use SoftDeletes;

    protected $table = 'violation_types';

    protected $fillable = ['name', 'category', 'points'];

    public function violations(): HasMany
    {
        return $this->hasMany(StudentViolation::class);
    }
}
