<?php

namespace App\Http\Controllers;

use App\Actions\ReviewRecording;
use App\Enums\GroupType;
use App\Models\PracticeStat;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Recording;
use App\Models\Scene;
use App\Notifications\RecordingReminder;
use App\Support\Group;
use App\Support\PlanningMembers;
use App\Support\PracticeScenes;
use App\Support\RecordingLine;
use App\Support\RecordingTodo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What the director hears and sees of the players.
 */
class AudioController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $data = $request->validate(['member' => ['nullable', 'integer'], 'scene' => ['nullable', 'integer']]);
        $players = $this->players($production);
        $todos = RecordingTodo::all($production);
        $player = $players->firstWhere('id', (int) ($data['member'] ?? 0));

        return Inertia::render('productions/audio/index', [
            'revision' => $this->revision($production),
            'groups' => $this->groups($production, $players),
            'players' => $players->map(fn (array $each) => [...$each, 'counts' => ($todos[$each['id']] ?? RecordingTodo::none())->counts()]),
            'toRemind' => $this->toRemind($request, $production, $todos)->count(),
            'chosen' => $player === null ? null : $this->recordings($player['id'], $todos[$player['id']] ?? RecordingTodo::none(), (int) ($data['scene'] ?? 0)),
        ]);
    }

    public function practice(Production $production): Response
    {
        $players = $this->players($production);
        $scenes = new PracticeScenes($production);
        $stats = PracticeStat::query()
            ->whereIn('production_member_id', $players->pluck('id'))
            ->where('since_revision', $this->revision($production) ?? 0)
            ->get()
            ->groupBy('production_member_id');

        return Inertia::render('productions/audio/practice', [
            'revision' => $this->revision($production),
            'groups' => $this->groups($production, $players),
            'scenes' => $scenes->all->map(fn (Scene $scene) => $scene->only('id', 'number', 'title')),
            'players' => $players->map(fn (array $each) => [
                ...$each,
                'scene_ids' => $scenes->of($each['id'])->pluck('id'),
                'practised' => (object) ($stats->get($each['id'])?->mapWithKeys(fn (PracticeStat $stat) => [
                    $stat->scene_id => ['count' => $stat->count, 'last_on' => $stat->last_practiced_on],
                ])->all() ?? []),
            ]),
        ]);
    }

    public function review(Request $request, Production $production, Recording $recording, ReviewRecording $review): RedirectResponse
    {
        Gate::authorize('review', $recording);
        $data = $request->validate([
            // What the director heard, and not what was recorded since.
            'tag' => ['required', 'string'],
            'approved' => ['required', 'boolean'],
            'note' => [Rule::requiredIf(! $request->boolean('approved')), 'nullable', 'string', 'max:255'],
        ]);
        /** @var ProductionMember $member */
        $member = $production->memberFor($request->user());
        $review->handle($recording, $member, $data['tag'], $request->boolean('approved') ? null : $data['note']);

        return back();
    }

    public function remind(Request $request, Production $production): RedirectResponse
    {
        $members = $this->toRemind($request, $production, RecordingTodo::all($production));
        $members->each(fn (ProductionMember $member) => (new RecordingReminder($member))->send());
        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('messages.recording_reminded', $members->count())]);

        return back();
    }

    /**
     * Everyone with a part, as the planning names them.
     *
     * @return Collection<int, array{id: int, name: string, roles: list<string>, groups: list<string>}>
     */
    private function players(Production $production): Collection
    {
        $names = PlanningMembers::of($production);

        return $production->members()->whereHas('castings')->orderBy('display_name')->get()->toBase()->map(fn (ProductionMember $member) => [
            'id' => $member->id,
            'name' => $member->display_name,
            'roles' => $names->rolesOf($member->id),
            'groups' => $names->groupsOf($member->id),
        ]);
    }

    /**
     * To filter on: everyone, the generations and the supporting cast.
     *
     * @param  Collection<int, array{id: int, name: string, roles: list<string>, groups: list<string>}>  $players
     * @return list<array{key: string, label: string}>
     */
    private function groups(Production $production, Collection $players): array
    {
        $present = $players->pluck('groups')->flatten();

        return array_values(array_filter(Group::options($production), fn (array $option) => $present->contains($option['key'])
            && in_array(Group::fromKey($option['key'])->type, [GroupType::Everyone, GroupType::Generation, GroupType::SupportingCast], true)));
    }

    private function revision(Production $production): ?int
    {
        return $production->revisions()->value('number');
    }

    /**
     * With lines to record and a way to be told; not whoever asks.
     *
     * @param  array<int, RecordingTodo>  $todos
     * @return Collection<int, ProductionMember>
     */
    private function toRemind(Request $request, Production $production, array $todos): Collection
    {
        // Nobody can record any more.
        $ids = $production->closed_at !== null ? [] : array_keys(array_filter($todos, fn (RecordingTodo $todo) => $todo->open() > 0));

        return $production->members()->whereKey($ids)->with('user')->get()->toBase()
            ->filter(fn (ProductionMember $member) => $member->user !== null
                && ! $member->user->is($request->user())
                && (new RecordingReminder($member))->via($member->user) !== []);
    }

    /**
     * @return array<string, mixed>
     */
    private function recordings(int $memberId, RecordingTodo $todo, int $sceneId): array
    {
        $recorded = fn (?Scene $scene): array => $scene === null ? [] : array_values(array_filter(
            $todo->lines($scene),
            fn (RecordingLine $line) => $line->recording !== null,
        ));
        $scene = $todo->scenes()->firstWhere('id', $sceneId)
            ?? $todo->scenes()->first(fn (Scene $scene) => $recorded($scene) !== [])
            ?? $todo->scenes()->first();

        return [
            'member_id' => $memberId,
            'scene_id' => $scene?->id,
            'scenes' => $todo->scenes()->map(fn (Scene $scene) => $scene->only('id', 'number', 'title')),
            'lines' => array_map(fn (RecordingLine $line) => [
                'text' => $line->text,
                'changed_in' => $line->block->changed_in_revision,
                'recording' => $line->recording?->toLine(),
            ], $recorded($scene)),
        ];
    }
}
