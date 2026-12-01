<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RadiologyOrder extends Model
{
    protected $fillable = [
        'exam_number',
        'consultation_id',
        'patient_id',
        'referring_doctor_id',
        'radiology_type_id',
        'requested_by_user_id',
        'scheduled_by_user_id',
        'scheduled_at',
        'clinical_notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
        ];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(RadiologyType::class, 'radiology_type_id');
    }

    public function examination(): HasOne
    {
        return $this->hasOne(RadiologyExamination::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }
}
