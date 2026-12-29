<?php

namespace App\Http\Controllers;

use App\Jobs\MakeVoiceClips;
use App\Models\Character;
use App\Models\Production;
use App\Models\Scene;
use App\Support\SoundFile;
use App\Support\TtsGenerator;
use App\Support\VoiceCast;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The director gives characters a voice of the server.
 */
class VoiceController extends Controller
{
    public function update(Request $request, Production $production, Character $character): RedirectResponse
    {
        $data = $request->validate(['voice' => ['nullable', 'string', Rule::in(array_keys(VoiceCast::all()))]]);
        $character->forceFill(['tts_voice' => $data['voice'] ?? null])->save();
        MakeVoiceClips::forScenes(...Scene::query()
            ->where('production_id', $production->id)
            ->whereHas('blocks', fn ($blocks) => $blocks->where('character_id', $character->id))
            ->pluck('id')->all());

        return back();
    }

    public function sample(Production $production, string $voice, TtsGenerator $generator): BinaryFileResponse
    {
        abort_unless(TtsGenerator::speaks($production) && isset(VoiceCast::all()[$voice]), 404);

        try {
            return SoundFile::response($generator->sample($production, $voice));
        } catch (ConnectionException|RequestException $error) {
            report($error);
            abort(503);
        }
    }
}
