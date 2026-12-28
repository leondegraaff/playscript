<?php

namespace App\Actions;

use App\Enums\CharacterKind;
use App\Models\Character;
use App\Models\Production;
use App\Support\SpeakerNames;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaveCharacter
{
    /**
     * @param  list<string>  $aliases
     */
    public function handle(Production $production, Character $character, string $name, array $aliases, CharacterKind $kind): Character
    {
        $name = Str::squish($name);

        // Unique by key, without the character's own name.
        $aliases = collect($aliases)
            ->map(fn (string $alias) => Str::squish($alias))
            ->filter(fn (string $alias) => $alias !== '' && SpeakerNames::key($alias) !== SpeakerNames::key($name))
            ->keyBy(fn (string $alias) => SpeakerNames::key($alias));

        return DB::transaction(function () use ($production, $character, $name, $aliases, $kind): Character {
            $production->lock();
            $taken = SpeakerNames::of($production);

            $this->ensureFree($taken, $character, 'name', $name);
            $aliases->each(fn (string $alias) => $this->ensureFree($taken, $character, 'aliases', $alias));

            $character->fill(['name' => $name, 'kind' => $kind]);

            if (! $character->exists) {
                $character->position = (int) $production->characters()->max('position') + 1;
            }

            $production->characters()->save($character);

            foreach ($character->aliases()->get() as $existing) {
                $new = $aliases->pull(SpeakerNames::key($existing->alias));
                $new === null ? $existing->delete() : $existing->update(['alias' => $new]);
            }

            $character->aliases()->createMany($aliases->values()->map(fn (string $alias) => ['alias' => $alias])->all());

            return $character;
        });
    }

    /**
     * @param  array<string, Character>  $taken
     */
    private function ensureFree(array $taken, Character $character, string $field, string $name): void
    {
        $owner = $taken[SpeakerNames::key($name)] ?? null;

        if ($owner !== null && ! $owner->is($character)) {
            throw ValidationException::withMessages([
                $field => __('messages.name_taken', ['name' => $name, 'character' => $owner->name]),
            ]);
        }
    }
}
