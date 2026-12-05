<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'headline',
        'bio',
        'city',
        'is_public',
        'locale',
        'accepts_messages',
        'notify_messages',
        'show_certificates',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_public' => 'boolean',
            'accepts_messages' => 'boolean',
            'notify_messages' => 'boolean',
            'show_certificates' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        // An unverified address could be claimed by anyone, so admin rights require a verified email.
        return $this->email !== null && $this->email_verified_at !== null && in_array(strtolower($this->email), config('app.admin_emails', []), true);
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function sendPasswordResetNotification($token): void
    {
        \Illuminate\Support\Facades\Mail::to($this->email)->send(new \App\Mail\PasswordResetLink($this, $token));
    }

    public function isTrainer(): bool
    {
        return $this->role === 'trainer';
    }

    public function trainings(): HasMany
    {
        return $this->hasMany(Training::class, 'trainer_id');
    }

    public function registeredTrainings(): BelongsToMany
    {
        return $this->belongsToMany(Training::class, 'registrations')->wherePivotIn('status', ['confirmed', 'pending'])->withPivot('status')->withTimestamps();
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(Track::class, 'trainer_id');
    }

    public function registrationFor(Training $training): ?Registration
    {
        return Registration::where('user_id', $this->id)->where('training_id', $training->id)->first();
    }

    public function courses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Course::class, 'trainer_id');
    }

    public function enrolledCourses(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_enrollments')->withTimestamps();
    }

    public function completedLessons(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Lesson::class, 'lesson_completions')->withTimestamps();
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'followed_id')->withTimestamps();
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'followed_id', 'follower_id')->withTimestamps();
    }

    public function isFollowing(User $other): bool
    {
        return $this->following()->whereKey($other->id)->exists();
    }

    public function hasBlocked(User $other): bool
    {
        return \Illuminate\Support\Facades\DB::table('user_blocks')->where('blocker_id', $this->id)->where('blocked_id', $other->id)->exists();
    }

    public function unreadMessagesCount(): int
    {
        return \App\Models\DirectMessage::where('recipient_id', $this->id)->whereNull('read_at')->count();
    }

    /**
     * Anti-spam rules for private messages: the recipient accepts messages, nobody blocked anybody, and the two
     * already have a link (public profile, a shared training, or an existing conversation).
     */
    public function canMessage(User $to): bool
    {
        if ((int) $this->id === (int) $to->id || ! $to->accepts_messages || $this->hasBlocked($to) || $to->hasBlocked($this)) {
            return false;
        }
        if ($to->is_public) {
            return true;
        }
        $talked = \App\Models\DirectMessage::where(fn ($q) => $q->where('sender_id', $this->id)->where('recipient_id', $to->id))
            ->orWhere(fn ($q) => $q->where('sender_id', $to->id)->where('recipient_id', $this->id))->exists();

        return $talked
            || $this->trainings()->whereHas('attendees', fn ($q) => $q->whereKey($to->id))->exists()
            || $to->trainings()->whereHas('attendees', fn ($q) => $q->whereKey($this->id))->exists();
    }

    /** Profile pages are visible only to the owner and when the member opted in. */
    public function certificates(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function profileVisibleTo(?User $viewer): bool
    {
        return $this->is_public || ($viewer && (int) $viewer->id === (int) $this->id);
    }
}
