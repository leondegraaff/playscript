<?php

namespace App\Http\Controllers;

use App\Enums\RelationKind;
use App\Models\CharacterRelation;
use App\Models\Production;
use App\Support\CharacterDossier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CharacterRelationController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $member = $production->memberFor($request->user()) ?? abort(404);
        $isPreview = $request->query('as') === 'player' && $member->canEditScript();

        return Inertia::render('productions/relations', [
            ...(new CharacterDossier($production, $member, $isPreview))->web(),
            'is_preview' => $isPreview,
            'can_preview' => $member->canEditScript(),
        ]);
    }

    public function store(Request $request, Production $production): RedirectResponse
    {
        $production->characterRelations()->create($this->validated($request, $production));

        return back();
    }

    public function update(Request $request, Production $production, CharacterRelation $characterRelation): RedirectResponse
    {
        $characterRelation->update($this->validated($request, $production));

        return back();
    }

    public function destroy(Production $production, CharacterRelation $characterRelation): RedirectResponse
    {
        $characterRelation->delete();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Production $production): array
    {
        $character = ['required', 'integer', Rule::exists('characters', 'id')->where('production_id', $production->id)];
        $data = $request->validate([
            'character_id' => $character,
            'other_character_id' => [...$character, 'different:character_id'],
            'kind' => ['required', Rule::enum(RelationKind::class)],
            'label' => ['required', 'string', 'max:100'],
            'end_kind' => ['nullable', Rule::enum(RelationKind::class)],
            'end_label' => ['nullable', 'string', 'max:100'],
            'is_shared' => ['required', 'boolean'],
        ]);
        $pair = [(int) $data['character_id'], (int) $data['other_character_id']];

        return [
            ...$data,
            'character_id' => min($pair),
            'other_character_id' => max($pair),
            'end_kind' => $data['end_kind'] ?? null,
            'end_label' => $data['end_label'] ?? null,
        ];
    }
}
