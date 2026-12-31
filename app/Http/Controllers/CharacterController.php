<?php

namespace App\Http\Controllers;

use App\Actions\SaveCharacter;
use App\Enums\CharacterKind;
use App\Http\Requests\Script\CharacterRequest;
use App\Models\Annotation;
use App\Models\Block;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Production;
use App\Support\CharacterDossier;
use App\Support\IdeaUses;
use App\Support\LookFiles;
use App\Support\TtsGenerator;
use App\Support\VoiceCast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CharacterController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $member = $production->memberFor($request->user()) ?? abort(404);

        return Inertia::render('productions/characters', ['characters' => (new CharacterDossier($production, $member))->cards()]);
    }

    public function show(Request $request, Production $production, Character $character): Response
    {
        $member = $production->memberFor($request->user()) ?? abort(404);
        $isPreview = $request->query('as') === 'player' && $member->canEditScript();
        $dossier = new CharacterDossier($production, $member, $isPreview);

        $page = $dossier->page($character);
        $isOnlyPlanned = $production->charactersFor(null)->whereKey($character->id)->doesntExist();

        return Inertia::render('productions/character', [
            ...$page,
            'is_preview' => $isPreview,
            // Not for one that a player cannot open.
            'can_preview' => $member->canEditScript() && ! $isOnlyPlanned,
            'is_only_planned' => $isOnlyPlanned,
        ]);
    }

    /**
     * Who plays whom, and how they sound.
     */
    public function cast(Request $request, Production $production): Response
    {
        return Inertia::render('productions/cast', [
            'characters' => $production->charactersFor($production->memberFor($request->user()))
                ->with(['aliases', 'castings'])
                ->get()
                ->map(fn (Character $character) => [
                    'id' => $character->id,
                    'name' => $character->name,
                    'kind' => $character->kind->value,
                    'voice' => isset(VoiceCast::all()[$character->tts_voice]) ? $character->tts_voice : null,
                    'aliases' => $character->aliases->pluck('alias'),
                    'castings' => $character->castings->map(fn (Casting $casting) => [
                        'generation_id' => $casting->generation_id,
                        'member_id' => $casting->production_member_id,
                    ]),
                ]),
            'generations' => $production->generations()->get(['id', 'letter', 'label']),
            // To choose from; none without the server or the right.
            'voices' => TtsGenerator::speaks($production) && $request->user()->can('chooseVoices', $production) ? array_keys(VoiceCast::all()) : [],
            'members' => $production->members()->orderBy('display_name')->get(['id', 'display_name']),
        ]);
    }

    public function store(CharacterRequest $request, Production $production, SaveCharacter $save): RedirectResponse
    {
        $idea = IdeaUses::asked($request, $production);

        return DB::transaction(function () use ($request, $production, $save, $idea): RedirectResponse {
            $character = new Character;
            $response = $this->save($request, $production, $character, $save);

            if ($idea !== null) {
                IdeaUses::made($production, $idea, $character);
            }

            return $response;
        });
    }

    public function update(CharacterRequest $request, Production $production, Character $character, SaveCharacter $save): RedirectResponse
    {
        return $this->save($request, $production, $character, $save);
    }

    public function destroy(Production $production, Character $character): RedirectResponse
    {
        // Lines without a speaker would lose what the writer meant.
        if (Block::query()->where('character_id', $character->id)->exists()
            || Annotation::query()->where('subject_type', 'character')->where('subject_id', $character->id)->exists()) {
            throw ValidationException::withMessages([
                'character' => __('messages.character_speaks', ['name' => $character->name]),
            ]);
        }

        LookFiles::during($production, fn () => $character->delete());

        // Its own page is gone.
        return to_route('productions.characters.index', $production);
    }

    private function save(CharacterRequest $request, Production $production, Character $character, SaveCharacter $save): RedirectResponse
    {
        $save->handle(
            $production,
            $character,
            $request->validated('name'),
            $request->aliases(),
            CharacterKind::from($request->validated('kind')),
        );

        return back();
    }
}
