<?php

namespace App\Models;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class Image extends \Illuminate\Database\Eloquent\Model
{
    public const MAX_BYTES = 400 * 1024;

    /** Payment receipts are phone screenshots, so allow more room than covers. */
    public const PROOF_MAX_BYTES = 900 * 1024;

    public const TYPES = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp'];

    protected $fillable = ['key', 'mime', 'width', 'height', 'data'];

    /** Validate with core PHP only (no GD / fileinfo needed) and store; returns the new key. */
    public static function storeUpload(UploadedFile $file, User $owner, int $max = self::MAX_BYTES): string
    {
        $info = @getimagesize($file->getRealPath());
        $bytes = (string) file_get_contents($file->getRealPath());
        if (! $info || ! isset(self::TYPES[$info[2]]) || strlen($bytes) > $max) {
            throw new \InvalidArgumentException('invalid image');
        }

        $image = new self(['key' => (string) Str::uuid(), 'mime' => self::TYPES[$info[2]], 'width' => $info[0], 'height' => $info[1], 'data' => base64_encode($bytes)]);
        $image->user_id = $owner->id;
        $image->save();

        return $image->key;
    }

    /** Cover changes for a create/update request: returns attributes to merge (cover_key) and drops replaced images. */
    public static function coverChanges(\Illuminate\Http\Request $request, User $owner, ?string $current = null): array
    {
        if ($request->hasFile('cover')) {
            self::forget($current);

            return ['cover_key' => self::storeUpload($request->file('cover'), $owner)];
        }
        if ($request->boolean('remove_cover') && $current) {
            self::forget($current);

            return ['cover_key' => null];
        }

        return [];
    }

    public static function forget(?string $key): void
    {
        if ($key) {
            self::where('key', $key)->delete();
        }
    }

    public static function url(?string $key): ?string
    {
        return $key ? route('media', $key) : null;
    }
}
