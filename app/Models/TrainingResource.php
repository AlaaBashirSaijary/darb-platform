<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingResource extends Model
{
    public const TYPES = [
        'recording' => 'تسجيل الجلسة',
        'slides' => 'ملف العرض',
        'file' => 'ملف / مستند',
        'link' => 'رابط مفيد',
    ];

    protected $fillable = ['training_id', 'type', 'title', 'url'];

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return __(self::TYPES[$this->type] ?? $this->type);
    }
}
