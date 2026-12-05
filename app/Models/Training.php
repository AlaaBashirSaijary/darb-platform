<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Training extends Model
{
    use HasFactory, \App\Models\Concerns\HasSlugRoute;

    protected function slugSource(): string
    {
        return (string) $this->title;
    }

    public const PLATFORMS = [
        'darb' => 'بث درب المباشر',
        'zoom' => 'Zoom',
        'meet' => 'Google Meet',
    ];

    public const CATEGORIES = [
        'tech' => 'تقنية',
        'business' => 'أعمال',
        'skills' => 'مهارات',
    ];

    protected $fillable = [
        'trainer_id', 'title', 'description', 'summary', 'category',
        'platform', 'meeting_url', 'starts_at', 'duration_minutes', 'capacity', 'cover_key', 'price', 'currency', 'pay_instructions', 'track_id',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'live_started_at' => 'datetime', 'live_ended_at' => 'datetime', 'live_recording' => 'boolean', 'recap_sent_at' => 'datetime'];
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    /** Confirmed attendees only (free bookings, or paid ones the trainer approved). */
    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'registrations')->wherePivot('status', 'confirmed')->withTimestamps();
    }

    /** Everyone holding a seat: confirmed plus those waiting for payment approval. */
    public function holders(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'registrations')->wherePivotIn('status', ['confirmed', 'pending']);
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function qa(): HasMany
    {
        return $this->hasMany(TrainingQa::class)->orderBy('id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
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
        $n = (float) $this->price;

        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.').' '.$this->currency;
    }

    public function resources(): HasMany
    {
        return $this->hasMany(TrainingResource::class)->orderByRaw("case type when 'recording' then 0 when 'slides' then 1 when 'file' then 2 else 3 end")->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function endsAt(): \Illuminate\Support\Carbon
    {
        return $this->starts_at->copy()->addMinutes($this->duration_minutes);
    }

    public function hasEnded(): bool
    {
        return $this->endsAt()->isPast();
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>=', now()->subMinutes(30))->orderBy('starts_at');
    }

    public function getPlatformLabelAttribute(): string
    {
        return __(self::PLATFORMS[$this->platform] ?? $this->platform);
    }

    public function getCoverUrlAttribute(): ?string
    {
        return Image::url($this->cover_key);
    }

    public function getCategoryLabelAttribute(): string
    {
        return __(self::CATEGORIES[$this->category] ?? $this->category);
    }

    /** Compare as ints: some PDO drivers return numeric columns as strings. */
    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && (int) $this->trainer_id === (int) $user->id;
    }

    public function isFull(): bool
    {
        return $this->capacity !== null && $this->holders()->count() >= $this->capacity;
    }

    public function seatsLeft(): ?int
    {
        return $this->capacity === null ? null : max(0, $this->capacity - $this->holders()->count());
    }

    /** Only the trainer and registered attendees may see the meeting link. */
    public function canSeeMeetingUrl(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->isOwnedBy($user) || $this->attendees()->whereKey($user->id)->exists();
    }

    public function isLiveNow(): bool
    {
        return $this->platform === 'darb' && $this->live_started_at !== null && $this->live_ended_at === null;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($term)).'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->whereRaw('lower(title) like ?', [$like])->orWhereRaw('lower(description) like ?', [$like]);
        });
    }
}
