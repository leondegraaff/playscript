<?php

namespace App\Support;

use App\Enums\CleanupAudience;
use App\Enums\EventKind;
use App\Models\CleanupJob;
use App\Models\Event;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * What has to be cleaned up after one evening, and who does it.
 */
class CleanupList
{
    /**
     * Until it is shared it is there for the director only.
     */
    public static function isSeenBy(Event $event, ProductionMember $member): bool
    {
        return $member->canPlan() || self::isShared($event);
    }

    public static function isShared(Event $event): bool
    {
        return $event->isPublished() && $event->cleanup_shared_at !== null;
    }

    /**
     * The date of the evening that is cleaned up now. After a late show that
     * goes on past midnight.
     */
    public static function day(): string
    {
        return LocalClock::now()->subHours(6)->toDateString();
    }

    /**
     * The shared lists of today, for the start page.
     *
     * @return list<array{id: int, start_time: string, jobs: list<string>}>
     */
    public static function today(Production $production, ProductionMember $member): array
    {
        return array_values(ShowDays::of($production)
            ->filter(fn (Event $event) => $event->date === self::day() && self::isShared($event))
            ->map(fn (Event $event) => [
                'id' => $event->id,
                'start_time' => $event->start_time,
                'jobs' => array_values($event->cleanupJobs()
                    ->whereNull('done_at')
                    ->whereRelation('members', 'production_members.id', $member->id)
                    ->pluck('title')->all()),
            ])->all());
    }

    /**
     * What one member may know: names, but not who cancelled.
     *
     * @return list<array<string, mixed>>
     */
    public static function forMember(Event $event, ProductionMember $member): array
    {
        $helped = DB::table('cleanup_job_members')->where('production_member_id', $member->id)->where('is_helper', true)->pluck('cleanup_job_id');

        return array_values($event->cleanupJobs()->with('members')->get()->map(fn (CleanupJob $job) => [
            ...$job->only('id', 'title', 'destination', 'extra'),
            'audience' => $job->audience->value,
            'is_done' => $job->done_at !== null,
            'is_mine' => $job->members->contains($member),
            'is_helping' => $helped->contains($job->id),
            'names' => $job->members->pluck('display_name')->all(),
        ])->all());
    }

    /**
     * Two at once make one tick, of the first.
     */
    public static function tick(CleanupJob $job, ProductionMember $by, bool $isDone): void
    {
        CleanupJob::query()->whereKey($job->id)
            ->when($isDone, fn ($query) => $query->whereNull('done_at'))
            ->update($isDone ? ['done_at' => now(), 'done_by' => $by->id] : ['done_at' => null, 'done_by' => null]);
    }

    /**
     * Someone who is free joins in, or leaves again. What the director gave
     * stays. When the job was done or went to everybody meanwhile there is
     * nothing to help with.
     */
    public static function help(CleanupJob $job, ProductionMember $member, bool $isOn): void
    {
        DB::transaction(function () use ($job, $member, $isOn): void {
            $job->event->production->lock();
            $job->refresh();

            if (! $isOn) {
                $job->members()->wherePivot('is_helper', true)->detach($member->id);
            } elseif ($job->done_at === null && $job->audience === CleanupAudience::Members && ! $job->members()->whereKey($member->id)->exists()) {
                $job->members()->attach($member->id, ['is_helper' => true]);
            }
        });
    }

    /**
     * Cleaning up is mostly after the last performance.
     *
     * @param  Collection<int, Event>  $days
     */
    public static function pick(Collection $days, ?int $id): ?Event
    {
        return $days->firstWhere('id', $id)
            ?? $days->last(fn (Event $event) => $event->kind === EventKind::Performance)
            ?? $days->last();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function jobs(Event $event): array
    {
        return array_values($event->cleanupJobs()->with('members')->get()->map(fn (CleanupJob $job) => [
            ...$job->only('id', 'title', 'destination', 'extra'),
            'audience' => $job->audience->value,
            'members' => $job->members->modelKeys(),
            'is_done' => $job->done_at !== null,
        ])->all());
    }

    /**
     * Everybody by name, with whether they are there that evening. Only for
     * the director, because it says who cancelled.
     *
     * @return list<array{id: int, display_name: string, is_here: bool, has_cancelled: bool}>
     */
    public static function people(Event $event): array
    {
        $attendees = $event->attendees()->get()->keyBy('production_member_id');

        return array_values($event->production->members()->orderBy('display_name')->get()->map(fn (ProductionMember $member) => [
            'id' => $member->id,
            'display_name' => $member->display_name,
            'is_here' => $attendees->get($member->id)?->hasCancelled() === false,
            'has_cancelled' => $attendees->get($member->id)?->hasCancelled() === true,
        ])->all());
    }

    /**
     * The other evenings with a list, of here and of where this user was the
     * director too. The newest first.
     *
     * @return Collection<int, Event>
     */
    public static function sources(User $user, Production $production, ?Event $event): Collection
    {
        $productions = [$production->id, ...TaskTakeover::sources($user, $production)->modelKeys()];

        return Event::query()
            ->with('production')
            ->withCount('cleanupJobs')
            ->whereIn('production_id', $productions)
            ->whereHas('cleanupJobs')
            ->whereKeyNot($event?->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * At the end.
     *
     * @param  array<string, mixed>  $data
     */
    public static function add(Event $event, array $data): CleanupJob
    {
        return DB::transaction(function () use ($event, $data): CleanupJob {
            $event->production->lock();

            return $event->cleanupJobs()->create([...$data, 'position' => self::next($event)]);
        });
    }

    /**
     * The work without the names.
     */
    public static function takeOver(Event $source, Event $target): void
    {
        DB::transaction(function () use ($source, $target): void {
            $target->production->lock();
            $position = self::next($target);

            foreach ($source->cleanupJobs()->get() as $job) {
                $target->cleanupJobs()->create([...$job->only('title', 'audience', 'destination', 'extra'), 'position' => $position++]);
            }
        });
    }

    /**
     * @param  list<int>  $ids
     */
    public static function arrange(Event $event, array $ids): void
    {
        DB::transaction(function () use ($event, $ids): void {
            $event->production->lock();
            $jobs = $event->cleanupJobs()->get()->keyBy('id');

            if ($jobs->count() !== count($ids) || $jobs->keys()->diff($ids)->isNotEmpty()) {
                throw ValidationException::withMessages(['jobs' => __('messages.cleanup_changed')]);
            }

            foreach ($ids as $position => $id) {
                $jobs->get($id)?->update(['position' => $position]);
            }
        });
    }

    /**
     * One at a time, so that two people who divide the work do not undo each
     * other. Who is named takes the place of 'everybody'.
     */
    public static function assign(CleanupJob $job, ProductionMember $member, bool $isOn): void
    {
        DB::transaction(function () use ($job, $member, $isOn): void {
            $job->event->production->lock();

            if ($isOn) {
                $job->members()->syncWithoutDetaching([$member->id]);
                $job->update(['audience' => CleanupAudience::Members]);
            } else {
                $job->members()->detach($member->id);
            }
        });
    }

    private static function next(Event $event): int
    {
        return $event->cleanupJobs()->exists() ? (int) $event->cleanupJobs()->max('position') + 1 : 0;
    }
}
