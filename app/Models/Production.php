<?php

namespace App\Models;

use App\Enums\Language;
use App\Enums\MemberRole;
use App\Enums\SceneStatus;
use Database\Factories\ProductionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string|null $title
 * @property int|null $year
 * @property string $slug
 * @property Language $language of the script, and so of the papers and the voices
 * @property Carbon|null $closed_at
 * @property string|null $premiere_on the day that the deadlines were counted from; the premiere itself is App\Support\Premiere
 * @property int $tight_change_seconds a change of costume in less time is too tight
 * @property int $reading_wpm
 * @property int $direction_seconds
 * @property int|null $inventory_id
 * @property-read Inventory|null $inventory
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'title', 'year', 'language', 'tight_change_seconds', 'reading_wpm', 'direction_seconds'])]
class Production extends Model
{
    /** @use HasFactory<ProductionFactory> */
    use HasFactory;

    protected $attributes = ['tight_change_seconds' => 60, 'reading_wpm' => 150, 'direction_seconds' => 4];

    /** Slugs that would collide with a route. */
    private const RESERVED_SLUGS = ['create'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['closed_at' => 'datetime', 'language' => Language::class];
    }

    protected static function booted(): void
    {
        static::creating(function (Production $production): void {
            $production->slug = self::uniqueSlug($production->name);
            $production->language ??= Language::current();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return HasMany<Look, $this>
     */
    public function looks(): HasMany
    {
        return $this->hasMany(Look::class);
    }

    /**
     * @return BelongsTo<Inventory, $this>
     */
    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    /**
     * @return HasMany<InventoryUse, $this>
     */
    public function inventoryUses(): HasMany
    {
        return $this->hasMany(InventoryUse::class)->orderBy('id');
    }

    /**
     * @return HasManyThrough<LookItem, Look, $this>
     */
    public function lookItems(): HasManyThrough
    {
        return $this->hasManyThrough(LookItem::class, Look::class);
    }

    /**
     * @return HasManyThrough<CleanupJob, Event, $this>
     */
    public function cleanupJobs(): HasManyThrough
    {
        return $this->hasManyThrough(CleanupJob::class, Event::class);
    }

    /**
     * @return HasMany<Cue, $this>
     */
    public function cues(): HasMany
    {
        return $this->hasMany(Cue::class);
    }

    /**
     * Everyone, to choose from.
     *
     * @return Collection<int, array{id: int, display_name: string}>
     */
    public function memberOptions(): Collection
    {
        return $this->members()->orderBy('display_name')->get(['id', 'display_name'])->toBase()->map(fn (ProductionMember $member) => $member->only('id', 'display_name'));
    }

    /**
     * @return HasMany<ProductionMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(ProductionMember::class);
    }

    /**
     * @return HasMany<CustomRole, $this>
     */
    public function customRoles(): HasMany
    {
        return $this->hasMany(CustomRole::class)->orderBy('name')->orderBy('id');
    }

    /**
     * @return HasOne<JoinLink, $this>
     */
    public function joinLink(): HasOne
    {
        return $this->hasOne(JoinLink::class);
    }

    /**
     * Only for App\Support\CastingPlan.
     *
     * @return HasMany<CastingDraft, $this>
     */
    public function castingDrafts(): HasMany
    {
        return $this->hasMany(CastingDraft::class);
    }

    /**
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * @return HasManyThrough<Recording, ProductionMember, $this>
     */
    public function recordings(): HasManyThrough
    {
        return $this->hasManyThrough(Recording::class, ProductionMember::class);
    }

    /**
     * @return HasMany<Character, $this>
     */
    public function characters(): HasMany
    {
        return $this->hasMany(Character::class)->orderBy('position')->orderBy('id');
    }

    /**
     * For a page, ask App\Support\CharacterDossier.
     *
     * @return HasMany<CharacterRelation, $this>
     */
    public function characterRelations(): HasMany
    {
        return $this->hasMany(CharacterRelation::class)->orderBy('id');
    }

    /**
     * The characters that a member may know of. One that is only in planned
     * scenes gives the plan away, so just the writers see it.
     *
     * @return HasMany<Character, $this>
     */
    public function charactersFor(?ProductionMember $member): HasMany
    {
        if ($member?->canEditScript()) {
            return $this->characters();
        }

        return $this->characters()->where(fn (Builder $character) => $character
            ->whereDoesntHave('plannedScenes')
            ->orWhereHas('plannedScenes', fn (Builder $scenes) => $scenes->where('scenes.status', '<>', SceneStatus::Planned->value))
            ->orWhereHas('castings')
            ->orWhereIn('id', Block::query()->select('character_id')->whereNotNull('character_id'))
            ->orWhereIn('id', Annotation::query()->select('subject_id')->where('subject_type', (new Character)->getMorphClass())->whereNotNull('subject_id')));
    }

    /**
     * @return HasMany<Generation, $this>
     */
    public function generations(): HasMany
    {
        return $this->hasMany(Generation::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Without the planned ones: Scene hides those.
     *
     * @return HasMany<Scene, $this>
     */
    public function scenes(): HasMany
    {
        return $this->hasMany(Scene::class);
    }

    /**
     * Every scene, also the planned ones. Only for the scene plan and the
     * board with ideas.
     *
     * @return HasMany<Scene, $this>
     */
    public function planScenes(): HasMany
    {
        return $this->scenes()->withoutGlobalScope(Scene::STARTED);
    }

    /**
     * The board with ideas, each stack from the top.
     *
     * @return HasMany<Idea, $this>
     */
    public function ideas(): HasMany
    {
        return $this->hasMany(Idea::class)->orderBy('position')->orderByDesc('id');
    }

    /**
     * @return HasMany<IdeaStack, $this>
     */
    public function ideaStacks(): HasMany
    {
        return $this->hasMany(IdeaStack::class)->orderBy('position')->orderBy('id');
    }

    /**
     * The large screens that show it now.
     *
     * @return HasMany<Display, $this>
     */
    public function displays(): HasMany
    {
        return $this->hasMany(Display::class)->where('expires_at', '>', now());
    }

    /**
     * @return HasMany<MusicItem, $this>
     */
    public function musicItems(): HasMany
    {
        return $this->hasMany(MusicItem::class);
    }

    /**
     * @return HasMany<Prop, $this>
     */
    public function props(): HasMany
    {
        return $this->hasMany(Prop::class)->orderBy('name')->orderBy('id');
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('id');
    }

    /**
     * @return HasMany<TaskGroup, $this>
     */
    public function taskGroups(): HasMany
    {
        return $this->hasMany(TaskGroup::class)->orderBy('position')->orderBy('id');
    }

    /**
     * By when they begin; those without a date last, on every database.
     *
     * @return HasMany<TaskPeriod, $this>
     */
    public function taskPeriods(): HasMany
    {
        return $this->hasMany(TaskPeriod::class)
            ->orderByRaw('case when start_date is null and end_date is null then 1 else 0 end')
            ->orderByRaw('coalesce(start_date, end_date)')
            ->orderBy('id');
    }

    /**
     * @return HasMany<TimelinePeriod, $this>
     */
    public function timelinePeriods(): HasMany
    {
        return $this->hasMany(TimelinePeriod::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<Milestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('date')->orderBy('id');
    }

    /**
     * @return HasMany<SetElement, $this>
     */
    public function setElements(): HasMany
    {
        return $this->hasMany(SetElement::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<AvailabilityRound, $this>
     */
    public function availabilityRounds(): HasMany
    {
        return $this->hasMany(AvailabilityRound::class)->orderBy('id');
    }

    /**
     * @return HasMany<Event, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class)->orderBy('date')->orderBy('start_time')->orderBy('id');
    }

    /**
     * Newest first.
     *
     * @return HasMany<Revision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(Revision::class)->orderByDesc('number');
    }

    /**
     * The evening as everyone knows it, without the planned scenes.
     *
     * @return HasMany<RunningOrderItem, $this>
     */
    public function runningOrder(): HasMany
    {
        return $this->planOrder()->whereNot(fn (Builder $row) => $row
            ->where('item_type', (new Scene)->getMorphClass())
            ->whereIn('item_id', $this->planScenes()->where('status', SceneStatus::Planned)->select('id')));
    }

    /**
     * The same order with the planned scenes in it. Only for the scene plan.
     *
     * @return HasMany<RunningOrderItem, $this>
     */
    public function planOrder(): HasMany
    {
        return $this->hasMany(RunningOrderItem::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Changes that check the whole production wait in line; call this inside a
     * transaction.
     */
    public function lock(): void
    {
        self::query()->whereKey($this->id)->lockForUpdate()->first();
    }

    public function memberFor(User $user): ?ProductionMember
    {
        return $this->members()->where('user_id', $user->id)->first();
    }

    /**
     * Whether someone other than this member can still manage the production.
     */
    public function hasOtherManager(ProductionMember $member): bool
    {
        return $this->members()
            ->whereKeyNot($member->id)
            ->whereNotNull('user_id')
            ->whereHas('roleAssignments', fn (Builder $query) => $query->whereIn('role', array_column(array_filter(
                MemberRole::cases(),
                fn (MemberRole $role) => $role->canManageMembers(),
            ), 'value')))
            ->exists();
    }

    private static function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 200, '') ?: 'productie';
        $slug = $base;

        for ($i = 2; in_array($slug, self::RESERVED_SLUGS, true) || self::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
