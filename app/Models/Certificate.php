<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Certificate extends Model
{
    protected $fillable = ['code', 'user_id', 'kind', 'subject_id', 'title', 'issuer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** One certificate per user and subject; the code is the public verification key. */
    public static function issue(User $user, string $kind, int $subjectId, string $title, string $issuer): self
    {
        return self::firstOrCreate(
            ['user_id' => $user->id, 'kind' => $kind, 'subject_id' => $subjectId],
            ['code' => Str::upper(Str::random(12)), 'title' => $title, 'issuer' => $issuer]
        );
    }
}
