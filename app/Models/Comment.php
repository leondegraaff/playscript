<?php

namespace App\Models;

use App\Enums\Department;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $scene_id
 * @property string $block_uid
 * @property string|null $quote
 * @property int|null $quote_start
 * @property int|null $production_member_id
 * @property string $author
 * @property int|null $parent_id
 * @property string $body
 * @property Department|null $department
 * @property int|null $task_id
 * @property Carbon|null $resolved_at
 * @property Carbon $created_at
 * @property Carbon|null $updated_at
 * @property-read Scene $scene
 */
#[Unguarded]
class Comment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'department' => Department::class,
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Scene, $this>
     */
    public function scene(): BelongsTo
    {
        return $this->belongsTo(Scene::class);
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id')->orderBy('id');
    }
}
