<?php

namespace App\Http\Controllers;

use App\Actions\SaveCharacterPart;
use App\Enums\DossierPart;
use App\Http\Requests\Script\CharacterPartRequest;
use App\Models\Character;
use App\Models\CharacterPart;
use App\Models\Production;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CharacterPartController extends Controller
{
    public function update(CharacterPartRequest $request, Production $production, Character $character, SaveCharacterPart $save): RedirectResponse
    {
        $data = $request->validated();

        $save->handle(
            $character,
            $production->memberFor($request->user()) ?? abort(404),
            DossierPart::from($data['kind']),
            isset($data['id']) ? (int) $data['id'] : null,
            isset($data['version']) ? (int) $data['version'] : null,
            $data['title'] ?? null,
            $data['content'],
            $request->boolean('is_shared'),
        );

        return back();
    }

    /**
     * Only the parts that were named when it was asked, and never a secret.
     */
    public function share(Request $request, Production $production, Character $character): RedirectResponse
    {
        $data = $request->validate(['parts' => ['required', 'array'], 'parts.*' => ['integer']]);

        DB::transaction(function () use ($production, $character, $data): void {
            $production->lock();
            $character->parts()
                ->whereKey($data['parts'])
                ->where('is_shared', false)
                ->where('kind', '<>', DossierPart::Secret)
                ->get()
                // Whoever has it open would put the lock back without knowing.
                ->each(fn (CharacterPart $part) => $part->update(['is_shared' => true, 'version' => $part->version + 1]));
        });

        return back();
    }

    public function destroy(Request $request, Production $production, Character $character, CharacterPart $part): RedirectResponse
    {
        $data = $request->validate(['version' => ['required', 'integer']]);

        DB::transaction(function () use ($production, $part, $data): void {
            $production->lock();
            SaveCharacterPart::refuseOther($part->refresh(), (int) $data['version']);
            $part->delete();
        });

        return back();
    }
}
