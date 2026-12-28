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
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $production_id
 * @property int|null $user_id
 * @property string $display_name
 * @property MemberRole $role
 * @property Department|null $department
 * @property string|null $invite_token
 * @property bool $is_department_head
 * @property Carbon|null $recording_consent_at
 * @property string|null $calendar_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['display_name', 'role', 'department', 'is_department_head'])]
#[Hidden(['invite_token', 'calendar_token'])]
class ProductionMember extends Model
{
    /** @use HasFactory<ProductionMemberFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => MemberRole::class,
            'department' => Department::class,
            'is_department_head' => 'boolean',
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
        return $this->role->canReviewRecordings() || $this->castings()->exists();
    }

    public function canManageMusic(): bool
    {
        return $this->role->canReviewRecordings() || $this->department === Department::Band;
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
        return $this->role->canPlan() || $this->is_department_head;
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
            ...($this->department === null ? [] : [new Group(GroupType::Department, $this->department->value)]),
        ];
    }

    /**
     * The director plans everything; a head of a department the build days and
     * fittings of that department.
     */
    public function canPlanEvent(EventKind $kind, ?Department $department): bool
    {
        return $this->role->canPlan()
            || ($this->is_department_head && $kind->isOpenToSignup() && $department !== null && $department === $this->department);
    }

    /**
     * Availability and the reason of a cancellation are private.
     */
    public function canSeeAnswersOf(ProductionMember $member): bool
    {
        return $this->role->canPlan()
            || $this->id === $member->id
            || ($this->is_department_head && $this->department !== null && $this->department === $member->department);
    }

    public function canHandleCancellationsOf(ProductionMember $member): bool
    {
        return $this->canOverseePlanning() && $this->canSeeAnswersOf($member);
    }

    /** Everyone but the players: they see their own. */
    public function canSeeLooks(): bool
    {
        return $this->role !== MemberRole::Actor;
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
        return $this->role->canModerateIdeas() || $idea->created_by === $this->id;
    }

    public function canRemoveReply(IdeaReply $reply): bool
    {
        return $this->role->canModerateIdeas() || $reply->production_member_id === $this->id;
    }

    public function canRemove(LookPhoto $photo): bool
    {
        return $this->canManageWork(Department::Wardrobe) || $photo->uploaded_by === $this->id;
    }

    /**
     * Work without a department belongs to the whole production.
     */
    public function canManageWork(?Department $department): bool
    {
        return $department === null ? $this->role->canPlan() : $this->role->canManage($department, $this->department);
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
        return $this->role->canPlan()
            || $this->is_department_head
            || ($this->role === MemberRole::Department && $department !== null && $department === $this->department);
    }

    public function canSeeCostOf(Workable $work): bool
    {
        return $this->canSeeCosts($work->department()) || $work->isOwnedBy($this);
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
            fn (AnnotationType $type) => $this->role->canAnnotate($type, $this->department),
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
