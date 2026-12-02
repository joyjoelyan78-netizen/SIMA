<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeWeight extends Model
{
    protected $table = 'grade_weights';

    protected $fillable = ['type', 'weight'];

    protected function casts(): array
    {
        return [
            'weight' => 'float',
        ];
    }
}
