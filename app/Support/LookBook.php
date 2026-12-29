<?php

namespace App\Support;

use App\Models\Look;
use App\Models\LookItem;
use App\Models\LookPhoto;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Support\Collection;

/**
 * The looks as a member may see them, in the order of the characters.
 */
class LookBook
{
    public readonly Appearances $appearances;

    public function __construct(private readonly Production $production, private readonly ProductionMember $viewer)
    {
        $this->appearances = new Appearances($production);
    }

    /**
     * @return Collection<int, Look>
     */
    public function looks(?int $memberId = null): Collection
    {
        $order = $this->production->characters()->pluck('id')->flip();
        $memberId = $this->viewer->canSeeLooks() ? $memberId : $this->viewer->id;

        return $this->production->looks()
            ->with(['casting.character', 'casting.generation', 'casting.productionMember', 'items.owner', 'photos'])
            ->when($memberId !== null, fn ($looks) => $looks->whereRelation('casting', 'production_member_id', $memberId))
            ->get()
            ->toBase()
            ->sortBy(fn (Look $look) => [$order[$look->casting->character_id], $look->casting->generation->position ?? 0, $look->id])
            ->values();
    }

    /**
     * Those of each player in the order of the evening, the players by name.
     *
     * @return Collection<int, Collection<int, Look>> by member
     */
    public function byPlayer(?int $memberId = null): Collection
    {
        return $this->looks($memberId)
            ->sortBy(fn (Look $look) => $this->appearances->start($look->casting))
            ->groupBy(fn (Look $look) => $look->casting->production_member_id)
            ->sortBy(fn (Collection $looks) => mb_strtolower($looks[0]->player()->display_name));
    }

    /**
     * What the viewer wears, in the order of the evening.
     *
     * @return Collection<int, Look>
     */
    public function own(): Collection
    {
        return $this->byPlayer($this->viewer->id)->flatten(1)->values();
    }

    public function scenes(Look $look): string
    {
        return $this->appearances->label($look->casting);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Look $look): array
    {
        $inventory = InventoryView::forWork($this->production, $this->viewer, $look->items);

        return [
            ...$look->only('id', 'description', 'makeup_note', 'makeup_minutes'),
            'name' => $look->name(),
            'player' => $look->player()->display_name,
            'generation_id' => $look->casting->generation_id,
            'scenes' => $this->scenes($look),
            'can_add_photo' => $this->viewer->canAddPhotoTo($look),
            'photos' => $look->photos->map(fn (LookPhoto $photo) => [
                'id' => $photo->id,
                'can_remove' => $this->viewer->canRemove($photo),
                'url' => route('productions.looks.photos.show', [$this->production, $look, $photo], false),
            ]),
            'items' => $look->items->map(fn (LookItem $item) => [
                ...$item->toWork($this->viewer),
                'name' => $item->name,
                'acquire' => $item->acquire?->value,
                'inventory' => $inventory[$item->id] ?? [],
            ]),
        ];
    }
}
