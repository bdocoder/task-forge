<?php

namespace App\Models;

use App\Notifications\EmailChangedVerification;
use Database\Factories\UserFactory;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_changed_at
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $email_verification_sent_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read Collection<int, Project> $projects
 * @property-read int|null $projects_count
 *
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmailVerifiedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User wherePassword($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereRememberToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmailChangedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmailVerificationSentAt($value)
 *
 * @mixin \Eloquent
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'email_changed_at', 'email_verification_sent_at'])]
class User extends Authenticatable implements MustVerifyEmail
{
    public const TEMPORARY_EMAIL_DOMAIN = 'example.com';

    public const VERIFICATION_EMAIL_RESEND_DELAY_MINUTES = 5;

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_changed_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'email_verification_sent_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->dispatchVerificationNotification(isChangedAddress: false);
    }

    public function sendEmailChangedVerificationNotification(): void
    {
        $this->dispatchVerificationNotification(isChangedAddress: true);
    }

    public function resendVerificationEmail(): bool
    {
        return $this->dispatchVerificationNotification(
            isChangedAddress: null,
            respectCooldown: true,
        );
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        if (! $this->isTemporaryAccount()) {
            parent::sendPasswordResetNotification($token);
        }
    }

    public function verificationEmailResendAfterSeconds(): int
    {
        if ($this->email_verification_sent_at === null) {
            return 0;
        }

        return max(
            0,
            $this->email_verification_sent_at
                ->copy()
                ->addMinutes(self::VERIFICATION_EMAIL_RESEND_DELAY_MINUTES)
                ->getTimestamp() - now()->getTimestamp(),
        );
    }

    private function dispatchVerificationNotification(
        ?bool $isChangedAddress,
        bool $respectCooldown = false,
    ): bool {
        return DB::transaction(function () use ($isChangedAddress, $respectCooldown): bool {
            $user = self::query()
                ->lockForUpdate()
                ->findOrFail($this->getKey());

            if ($respectCooldown && (
                $user->isTemporaryAccount()
                || $user->hasVerifiedEmail()
                || $user->verificationEmailResendAfterSeconds() > 0
            )) {
                return false;
            }

            $isChangedAddress ??= $user->email_changed_at !== null;

            $user->notify($isChangedAddress
                ? new EmailChangedVerification
                : new VerifyEmail);

            $user->forceFill([
                'email_verification_sent_at' => now(),
            ])->save();

            $this->setAttribute('email_verification_sent_at', $user->email_verification_sent_at);

            return true;
        });
    }

    public function isTemporaryAccount(): bool
    {
        return self::isTemporaryEmail($this->email);
    }

    public static function isTemporaryEmail(string $email): bool
    {
        return Str::endsWith(
            Str::lower($email),
            '@'.self::TEMPORARY_EMAIL_DOMAIN,
        );
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_members')->withTimestamps();
    }

    // public function tickets()
    // {
    //     return $this->hasMany(Ticket::class, 'author_id');
    // }

    // public function assignedTickets()
    // {
    //     return $this->hasMany(Ticket::class, 'assignee_id');
    // }
}
