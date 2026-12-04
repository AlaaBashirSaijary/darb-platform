<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Registration extends Model
{
    protected $fillable = ['user_id', 'training_id', 'status', 'amount', 'currency', 'commission', 'payment_ref', 'proof_key', 'reject_reason', 'confirmed_at'];

    protected function casts(): array
    {
        return ['confirmed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    /** The platform's cut for this amount, using the rate in force right now. */
    public static function commissionFor(float $amount): float
    {
        return round($amount * max(0, min(100, (float) config('app.commission_percent'))) / 100, 2);
    }
}
