<?php

namespace App\Http\Controllers;

use App\Actions\SyncAttendees;
use App\Models\Generation;
use App\Models\Production;
use App\Support\LookFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GenerationController extends Controller
{
    public function store(Request $request, Production $production): RedirectResponse
    {
        $production->generations()->create([
            ...$this->validated($request, $production),
            'position' => (int) $production->generations()->max('position') + 1,
        ]);

        return back();
    }

    public function update(Request $request, Production $production, Generation $generation): RedirectResponse
    {
        $generation->update($this->validated($request, $production, $generation));

        return back();
    }

    public function destroy(Production $production, Generation $generation, SyncAttendees $attendees): RedirectResponse
    {
        LookFiles::during($production, fn () => $generation->delete());
        $attendees->upcoming($production);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Production $production, ?Generation $generation = null): array
    {
        $request->merge(['letter' => mb_strtoupper($request->string('letter')->value())]);

        return $request->validate([
            'letter' => [
                'required', 'string', 'max:5',
                Rule::unique('generations')->where('production_id', $production->id)->ignore($generation),
            ],
            'label' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
