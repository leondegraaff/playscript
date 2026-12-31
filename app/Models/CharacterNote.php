<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Of the player: only that player and the director read it, and whoever
 * writes does not. Only App\Support\CharacterDossier reads these for a page.
 *
 * @property int $id
 * @property int $character_id
 * @property int $production_member_id
 * @property string $body
 */
#[Fillable(['production_member_id', 'body'])]
class CharacterNote extends Model {}
