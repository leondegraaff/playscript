<?php

namespace App\Http\Controllers;

use App\Enums\CueKind;
use App\Enums\CueStatus;
use App\Enums\Department;
use App\Models\Cue;
use App\Models\Production;
use App\Models\Scene;
use App\Models\TechState;
use App\Support\CueNumberer;
use App\Support\CuePlaces;
use App\Support\Paper;
use App\Support\WorkFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The cue list of light and sound.
 */
class CueController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $member = $production->memberFor($request->user()) ?? abort(404);
        $places = CuePlaces::of($production);

        return Inertia::render('productions/departments/tech', [
            'cues' => $places->sorted($production->cues()->with('scene', 'owner')->get())->map(fn (Cue $cue) => [
                ...$cue->toWork($member),
                ...self::row($cue, $places),
                'description' => $cue->description,
                'script_text' => $cue->script_text,
                'can_remove' => ! $cue->isFromScript() || $cue->isOrphaned(),
            ]),
            'scenes' => Scene::inOrder($production)->load('techStates')->map(fn (Scene $scene) => [
                ...$scene->only('id', 'number', 'title'),
                'tech' => (object) $scene->techStates->mapWithKeys(fn (TechState $state) => [$state->kind->value => $state->name])->all(),
            ]),
            'version' => Paper::version($production),
            'members' => $production->memberOptions(),
        ]);
    }

    /**
     * During a performance. It needs nothing from the server once it is open.
     */
    public function follow(Production $production): Response
    {
        $places = CuePlaces::of($production);
        $cues = $production->cues()->whereNull('orphaned_at')->with('scene')->get();

        return Inertia::render('productions/departments/follow', [
            'cues' => $places->sorted($cues)->map(fn (Cue $cue) => [...self::row($cue, $places), 'note' => $cue->note]),
        ]);
    }

    /**
     * What no mark in the script says.
     */
    public function store(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::enum(CueKind::class)],
            ...$this->placeRules($production),
            'description' => ['required', 'string', 'max:255'],
            ...$this->workRules($request, $production),
        ]);

        DB::transaction(function () use ($production, $data): void {
            $production->lock();
            $cue = new Cue($data);
            CueNumberer::number($cue, $production->cues()->get(), CuePlaces::of($production));
            $production->cues()->save($cue);
        });

        return back();
    }

    public function update(Request $request, Production $production, Cue $cue): RedirectResponse
    {
        $cue->update($request->validate([
            ...$cue->isFromScript() ? [] : $this->placeRules($production),
            'description' => [$cue->isFromScript() ? 'nullable' : 'required', 'string', 'max:255'],
            ...$this->workRules($request, $production),
        ]));

        return back();
    }

    public function destroy(Production $production, Cue $cue): RedirectResponse
    {
        if ($cue->isFromScript() && ! $cue->isOrphaned()) {
            throw ValidationException::withMessages(['cue' => __('messages.cue_in_script', ['name' => $cue->label()])]);
        }

        $cue->delete();

        return back();
    }

    public function renumber(Production $production): RedirectResponse
    {
        CueNumberer::renumber($production);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(Cue $cue, CuePlaces $places): array
    {
        return [
            'id' => $cue->id,
            'label' => $cue->label(),
            'kind' => $cue->kind->value,
            'scene' => $cue->scene?->only('id', 'number', 'title'),
            'moment' => $places->momentOf($cue),
            'text' => $cue->text(),
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function placeRules(Production $production): array
    {
        return [
            'scene_id' => ['required', 'integer', Rule::exists('scenes', 'id')->where('production_id', $production->id)],
            'moment' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function workRules(Request $request, Production $production): array
    {
        $rules = WorkFields::rules($production->memberFor($request->user()) ?? abort(404), Department::Tech, CueStatus::class);
        unset($rules['acquire'], $rules['cost_cents']);

        return $rules;
    }
}
