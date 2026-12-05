<?php

namespace App\Models;

use App\Models\Concerns\HasSlugRoute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A multi-session programme (cohort): one booking, one payment, many live sessions, one certificate. */
class Track extends Model
{
    use HasSlugRoute;

    protected $fillable = ['title', 'description', 'category', 'price', 'currency', 'pay_instructions', 'capacity', 'cover_key', 'is_published'];

    protected function slugSource(): string
    {
        return (string) $this->title;
    }

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(Training::class)->orderBy('starts_at');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(TrackEnrollment::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(TrackPost::class);
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && (int) $this->trainer_id === (int) $user->id;
    }

    public function isPaid(): bool
    {
        return (float) $this->price > 0;
    }

    public function priceLabel(): string
    {
        if (! $this->isPaid()) {
            return __('مجاني');
        }

        return rtrim(rtrim(number_format((float) $this->price, 2, '.', ''), '0'), '.').' '.$this->currency;
    }

    /** Seats held: confirmed plus those waiting for payment approval. */
    public function holdersCount(): int
    {
        return $this->enrollments()->whereIn('status', ['confirmed', 'pending'])->count();
    }

    public function isFull(): bool
    {
        return $this->capacity !== null && $this->holdersCount() >= $this->capacity;
    }

    public function seatsLeft(): ?int
    {
        return $this->capacity === null ? null : max(0, $this->capacity - $this->holdersCount());
    }

    public function getCoverUrlAttribute(): ?string
    {
        return Image::url($this->cover_key);
    }

    public function getCategoryLabelAttribute(): string
    {
        return __(Training::CATEGORIES[$this->category] ?? $this->category);
    }

    /** Confirmed enrollment of this member, if any (grants access to every session). */
    public function enrollmentOf(?User $user): ?TrackEnrollment
    {
        return $user ? $this->enrollments()->where('user_id', $user->id)->first() : null;
    }

    public function isVisibleTo(?User $user): bool
    {
        return $this->is_published || $this->isOwnedBy($user) || (bool) $user?->isAdmin();
    }

    /** Give every confirmed enrollee access to one session (called when a session joins the track). */
    public function grantSession(Training $training): void
    {
        $this->enrollments()->where('status', 'confirmed')->get()->each->grantTo($training);
    }

    /** Remove track-granted access to a session that left the track. */
    public function revokeSession(Training $training): void
    {
        Registration::where('training_id', $training->id)->whereIn('track_enrollment_id', $this->enrollments()->select('id'))->delete();
    }
}
