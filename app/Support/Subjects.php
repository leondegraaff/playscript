<?php

namespace App\Support;

use App\Models\Character;
use App\Models\MusicItem;
use App\Models\Production;
use App\Models\Prop;
use App\Models\SetElement;
use Illuminate\Support\Collection;

/**
 * Everything a mark can point at, to look up by id.
 */
class Subjects
{
    /**
     * @param  Collection<int, Character>  $characters  by id, with aliases
     * @param  Collection<int, Prop>  $props  by id
     * @param  Collection<int, MusicItem>  $music  by id
     * @param  Collection<int, SetElement>  $elements  by id
     */
    public function __construct(
        public readonly Collection $characters,
        public readonly Collection $props,
        public readonly Collection $music,
        public readonly Collection $elements,
    ) {}

    public static function of(Production $production): self
    {
        return new self(
            $production->characters()->with('aliases')->get()->keyBy('id'),
            $production->props()->with('owner')->get()->keyBy('id'),
            $production->musicItems()->get()->keyBy('id'),
            $production->setElements()->get()->keyBy('id'),
        );
    }

    public function name(?string $type, ?int $id): ?string
    {
        return match ($type) {
            'character' => $this->characters->get($id)?->name,
            'prop' => $this->props->get($id)?->name,
            'set_element' => $this->elements->get($id)?->name,
            'music_item' => $this->music->get($id)?->title,
            default => null,
        };
    }

    /**
     * The characters whose name or alias is in the text, in cast order.
     *
     * @return list<int>
     */
    public function charactersIn(string $text): array
    {
        return array_values($this->characters
            ->filter(function (Character $character) use ($text): bool {
                foreach ([$character->name, ...$character->aliases->pluck('alias')] as $name) {
                    if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($name, '/').'(?![\p{L}\p{N}])/iu', $text) === 1) {
                        return true;
                    }
                }

                return false;
            })
            ->keys()
            ->all());
    }

    /**
     * What the editor offers to choose from.
     *
     * @return array{prop: list<array{id: int, name: string}>, music: list<array{id: int, name: string}>, set: list<array{id: int, name: string}>}
     */
    public function toArray(): array
    {
        return [
            'prop' => array_values($this->props->map(fn (Prop $prop) => ['id' => $prop->id, 'name' => $prop->name])->all()),
            'music' => array_values($this->music->map(fn (MusicItem $item) => ['id' => $item->id, 'name' => $item->title])->all()),
            'set' => array_values($this->elements->map(fn (SetElement $element) => ['id' => $element->id, 'name' => $element->name])->all()),
        ];
    }
}
