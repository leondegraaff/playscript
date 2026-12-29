<?php

namespace App\Http\Controllers;

use App\Enums\Department;
use App\Enums\EventKind;
use App\Enums\SetElementStatus;
use App\Enums\TechKind;
use App\Models\Annotation;
use App\Models\Production;
use App\Models\Scene;
use App\Models\SetElement;
use App\Models\SetState;
use App\Support\ChangeoverCalculator;
use App\Support\InventoryView;
use App\Support\Photos;
use App\Support\SceneClock;
use App\Support\WorkFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Scenery and cues at the start of a scene.
 */
class SetController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $member = $production->memberFor($request->user()) ?? abort(404);
        $calculator = ChangeoverCalculator::of($production);
        $clock = new SceneClock($production, []);
        $scene = fn (Scene $scene) => $scene->only('id', 'number', 'title');

        $scenes = Scene::inOrder($production);
        $marked = Annotation::query()
            ->join('blocks', 'blocks.id', '=', 'annotations.block_id')
            ->where('subject_type', 'set_element')
            ->whereIn('blocks.scene_id', $scenes->modelKeys())
            ->distinct()
            ->get(['annotations.subject_id', 'blocks.scene_id'])
            ->groupBy('subject_id');

        $elements = $production->setElements()->with('states')->get();
        $items = InventoryView::forWork($production, $member, $elements);

        return Inertia::render('productions/departments/set', [
            'elements' => $elements->map(fn (SetElement $element) => [
                ...$element->toWork($member),
                'name' => $element->name,
                'acquire' => $element->acquire?->value,
                'photo' => Photos::tag($element->photo_path),
                'inventory' => $items[$element->id] ?? [],
                'scenes' => $scenes->whereIn('id', [...$element->states->pluck('scene_id'), ...$marked->get($element->id)?->pluck('scene_id') ?? []])->map($scene)->values(),
                'is_marked' => $marked->has($element->id),
            ]),
            'members' => $production->memberOptions(),
            'can_plan_build_day' => $member->canPlanEvent(EventKind::BuildDay, Department::Set),
            'scenes' => $scenes->map(fn (Scene $item) => [
                ...$scene($item),
                'setting' => $item->setting,
                'states' => (object) $calculator->statesIn($item),
                'photo' => Photos::tag($item->set_photo_path),
            ]),
            'changeovers' => array_map(fn (array $changeover) => [
                ...$changeover,
                'from' => $scene($changeover['from']),
                'to' => $scene($changeover['to']),
                // More than the music between the scenes leaves for it.
                'is_tight' => $changeover['seconds'] !== null
                    && ($pause = $clock->pauseBefore($changeover['to'])) !== null
                    && $changeover['seconds'] > $pause,
            ], $calculator->changeovers()),
        ]);
    }

    public function storeElement(Request $request, Production $production): RedirectResponse
    {
        $production->setElements()->create([
            ...$this->validatedElement($request, $production),
            'position' => (int) $production->setElements()->max('position') + 1,
        ]);

        return back();
    }

    public function updateElement(Request $request, Production $production, SetElement $setElement): RedirectResponse
    {
        $setElement->update($this->validatedElement($request, $production, $setElement));

        return back();
    }

    public function moveElement(Request $request, Production $production, SetElement $setElement): RedirectResponse
    {
        $data = $request->validate(['by' => ['required', Rule::in([-1, 1])]]);

        DB::transaction(function () use ($production, $setElement, $data): void {
            $production->lock();
            $ids = $production->setElements()->pluck('id')->all();
            $from = (int) array_search($setElement->id, $ids, true);
            $to = max(0, min(count($ids) - 1, $from + (int) $data['by']));
            array_splice($ids, $to, 0, array_splice($ids, $from, 1));

            foreach ($ids as $position => $id) {
                SetElement::query()->whereKey($id)->update(['position' => $position + 1]);
            }
        });

        return back();
    }

    public function destroyElement(Production $production, SetElement $setElement): RedirectResponse
    {
        if (Annotation::query()->where('subject_type', 'set_element')->where('subject_id', $setElement->id)->exists()) {
            throw ValidationException::withMessages(['element' => __('messages.element_marked', ['name' => $setElement->name])]);
        }

        $setElement->delete();
        Photos::delete($setElement->photo_path);

        return back();
    }

    /**
     * An empty state takes over the one of the scene before.
     */
    public function updateState(Request $request, Production $production, Scene $scene): RedirectResponse
    {
        $data = $request->validate([
            'set_element_id' => ['required', 'integer', Rule::exists('set_elements', 'id')->where('production_id', $production->id)],
            'state' => ['present', 'nullable', 'string', 'max:255'],
            'changed_by' => ['present', 'nullable', 'string', 'max:255'],
            'change_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
        ]);
        $key = ['set_element_id' => $data['set_element_id'], 'scene_id' => $scene->id];

        if ($data['state'] === null) {
            SetState::query()->where($key)->delete();
        } else {
            SetState::query()->updateOrCreate($key, collect($data)->only('state', 'changed_by', 'change_seconds')->all());
        }

        return back();
    }

    public function updateTech(Request $request, Production $production, Scene $scene): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::enum(TechKind::class)],
            'name' => ['present', 'nullable', 'string', 'max:255'],
        ]);

        if ($data['name'] === null) {
            $scene->techStates()->where('kind', $data['kind'])->delete();
        } else {
            $scene->techStates()->updateOrCreate(['kind' => $data['kind']], ['name' => $data['name']]);
        }

        return back();
    }

    public function elementPhoto(Production $production, SetElement $setElement): StreamedResponse
    {
        return Photos::response($setElement->photo_path);
    }

    public function storeElementPhoto(Request $request, Production $production, SetElement $setElement): RedirectResponse
    {
        Photos::replace($request, $production, $setElement);

        return back();
    }

    public function destroyElementPhoto(Production $production, SetElement $setElement): RedirectResponse
    {
        Photos::clear($setElement);

        return back();
    }

    public function photo(Production $production, Scene $scene): StreamedResponse
    {
        return Photos::response($scene->set_photo_path);
    }

    public function storePhoto(Request $request, Production $production, Scene $scene): RedirectResponse
    {
        Photos::replace($request, $production, $scene, 'set_photo_path');

        return back();
    }

    public function destroyPhoto(Production $production, Scene $scene): RedirectResponse
    {
        Photos::clear($scene, 'set_photo_path');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedElement(Request $request, Production $production, ?SetElement $element = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('set_elements')->where('production_id', $production->id)->ignore($element)],
            ...WorkFields::rules($production->memberFor($request->user()) ?? abort(404), Department::Set, SetElementStatus::class),
        ]);
    }
}
