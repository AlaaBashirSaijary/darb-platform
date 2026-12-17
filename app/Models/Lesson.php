<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Lesson extends Model
{
    protected $fillable = ['title', 'body', 'video_url', 'position'];

    /**
     * Lesson text as safe HTML. Markdown like the blog (raw HTML stripped), so
     * trainers can add headings, lists and ``` code blocks; single line breaks
     * are kept so plain-text lessons read exactly as before.
     */
    public function html(): string
    {
        return Str::markdown((string) $this->body, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** Turn a YouTube / Google Drive link into a safe embed URL (null for anything else). */
    public static function embedUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        if (($parts['scheme'] ?? '') !== 'https') {
            return null;
        }
        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            parse_str($parts['query'] ?? '', $q);
            $id = $q['v'] ?? null;
            if (! $id && preg_match('#^/(embed|shorts)/([\w-]{11})#', $parts['path'] ?? '', $m)) {
                $id = $m[2];
            }
        } elseif ($host === 'youtu.be') {
            $id = ltrim($parts['path'] ?? '', '/');
        } elseif ($host === 'drive.google.com' && preg_match('#^/file/d/([\w-]+)#', $parts['path'] ?? '', $m)) {
            return 'https://drive.google.com/file/d/'.$m[1].'/preview';
        } else {
            return null;
        }

        return is_string($id) && preg_match('/^[\w-]{11}$/', $id)
            ? 'https://www.youtube-nocookie.com/embed/'.$id
            : null;
    }

    public function getEmbedUrlAttribute(): ?string
    {
        return self::embedUrl($this->video_url);
    }
}
