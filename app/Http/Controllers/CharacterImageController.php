<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Models\CharacterImage;
use App\Models\Production;
use App\Support\CharacterDossier;
use App\Support\Photos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CharacterImageController extends Controller
{
    private const MAX = 12;

    public function show(Request $request, Production $production, Character $character, CharacterImage $image): StreamedResponse
    {
        $dossier = new CharacterDossier($production, $production->memberFor($request->user()) ?? abort(404));
        abort_unless($dossier->shows($image), 404);

        return Photos::response($image->path);
    }

    public function store(Request $request, Production $production, Character $character): RedirectResponse
    {
        $request->validate(['photo' => Photos::RULES]);

        DB::transaction(function () use ($request, $production, $character): void {
            $production->lock();

            if ($character->images()->count() >= self::MAX) {
                throw ValidationException::withMessages(['photo' => __('messages.character_images_full', ['count' => self::MAX])]);
            }

            /** @var UploadedFile $file */
            $file = $request->file('photo');
            $character->images()->create([
                'production_id' => $production->id,
                'path' => $file->store("productions/{$production->id}/characters"),
                'position' => (int) $character->images()->max('position') + 1,
                'uploaded_by' => $production->memberFor($request->user())?->id,
            ]);
        });

        return back();
    }

    public function update(Request $request, Production $production, Character $character, CharacterImage $image): RedirectResponse
    {
        $data = $request->validate([
            'caption' => ['nullable', 'string', 'max:150'],
            'is_shared' => ['required', 'boolean'],
            'is_portrait' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($production, $character, $image, $data): void {
            $production->lock();

            if ($data['is_portrait']) {
                $character->images()->whereKeyNot($image->id)->update(['is_portrait' => false]);
            }

            $image->update([...$data, 'caption' => $data['caption'] ?? null]);
        });

        return back();
    }

    public function destroy(Production $production, Character $character, CharacterImage $image): RedirectResponse
    {
        $image->delete();
        Photos::delete($image->path);

        return back();
    }
}
