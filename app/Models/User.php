<?php

namespace App\Models;

use App\Enums\Appearance;
use App\Enums\Language;
use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Appearance $appearance
 * @property Language $language of the pages and the mail
 * @property bool $can_create_productions
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'appearance' => 'system',
        'can_create_productions' => false,
    ];

    protected static function booted(): void
    {
        // What they read while they signed up.
        static::creating(fn (User $user) => $user->language ??= Language::current());
        // The name that a next production kept goes too.
        static::deleting(fn (User $user) => Task::query()->where('previous_user_id', $user->id)->update(['previous_owner' => null, 'previous_user_id' => null]));
    }

    public function preferredLocale(): string
    {
        return $this->language->value;
    }

    /**
     * @return HasMany<ProductionMember, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(ProductionMember::class);
    }

    /**
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * @return HasMany<PushSubscription, $this>
     */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /**
     * @return HasMany<NotificationPreference, $this>
     */
    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    public function wants(NotificationType $type, NotificationChannel $channel): bool
    {
        return $this->notificationPreferences->firstWhere('type', $type)?->wants($channel) ?? $type->default($channel);
    }

    /**
     * The other channel keeps what it was, chosen or not.
     */
    public function prefer(NotificationType $type, NotificationChannel $channel, bool $enabled): void
    {
        $this->notificationPreferences()->updateOrCreate(['type' => $type], [
            'email' => $channel === NotificationChannel::Email ? $enabled : $this->wants($type, NotificationChannel::Email),
            'push' => $channel === NotificationChannel::Push ? $enabled : $this->wants($type, NotificationChannel::Push),
        ]);
        $this->unsetRelation('notificationPreferences');
    }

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
            'two_factor_confirmed_at' => 'datetime',
            'appearance' => Appearance::class,
            'language' => Language::class,
            'can_create_productions' => 'boolean',
        ];
    }
}
