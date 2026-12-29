<?php

namespace App\Models;

use App\Enums\LabelStyle;
use App\Support\LabelLayout;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Labels that the group has at home: a sheet of stickers, or the roll in a
 * label printer.
 *
 * @property int $id
 * @property int $inventory_id
 * @property string $name
 * @property LabelStyle $style
 * @property array<string, mixed> $layout see App\Support\LabelLayout
 */
#[Fillable(['name', 'style', 'layout'])]
class LabelFormat extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['style' => LabelStyle::class, 'layout' => 'array'];
    }

    public function toLayout(): LabelLayout
    {
        return LabelLayout::of($this->style, $this->layout);
    }
}
