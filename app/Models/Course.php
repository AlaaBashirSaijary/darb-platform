<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory, \App\Models\Concerns\HasSlugRoute;

    protected function slugSource(): string
    {
        return (string) $this->title;
    }

    protected $fillable = ['title', 'description', 'category', 'is_published', 'cover_key'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('position')->orderBy('id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_enrollments')->withTimestamps();
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && (int) $this->trainer_id === (int) $user->id;
    }

    public function isEnrolled(?User $user): bool
    {
        return $user !== null && $this->students()->whereKey($user->id)->exists();
    }

    /** The first lessons anyone can watch without an account, as a taste of the course. */
    public const FREE_PREVIEW_LESSONS = 2;

    public function isFreePreview(Lesson $lesson): bool
    {
        return $this->lessons()->orderBy('position')->orderBy('id')->limit(self::FREE_PREVIEW_LESSONS)->pluck('id')->contains($lesson->id);
    }

    /** Lessons are visible only to the owner and enrolled students. */
    public function canViewLessons(?User $user): bool
    {
        return $this->isOwnedBy($user) || $this->isEnrolled($user);
    }

    public function getCoverUrlAttribute(): ?string
    {
        return Image::url($this->cover_key);
    }

    public function getCategoryLabelAttribute(): string
    {
        return __(Training::CATEGORIES[$this->category] ?? $this->category);
    }
}
