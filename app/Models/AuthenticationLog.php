<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AuthenticationEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $user_id
 * @property AuthenticationEvent $event
 * @property string|null $email
 * @property string|null $guard
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property CarbonImmutable $created_at
 * @property-read User|null $user
 */
class AuthenticationLog extends Model
{
    use Prunable;

    public const null UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'event',
        'email',
        'guard',
        'ip_address',
        'user_agent',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where(
            'created_at',
            '<',
            now()->subDays((int) config('security.authentication_log.retention_days')),
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event' => AuthenticationEvent::class,
            'created_at' => 'datetime',
        ];
    }
}
