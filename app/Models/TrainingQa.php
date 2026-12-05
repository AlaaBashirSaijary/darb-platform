<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingQa extends Model
{
    protected $table = 'training_qa';

    protected $fillable = ['question', 'answer'];

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }
}
