<?php

namespace App\Actions;

use App\Enums\DossierPart;
use App\Models\Character;
use App\Models\CharacterPart;
use App\Models\ProductionMember;
use App\Support\PartContent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Keeps a part of a dossier, unless someone else was there first.
 */
class SaveCharacterPart
{
    /**
     * @param  int|null  $id  of the part that was open; null when it is new
     * @param  int|null  $version  of what the writer saw; null when there was nothing
     * @param  array<string, mixed>  $content
     */
    public function handle(Character $character, ProductionMember $member, DossierPart $kind, ?int $id, ?int $version, ?string $title, array $content, bool $isShared): void
    {
        $content = PartContent::clean($kind, $content);

        DB::transaction(function () use ($character, $member, $kind, $id, $version, $title, $content, $isShared): void {
            $character->production->lock();
            $part = $this->find($character, $kind, $id);
            self::refuseOther($part, $version);

            if (PartContent::isEmpty($content)) {
                $part?->delete();

                return;
            }

            ($part ?? $character->parts()->make())->fill([
                'production_id' => $character->production_id,
                'kind' => $kind,
                'title' => $kind === DossierPart::Custom ? $title : null,
                'content' => $content,
                'is_shared' => $isShared && $kind->canBeShared(),
                'position' => $part->position ?? (int) $character->parts()->max('position') + 1,
                'version' => ($version ?? 0) + 1,
                'updated_by' => $member->id,
            ])->save();
        });
    }

    /**
     * Nobody overwrites what they did not see.
     */
    public static function refuseOther(?CharacterPart $part, ?int $version): void
    {
        if ($part?->version !== $version) {
            throw ValidationException::withMessages([
                'version' => __($part === null ? 'messages.part_gone' : 'messages.part_changed'),
            ]);
        }
    }

    private function find(Character $character, DossierPart $kind, ?int $id): ?CharacterPart
    {
        $parts = $character->parts()->where('kind', $kind);

        // Someone else may have added the same part in the meantime.
        return $kind->isRepeatable() ? ($id === null ? null : $parts->find($id)) : $parts->first();
    }
}
