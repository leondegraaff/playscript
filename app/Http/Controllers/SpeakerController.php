<?php

namespace App\Http\Controllers;

use App\Actions\AssignSpeakers;
use App\Enums\BlockType;
use App\Models\Block;
use App\Models\Production;
use App\Support\SceneText;
use App\Support\SpeakerNames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class SpeakerController extends Controller
{
    private const NAME = ['string', 'max:100', 'not_regex:/[:,]/'];

    /**
     * The unknown speakers of the production with their number of lines, but
     * for the scene that is open: the editor knows those better.
     */
    public function index(Request $request, Production $production): JsonResponse
    {
        $unknown = Block::query()
            ->whereRelation('scene', 'production_id', $production->id)
            ->where('scene_id', '<>', $request->integer('scene'))
            ->where('type', BlockType::Dialogue)
            ->whereNull('character_id')
            ->whereNotNull('speaker')
            ->orderBy('id')
            ->pluck('speaker')
            ->groupBy(fn (string $speaker) => SpeakerNames::key($speaker))
            ->map(fn ($speakers) => ['name' => $speakers[0], 'count' => $speakers->count()]);

        return response()->json(['unknown' => $unknown->values()]);
    }

    /**
     * Decides who an unknown speaker is: an alias of the given character, or
     * a new character. The same speaker in other scenes follows.
     */
    public function store(Request $request, Production $production, AssignSpeakers $assign): JsonResponse
    {
        $data = $request->validate([
            'speaker' => ['required', ...self::NAME],
            'character_id' => ['nullable', 'integer', $this->ofProduction($production)],
            'scene_id' => ['nullable', 'integer'],
        ]);

        $characters = $assign->handle($production, [
            ['speaker' => $data['speaker'], 'character_id' => isset($data['character_id']) ? (int) $data['character_id'] : null],
        ], (int) ($data['scene_id'] ?? 0));

        return response()->json([
            'character_id' => $characters[$data['speaker']]?->id,
            'speakers' => SceneText::speakers($production, $production->memberFor($request->user())),
        ]);
    }

    /**
     * The same for the whole list at once.
     */
    public function update(Request $request, Production $production, AssignSpeakers $assign): JsonResponse
    {
        $data = $request->validate([
            'scene_id' => ['nullable', 'integer'],
            'choices' => ['required', 'array', 'list', 'max:500'],
            'choices.*.speaker' => ['required', ...self::NAME],
            'choices.*.character_id' => ['nullable', 'integer', $this->ofProduction($production)],
            'choices.*.alias_of' => ['nullable', ...self::NAME],
            'choices.*.is_plain' => ['boolean'],
        ]);

        $characters = $assign->handle($production, $data['choices'], (int) ($data['scene_id'] ?? 0));

        return response()->json([
            'choices' => array_map(
                fn (string|int $speaker) => ['speaker' => (string) $speaker, 'character_id' => $characters[$speaker]?->id],
                array_keys($characters),
            ),
            'speakers' => SceneText::speakers($production, $production->memberFor($request->user())),
        ]);
    }

    private function ofProduction(Production $production): Exists
    {
        return Rule::exists('characters', 'id')->where('production_id', $production->id);
    }
}
