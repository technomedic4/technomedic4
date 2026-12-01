<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RadiologyResult extends Model
{
    protected $fillable = [
        'radiology_examination_id',
        'description',
        'conclusion',
        'drafted_by_doctor_id',
        'drafted_by_user_id',
        'validated_by_doctor_id',
        'validated_by_user_id',
        'validated_at',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'validated_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function examination(): BelongsTo
    {
        return $this->belongsTo(RadiologyExamination::class, 'radiology_examination_id');
    }

    public function draftedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'drafted_by_user_id');
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by_user_id');
    }
}
