<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Training extends Model
{
    use HasFactory;

    public const PLATFORMS = [
        'zoom' => 'Zoom',
        'meet' => 'Google Meet',
    ];

    public const CATEGORIES = [
        'tech' => 'تقنية',
        'business' => 'أعمال',
        'skills' => 'مهارات',
    ];

    protected $fillable = [
        'trainer_id', 'title', 'description', 'category',
        'platform', 'meeting_url', 'starts_at', 'duration_minutes',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'registrations')->withTimestamps();
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>=', now()->subMinutes(30))->orderBy('starts_at');
    }

    public function getPlatformLabelAttribute(): string
    {
        return self::PLATFORMS[$this->platform] ?? $this->platform;
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    /** Only the trainer and registered attendees may see the meeting link. */
    public function canSeeMeetingUrl(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->id === $this->trainer_id
            || $this->attendees()->whereKey($user->id)->exists();
    }
}
