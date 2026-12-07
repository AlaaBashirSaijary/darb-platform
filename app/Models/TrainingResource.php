<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingResource extends Model
{
    public const TYPES = [
        'recording' => 'تسجيل الجلسة',
        'slides' => 'ملف العرض',
        'video' => 'فيديو',
        'file' => 'ملف / مستند',
        'archive' => 'ملف مضغوط',
        'link' => 'رابط مفيد',
    ];

    /** Uploadable extensions (no html/svg/php: files are served from our own origin). */
    public const EXTENSIONS = ['mp4', 'webm', 'mov', 'm4v', 'mp3', 'm4a', 'zip', 'rar', '7z', 'gz', 'tar', 'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'csv', 'md', 'png', 'jpg', 'jpeg', 'webp'];

    protected $fillable = ['training_id', 'type', 'title', 'url', 'path', 'original_name', 'mime', 'size'];

    public static function disk(): string
    {
        return config('filesystems.resources_disk', 'local');
    }

    protected static function booted(): void
    {
        static::deleting(function (self $r) {
            if ($r->path) {
                rescue(fn () => \Illuminate\Support\Facades\Storage::disk(self::disk())->delete($r->path));
            }
        });
    }

    public function isFile(): bool
    {
        return (bool) $this->path;
    }

    /** Playable in the browser (video/audio) vs. offered as a download. */
    public function isPlayable(): bool
    {
        return $this->isFile() && str_starts_with((string) $this->mime, 'video/') ;
    }

    public function href(): string
    {
        return $this->isFile() ? route('resources.download', [$this->training_id, $this->id]) : (string) $this->url;
    }

    public function sizeLabel(): string
    {
        $b = (int) $this->size;

        return $b >= 1048576 ? number_format($b / 1048576, 1).' MB' : number_format(max($b, 1) / 1024, 0).' KB';
    }

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return __(self::TYPES[$this->type] ?? $this->type);
    }
}
