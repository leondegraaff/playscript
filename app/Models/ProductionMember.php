<?php

namespace App\Models;

use App\Contracts\Workable;
use App\Enums\AnnotationType;
use App\Enums\Department;
use App\Enums\EventKind;
use App\Enums\GroupType;
use App\Enums\MemberRole;
use App\Support\Group;
use Database\Factories\ProductionMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $production_id
 * @property int|null $user_id
 * @property string $display_name
 * @property string|null $invite_token
 * @property Carbon|null $recording_consent_at
 * @property string|null $calendar_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['display_name'])]
#[Hidden(['invite_token', 'calendar_token'])]
class ProductionMember extends Model
{
    /** @use HasFactory<ProductionMemberFactory> */
    use HasFactory;

    /**
     * What someone may do depends on it, everywhere.
     *
     * @var list<string>
     */
    protected $with = ['roleAssignments.customRole'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recording_consent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<RoleAssignment, $this>
     */
    public function roleAssignments(): HasMany
    {
        return $this->hasMany(RoleAssignment::class)->orderBy('id');
    }

    /**
     * Everything someone does, in place of what it was.
     *
     * @param  list<MemberRole>  $roles  without the departments
     * @param  list<Department>  $departments
     * @param  list<Department>  $heads  the departments someone leads
     * @param  list<int>  $customRoleIds
     */
    public function setRoles(array $roles, array $departments = [], array $heads = [], array $customRoleIds = []): void
    {
        $rows = [
            ...array_map(fn (MemberRole $role) => ['role' => $role], array_filter(
                MemberRole::cases(),
                fn (MemberRole $role) => ! in_array($role, [MemberRole::Department, MemberRole::Custom], true) && in_array($role, $roles, true),
            )),
            ...array_map(fn (Department $department) => [
                'role' => MemberRole::Department,
                'department' => $department,
                'is_head' => in_array($department, $heads, true),
            ], array_filter(Department::cases(), fn (Department $department) => in_array($department, $departments, true))),
            ...array_map(fn (int $id) => ['role' => MemberRole::Custom, 'custom_role_id' => $id], array_values(array_unique($customRoleIds))),
        ];

        DB::transaction(function () use ($rows): void {
            $this->roleAssignments()->delete();
            $this->roleAssignments()->createMany($rows);
        });
        $this->load('roleAssignments.customRole');
    }

    /**
     * What someone does besides the departments and what is the production's own.
     *
     * @return list<MemberRole>
     */
    public function roles(): array
    {
        return array_values($this->roleAssignments->pluck('role')->reject(fn (MemberRole $role) => in_array($role, [MemberRole::Department, MemberRole::Custom], true))->all());
    }

    /**
     * @return list<Department>
     */
    public function departments(): array
    {
        return array_values($this->roleAssignments->pluck('department')->filter()->all());
    }

    /**
     * @return list<Department>
     */
    public function headOf(): array
    {
        return array_values($this->roleAssignments->where('is_head', true)->pluck('department')->filter()->all());
    }

    /**
     * What someone does that only this production has.
     *
     * @return list<CustomRole>
     */
    public function customRoles(): array
    {
        return array_values($this->roleAssignments->pluck('customRole')->filter()->all());
    }

    /**
     * What the screens need to say what someone does.
     *
     * @return array{does: list<string>, departments: list<string>, heads: list<string>, custom: list<array{id: int, name: string}>}
     */
    public function rolesToArray(): array
    {
        return [
            'does' => array_column($this->roles(), 'value'),
            'departments' => array_column($this->departments(), 'value'),
            'heads' => array_column($this->headOf(), 'value'),
            'custom' => array_map(fn (CustomRole $custom) => ['id' => $custom->id, 'name' => $custom->name], $this->customRoles()),
        ];
    }

    /** Also without a part. */
    public function isPlayer(): bool
    {
        return in_array(MemberRole::Actor, $this->roles(), true) || $this->castings->isNotEmpty();
    }

    public function isHead(): bool
    {
        return $this->headOf() !== [];
    }

    /** Plays or helps out, and does nothing that gives rights. */
    public function isOnlyActor(): bool
    {
        return ! $this->may(fn (MemberRole $role) => ! in_array($role, [MemberRole::Actor, MemberRole::Custom], true));
    }

    /**
     * @param  Builder<ProductionMember>  $query
     * @param  list<Department>  $departments
     */
    public function scopeInDepartment(Builder $query, array $departments): void
    {
        $query->whereHas('roleAssignments', fn (Builder $query) => $query->whereIn('department', array_column($departments, 'value')));
    }

    public function canEditScript(): bool
    {
        return $this->may(fn (MemberRole $role) => $role->canEditScript());
    }

    public function canAnnotate(AnnotationType $type): bool
    {
        return $this->may(fn (MemberRole $role, ?Department $department) => $role->canAnnotate($type, $department));
    }

    public function canManage(Department $subject): bool
    {
        return $this->may(fn (MemberRole $role, ?Department $department) => $role->canManage($subject, $department));
    }

    public function canCreateRevision(): bool
    {
        return $this->may(fn (MemberRole $role) => $role->canCreateRevision());
    }

    public function canManageMembers(): bool
    {
        return $this->may(fn (MemberRole $role) => $role->canManageMembers());
    }

    public function canReviewRecordings(): bool
    {
        return $this->may(fn (MemberRole $role) => $role->canReviewRecordings());
    }

    public function canModerateIdeas(): bool
    {
        return $this->may(fn (MemberRole $role) => $role->canModerateIdeas());
    }

    public function canPlan(): bool
    {
        return $this->may(fn (MemberRole $role) => $role->canPlan());
    }

    /**
     * Rights add up: one of the things someone does is enough.
     *
     * @param  callable(MemberRole, Department|null): bool  $test
     */
    private function may(callable $test): bool
    {
        return $this->roleAssignments->contains(fn (RoleAssignment $row) => $test($row->role, $row->department));
    }

    /**
     * @return HasMany<Casting, $this>
     */
    public function castings(): HasMany
    {
        return $this->hasMany(Casting::class);
    }

    /**
     * @return HasMany<Absence, $this>
     */
    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class)->orderBy('from_date');
    }

    /**
     * @return HasMany<Recording, $this>
     */
    public function recordings(): HasMany
    {
        return $this->hasMany(Recording::class);
    }

    public function canPractice(): bool
    {
        return $this->canReviewRecordings() || $this->castings()->exists();
    }

    public function canManageMusic(): bool
    {
        return $this->canReviewRecordings() || in_array(Department::Band, $this->departments(), true);
    }

    /** Also without a part any more, as long as there is something to delete. */
    public function canRecord(): bool
    {
        return $this->castings()->exists() || $this->recordings()->exists();
    }

    /** One by one, so that the files go too. */
    public function deleteRecordings(): void
    {
        $this->recordings()->get()->each(fn (Recording $recording) => $recording->delete());
    }

    /**
     * The planning beyond one's own: the timeline, and who can and cannot come.
     */
    public function canOverseePlanning(): bool
    {
        return $this->canPlan() || $this->isHead();
    }

    /**
     * Every group someone is in, as App\Support\GroupResolver sees it.
     *
     * @return list<Group>
     */
    public function groups(): array
    {
        $generations = $this->castings->pluck('generation_id')->unique();

        return [
            new Group(GroupType::Everyone),
            ...($generations->isEmpty() ? [] : [new Group(GroupType::Cast)]),
            ...$generations->map(fn (?int $id) => $id === null
                ? new Group(GroupType::SupportingCast)
                : new Group(GroupType::Generation, (string) $id))->values()->all(),
            ...array_map(fn (Department $department) => new Group(GroupType::Department, $department->value), $this->departments()),
            ...($this->isPlayer() ? [new Group(GroupType::Players)] : []),
            ...array_map(fn (CustomRole $custom) => new Group(GroupType::CustomRole, (string) $custom->id), $this->customRoles()),
        ];
    }

    /**
     * The director plans everything; a head of a department the build days and
     * fittings of that department.
     */
    public function canPlanEvent(EventKind $kind, ?Department $department): bool
    {
        return $this->canPlan()
            || ($kind->isOpenToSignup() && in_array($department, $this->headOf(), true));
    }

    /**
     * Availability and the reason of a cancellation are private.
     */
    public function canSeeAnswersOf(ProductionMember $member): bool
    {
        return $this->canPlan()
            || $this->id === $member->id
            || array_intersect(array_column($this->headOf(), 'value'), array_column($member->departments(), 'value')) !== [];
    }

    public function canHandleCancellationsOf(ProductionMember $member): bool
    {
        return $this->canOverseePlanning() && $this->canSeeAnswersOf($member);
    }

    /** Everyone but the players: they see their own. */
    public function canSeeLooks(): bool
    {
        return ! $this->isOnlyActor();
    }

    public function canSeeLook(Look $look): bool
    {
        return $this->canSeeLooks() || $look->casting->production_member_id === $this->id;
    }

    /** Everything, except what the other players wear. */
    public function canSeeWork(Workable $work): bool
    {
        return ! $work instanceof LookItem || $work->isOwnedBy($this) || $this->canSeeLook($work->look);
    }

    /** The department, and players at their own look. */
    public function canAddPhotoTo(Look $look): bool
    {
        return $this->canManageWork(Department::Wardrobe) || $look->casting->production_member_id === $this->id;
    }

    public function canRemoveIdea(Idea $idea): bool
    {
        return $this->canModerateIdeas() || $idea->created_by === $this->id;
    }

    public function canRemoveReply(IdeaReply $reply): bool
    {
        return $this->canModerateIdeas() || $reply->production_member_id === $this->id;
    }

    public function canRemove(LookPhoto $photo): bool
    {
        return $this->canManageWork(Department::Wardrobe) || $photo->uploaded_by === $this->id;
    }

    /** What the group has, for as long as the production runs. */
    public function canUseInventory(Production $production): bool
    {
        return $production->inventory_id !== null && $production->closed_at === null && $this->canOverseePlanning();
    }

    /**
     * Work without a department belongs to the whole production.
     */
    public function canManageWork(?Department $department): bool
    {
        return $department === null ? $this->canPlan() : $this->canManage($department);
    }

    /**
     * Everything about it. Of what is in the script that is for the
     * department; a loose task is also of whoever does it.
     */
    public function canEditWork(Workable $work): bool
    {
        return $this->canManageWork($work->department()) || ($work instanceof Task && $work->isOwnedBy($this));
    }

    /**
     * How far it is: also for whoever arranges it.
     */
    public function canProgressWork(Workable $work): bool
    {
        return $this->canEditWork($work) || $work->isOwnedBy($this);
    }

    /**
     * The costs of a whole department, or of the general work.
     */
    public function canSeeCosts(?Department $department): bool
    {
        return $this->canPlan()
            || $this->isHead()
            || in_array($department, $this->departments(), true);
    }

    public function canSeeCostOf(Workable $work): bool
    {
        return $this->canSeeCosts($work->department()) || $work->isOwnedBy($this);
    }

    /**
     * What someone asked for before they were let in.
     *
     * @return HasOne<Application, $this>
     */
    public function application(): HasOne
    {
        return $this->hasOne(Application::class);
    }

    public function renewCalendar(): void
    {
        $this->forceFill(['calendar_token' => Str::random(40)])->save();
    }

    public function calendarUrl(): ?string
    {
        return $this->calendar_token === null ? null : route('calendar', $this->calendar_token);
    }

    /**
     * @return list<AnnotationType>
     */
    public function annotationTypes(): array
    {
        return array_values(array_filter(
            AnnotationType::cases(),
            fn (AnnotationType $type) => $this->canAnnotate($type),
        ));
    }

    public function renewInvite(): void
    {
        $this->invite_token = Str::random(40);
    }

    public function inviteUrl(): ?string
    {
        return $this->invite_token === null
            ? null
            : route('invitations.show', $this->invite_token);
    }
}
