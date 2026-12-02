<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subject extends Model
{
    use SoftDeletes;

    protected $table = 'subjects';

    protected $fillable = ['code', 'name', 'kkm'];

    public function schedules(): HasMany
    {
        return $this->hasMany(TeachingSchedule::class);
    }
}
