<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackEnrollment extends Model
{
    protected $fillable = ['user_id', 'track_id', 'status', 'amount', 'currency', 'commission', 'payment_ref', 'proof_key', 'reject_reason', 'confirmed_at'];

    protected function casts(): array
    {
        return ['confirmed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function isPaidAndConfirmed(): bool
    {
        return $this->isConfirmed() && (float) $this->amount > 0;
    }

    /** Book the member into one session, keeping any booking they already had for it. */
    public function grantTo(Training $training): void
    {
        $reg = Registration::firstOrNew(['user_id' => $this->user_id, 'training_id' => $training->id]);
        if (! $reg->exists) {
            $reg->fill(['status' => 'confirmed', 'confirmed_at' => now()]);
            $reg->track_enrollment_id = $this->id;
            $reg->save();
        } elseif ($reg->status !== 'confirmed') {
            $reg->fill(['status' => 'confirmed', 'confirmed_at' => now()])->save();
            $reg->forceFill(['track_enrollment_id' => $this->id])->save();
        }
    }

    public function grantAll(): void
    {
        $this->track->sessions()->get()->each(fn (Training $t) => $this->grantTo($t));
    }

    /** Drop the session bookings this enrollment created. */
    public function revokeAll(): void
    {
        Registration::where('track_enrollment_id', $this->id)->delete();
    }
}
