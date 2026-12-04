<?php

namespace App\Models;

use App\Models\Concerns\HasSlugRoute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Article extends Model
{
    use HasSlugRoute;

    protected $fillable = ['locale', 'title', 'excerpt', 'body', 'cover_key', 'published_at'];

    protected function slugSource(): string
    {
        return (string) $this->title;
    }

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->isPast();
    }

    public function getCoverUrlAttribute(): ?string
    {
        return Image::url($this->cover_key);
    }

    /** Markdown → safe HTML (raw HTML in the source is stripped, unsafe links disallowed). */
    public function html(): string
    {
        return Str::markdown($this->body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public function summary(): string
    {
        return $this->excerpt ?: Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($this->html()))), 155);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($this->html()), 0, 'أبتثجحخدذرزسشصضطظعغفقكلمنهويىةءآإؤئ') / 200) ?: (int) ceil(mb_strlen(strip_tags($this->html())) / 1100));
    }
}
