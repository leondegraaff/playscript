<?php

namespace App\Http\Controllers;

use App\Actions\RelinkMark;
use App\Enums\AnnotationType;
use App\Enums\Department;
use App\Enums\PropStatus;
use App\Models\Annotation;
use App\Models\Production;
use App\Models\Prop;
use App\Models\Scene;
use App\Support\IdeaUses;
use App\Support\InventoryView;
use App\Support\Photos;
use App\Support\SceneSummary;
use App\Support\ShowDays;
use App\Support\Subjects;
use App\Support\WorkFields;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PropController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $member = $production->memberFor($request->user()) ?? abort(404);
        $subjects = Subjects::of($production);
        $uses = [];

        foreach (Scene::inOrder($production) as $scene) {
            foreach (SceneSummary::of($scene, $subjects)->props() as $prop) {
                $uses[$prop['id']][] = [
                    'scene' => $scene->only('id', 'number', 'title'),
                    'used_by' => array_map(fn (int $id) => $subjects->name('character', $id), $prop['used_by']),
                ];
            }
        }

        $items = InventoryView::forWork($production, $member, $subjects->props);

        return Inertia::render('productions/departments/props', [
            'props' => $subjects->props->values()->map(fn (Prop $prop) => [
                ...$prop->toWork($member),
                ...$prop->only('name', 'location'),
                'acquire' => $prop->acquire?->value,
                'photo' => Photos::tag($prop->photo_path),
                'uses' => $uses[$prop->id] ?? [],
                'inventory' => $items[$prop->id] ?? [],
            ]),
            'marks' => $this->marks($production, $subjects),
            'has_days' => ShowDays::of($production)->isNotEmpty(),
            'members' => $production->memberOptions(),
        ]);
    }

    /**
     * From the page a form, from the editor a name. A name that exists is the
     * same prop.
     */
    public function store(Request $request, Production $production): RedirectResponse|JsonResponse
    {
        $data = $this->validated($request, $production);

        $idea = IdeaUses::asked($request, $production);

        $prop = DB::transaction(function () use ($request, $production, $data, $idea): Prop {
            $production->lock();
            $known = $this->named($production, $data['name']);

            if ($known !== null && ! $request->expectsJson()) {
                $this->refuseName($known);
            }

            if ($known !== null) {
                return $known;
            }

            $prop = $production->props()->create([...$data, 'photo_path' => $idea === null ? null : IdeaUses::copyPhoto($production, $idea)]);

            if ($idea !== null) {
                IdeaUses::made($production, $idea, $prop);
            }

            return $prop;
        });

        return $request->expectsJson()
            ? response()->json(['id' => $prop->id, 'subjects' => Subjects::of($production)->toArray()])
            : back();
    }

    public function update(Request $request, Production $production, Prop $prop): RedirectResponse
    {
        $data = $this->validated($request, $production);

        DB::transaction(function () use ($production, $prop, $data): void {
            $production->lock();
            $known = $this->named($production, $data['name']);

            if ($known !== null && $known->id !== $prop->id) {
                $this->refuseName($known);
            }

            $prop->update($data);
        });

        return back();
    }

    public function destroy(Production $production, Prop $prop): RedirectResponse
    {
        $numbers = Annotation::query()
            ->with('block.scene')
            ->where('subject_type', 'prop')
            ->where('subject_id', $prop->id)
            ->get()
            ->map(fn (Annotation $annotation) => $annotation->block->scene->number)
            ->filter(fn (?string $number) => $number !== null)
            ->unique();

        if ($numbers->isNotEmpty()) {
            throw ValidationException::withMessages([
                'prop' => __('messages.prop_marked', ['name' => $prop->name, 'scenes' => $numbers->join(', ', ' '.__('messages.and').' ')]),
            ]);
        }

        $prop->delete();
        Photos::delete($prop->photo_path);

        return back();
    }

    /**
     * The mark of something else becomes one of this prop.
     */
    public function relink(Request $request, Production $production, Prop $prop, RelinkMark $relink): RedirectResponse
    {
        $data = $request->validate(['mark' => ['required', 'uuid']]);
        $mark = Annotation::query()
            ->where('type', AnnotationType::Prop)
            ->where('mark_id', $data['mark'])
            ->whereRelation('block.scene', 'production_id', $production->id)
            ->firstOrFail();
        $relink->handle($production->memberFor($request->user()) ?? abort(404), $mark, $prop);

        return back();
    }

    public function photo(Production $production, Prop $prop): StreamedResponse
    {
        return Photos::response($prop->photo_path);
    }

    public function storePhoto(Request $request, Production $production, Prop $prop): RedirectResponse
    {
        Photos::replace($request, $production, $prop);

        return back();
    }

    public function destroyPhoto(Production $production, Prop $prop): RedirectResponse
    {
        Photos::clear($prop);

        return back();
    }

    /**
     * Every place in the script that marks a prop, to point it at another. Only
     * needed when something fell out of the script.
     *
     * @return list<array{id: string, label: string}>
     */
    private function marks(Production $production, Subjects $subjects): array
    {
        if ($subjects->props->every(fn (Prop $prop) => ! $prop->isOrphaned())) {
            return [];
        }

        return array_values(Annotation::query()
            ->with('block.scene')
            ->where('type', AnnotationType::Prop)
            ->whereRelation('block.scene', 'production_id', $production->id)
            ->get()
            ->unique('mark_id')
            ->sortBy(fn (Annotation $mark) => $mark->block->position)
            ->sortBy(fn (Annotation $mark) => $mark->block->scene->number, SORT_NATURAL)
            ->map(fn (Annotation $mark) => [
                'id' => $mark->mark_id,
                'label' => __('messages.scenes', ['numbers' => $mark->block->scene->number]).': '.implode(' · ', array_unique(array_filter([$mark->text, $subjects->name('prop', $mark->subject_id)]))),
            ])
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Production $production): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            ...WorkFields::rules($production->memberFor($request->user()) ?? abort(404), Department::Props, PropStatus::class),
        ]);
    }

    private function named(Production $production, string $name): ?Prop
    {
        return $production->props()->get()->first(fn (Prop $prop) => Str::lower(Str::squish($prop->name)) === Str::lower(Str::squish($name)));
    }

    private function refuseName(Prop $prop): never
    {
        throw ValidationException::withMessages(['name' => __('messages.prop_exists', ['name' => $prop->name])]);
    }
}
