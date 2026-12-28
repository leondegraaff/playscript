<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * How someone likes to practise, in every production.
 *
 * @property int $id
 * @property int $user_id
 * @property bool $read_directions
 * @property bool $play_music
 * @property bool $auto_advance
 * @property float $tempo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['read_directions', 'play_music', 'auto_advance', 'tempo'])]
class PracticeSetting extends Model
{
    public const TEMPOS = [0.8, 1.0, 1.2];

    protected $attributes = ['read_directions' => false, 'play_music' => true, 'auto_advance' => false, 'tempo' => 1];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_directions' => 'boolean',
            'play_music' => 'boolean',
            'auto_advance' => 'boolean',
            'tempo' => 'float',
        ];
    }

    public static function of(User $user): self
    {
        return self::query()->where('user_id', $user->id)->first() ?? (new self)->forceFill(['user_id' => $user->id]);
    }
}
