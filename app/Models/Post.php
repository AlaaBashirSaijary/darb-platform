<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    use HasFactory, \App\Models\Concerns\HasSlugRoute;

    protected function slugSource(): string
    {
        return (string) $this->title;
    }

    public const KINDS = [
        'question' => 'سؤال',
        'experience' => 'تجربة',
        'meetup' => 'دعوة للقاء',
    ];

    public const HIDE_AT_REPORTS = 3;

    protected $fillable = ['kind', 'category', 'title', 'body'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Reply::class)->oldest();
    }

    /** Posts reported by several members are hidden until reviewed. */
    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('reports_count', '<', self::HIDE_AT_REPORTS);
    }

    public function getKindLabelAttribute(): string
    {
        return __(self::KINDS[$this->kind] ?? $this->kind);
    }

    public function getCategoryLabelAttribute(): string
    {
        return __(Training::CATEGORIES[$this->category] ?? $this->category);
    }
}
