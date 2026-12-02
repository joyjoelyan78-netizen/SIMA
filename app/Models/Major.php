<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Major extends Model
{
    use SoftDeletes;

    protected $table = 'majors';

    protected $fillable = ['code', 'name'];

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'major_id');
    }
}
