<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpkRun extends Model
{
    protected $table = 'spk_runs';

    protected $fillable = ['spk_period_id', 'run_number', 'calculated_by', 'calculated_at', 'status', 'complete_count', 'incomplete_count', 'tie_policy'];

    protected function casts(): array
    {
        return [
            'calculated_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(SpkPeriod::class, 'spk_period_id');
    }

    public function calculator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'calculated_by');
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(SpkRunCriterion::class, 'spk_run_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(SpkAssessment::class, 'spk_run_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(SpkResult::class, 'spk_run_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(SpkApproval::class, 'spk_run_id');
    }
}
