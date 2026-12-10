<?php

namespace App\Models;

use Database\Factories\InvitationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * @property int $id
 * @property int $user_id
 * @property int $project_id
 * @property int $valid
 * @property string|null $active_key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project|null $project
 * @property-read User|null $user
 *
 * @method static \Database\Factories\InvitationFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invitation newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invitation newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invitation query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invitation whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invitation whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invitation whereProjectId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invitation whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invitation whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invitation whereValid($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invitation whereActiveKey($value)
 *
 * @mixin \Eloquent
 */
class Invitation extends Model
{
    public const LIFETIME_IN_DAYS = 7;

    /** @use HasFactory<InvitationFactory> */
    use HasFactory;

    protected $hidden = [
        'active_key',
    ];

    protected static function booted(): void
    {
        static::saving(function (Invitation $invitation): void {
            $invitation->active_key = ($invitation->valid ?? true)
                ? "{$invitation->project_id}:{$invitation->user_id}"
                : null;
        });
    }

    protected $guarded = [
    ];

    public function isExpired(): bool
    {
        return ! $this->valid || $this->expiresAt()->isPast();
    }

    public function expiresAt(): Carbon
    {
        return $this->created_at->copy()->addDays(self::LIFETIME_IN_DAYS);
    }

    public function getSignedLink(): string
    {
        return URL::signedRoute('invitation.accept', ['invitation' => $this->id]);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
