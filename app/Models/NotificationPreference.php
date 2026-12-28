<?php

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A choice of someone about one kind of message. Without a row the defaults
 * of the type apply.
 *
 * @property int $id
 * @property int $user_id
 * @property NotificationType $type
 * @property bool $email
 * @property bool $push
 */
#[Fillable(['type', 'email', 'push'])]
class NotificationPreference extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => NotificationType::class, 'email' => 'boolean', 'push' => 'boolean'];
    }

    public function wants(NotificationChannel $channel): bool
    {
        return $channel === NotificationChannel::Email ? $this->email : $this->push;
    }
}
