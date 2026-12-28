<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A device that shows messages. It belongs to whoever turned that on last.
 *
 * @property int $id
 * @property int $user_id
 * @property string $endpoint
 * @property string $endpoint_hash
 * @property string $public_key
 * @property string $auth_token
 * @property string|null $device_label
 */
#[Fillable(['user_id', 'endpoint', 'endpoint_hash', 'public_key', 'auth_token', 'device_label'])]
class PushSubscription extends Model
{
    public static function hash(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }
}
