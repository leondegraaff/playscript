<?php

namespace App\Models;

use App\Enums\DisplayView;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * A large screen that shows the board and the plan of one production. It is
 * not a user: it has a key of its own, and may change nothing but what is on
 * it. See App\Support\DisplayPairing for how it gets that key.
 *
 * @property int $id
 * @property int $production_id
 * @property int $linked_by
 * @property string $token_hash
 * @property string $code
 * @property DisplayView $view
 * @property int $page
 * @property int|null $focus_id
 * @property int $focus_page
 * @property int $page_count
 * @property bool $is_dark
 * @property Carbon|null $hidden_at
 * @property Carbon $expires_at
 * @property Carbon $created_at
 * @property Carbon|null $updated_at
 * @property-read Production $production
 * @property-read ProductionMember $linker
 */
#[Fillable(['linked_by', 'token_hash', 'code', 'view', 'page', 'focus_id', 'focus_page', 'page_count', 'is_dark', 'hidden_at', 'expires_at'])]
class Display extends Model
{
    use MassPrunable;

    public const HOURS = 12;

    protected $attributes = ['view' => 'ideas', 'page' => 0, 'focus_page' => 0, 'page_count' => 1, 'is_dark' => false];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'view' => DisplayView::class,
            'is_dark' => 'boolean',
            'hidden_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('expires_at', '<=', now());
    }

    /**
     * Another view starts at its first page. How many there are, the screen
     * tells as soon as it knows.
     *
     * @param  array{view?: string, page?: int|string, focus_id?: int|string|null, is_dark?: bool, is_hidden?: bool}  $choice
     */
    public function choose(array $choice): void
    {
        $view = DisplayView::from($choice['view'] ?? $this->view->value);

        if ($view !== $this->view) {
            $this->fill(['view' => $view, 'page' => 0, 'page_count' => 1, 'focus_id' => null, 'focus_page' => 0]);
        }

        if (array_key_exists('focus_id', $choice)) {
            $this->focusOn($choice['focus_id'] === null ? null : (int) $choice['focus_id']);
        }

        if (isset($choice['page'])) {
            $this->turnTo((int) $choice['page']);
        }

        if (isset($choice['is_dark'])) {
            $this->is_dark = (bool) $choice['is_dark'];
        }

        if (isset($choice['is_hidden'])) {
            $this->fill(['hidden_at' => $choice['is_hidden'] ? $this->hidden_at ?? now() : null]);
        }

        $this->save();
    }

    /**
     * What the screen measured. It may be about something that is not on it
     * any more, because the remote was faster.
     */
    public function measured(DisplayView $view, ?int $focusId, int $pageCount): void
    {
        if ($view === $this->view && $focusId === $this->focus_id) {
            $this->page_count = $pageCount;
            $this->turnTo($focusId === null ? $this->page : $this->focus_page);
            $this->save();
        }
    }

    /**
     * One idea or scene fills the screen. The pages below it stay where they
     * are.
     */
    private function focusOn(?int $id): void
    {
        if ($id !== $this->focus_id) {
            $this->fill(['focus_id' => $id, 'focus_page' => 0, 'page_count' => 1]);
        }
    }

    private function turnTo(int $page): void
    {
        $this->setAttribute($this->focus_id === null ? 'page' : 'focus_page', max(0, min($page, $this->page_count - 1)));
    }

    /**
     * Whether there is something with this number in the view.
     */
    public function has(int $id): bool
    {
        return match ($this->view) {
            DisplayView::Ideas => $this->production->ideas()->whereNull('parked_at')->whereKey($id)->exists(),
            DisplayView::Plan => $this->production->planScenes()->whereKey($id)->exists(),
            DisplayView::Cast => false,
        };
    }

    /**
     * What was removed or put aside leaves the spotlight.
     */
    public function dropLostFocus(): void
    {
        if ($this->focus_id !== null && ! $this->has($this->focus_id)) {
            $this->focusOn(null);
            $this->save();
        }
    }

    /**
     * Whoever may not see the plan cannot show it either, so a screen ends
     * together with the rights of the one who linked it.
     */
    public function isAllowed(): bool
    {
        $user = $this->linker->user;

        return $user !== null && Gate::forUser($user)->allows('seePlan', $this->production);
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    /**
     * @return BelongsTo<ProductionMember, $this>
     */
    public function linker(): BelongsTo
    {
        return $this->belongsTo(ProductionMember::class, 'linked_by');
    }
}
