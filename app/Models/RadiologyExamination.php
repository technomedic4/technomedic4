<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RadiologyExamination extends Model
{
    protected $fillable = [
        'radiology_order_id',
        'verified_by_user_id',
        'patient_verified_at',
        'performed_by_user_id',
        'examination_notes',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'patient_verified_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(RadiologyOrder::class, 'radiology_order_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(RadiologyImage::class);
    }

    public function result(): HasOne
    {
        return $this->hasOne(RadiologyResult::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by_user_id');
    }
}
