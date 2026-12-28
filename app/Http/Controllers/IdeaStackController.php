<?php

namespace App\Http\Controllers;

use App\Models\IdeaStack;
use App\Models\Production;
use App\Support\IdeaBoard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IdeaStackController extends Controller
{
    public function store(Request $request, Production $production): RedirectResponse
    {
        $production->ideaStacks()->create([
            ...$this->validated($request, $production),
            'position' => (int) $production->ideaStacks()->max('position') + 1,
        ]);

        return back();
    }

    public function update(Request $request, Production $production, IdeaStack $ideaStack): RedirectResponse
    {
        $ideaStack->update($this->validated($request, $production, $ideaStack));

        return back();
    }

    /**
     * To another place in the row.
     */
    public function move(Request $request, Production $production, IdeaStack $ideaStack): RedirectResponse
    {
        $data = $request->validate(['position' => ['required', 'integer', 'min:0']]);

        DB::transaction(function () use ($production, $ideaStack, $data): void {
            $production->lock();
            $stacks = array_values($production->ideaStacks()->whereKeyNot($ideaStack->id)->get()->all());
            array_splice($stacks, (int) $data['position'], 0, [$ideaStack]);

            foreach ($stacks as $position => $stack) {
                $stack->update(['position' => $position]);
            }
        });

        return back();
    }

    public function destroy(Production $production, IdeaStack $ideaStack): RedirectResponse
    {
        IdeaBoard::removeStack($production, $ideaStack);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Production $production, ?IdeaStack $stack = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('idea_stacks', 'name')->where('production_id', $production->id)->ignore($stack?->id)],
        ]);
    }
}
