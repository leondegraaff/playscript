<?php

namespace App\Support;

use App\Enums\AnnotationType;
use App\Enums\BlockType;

/**
 * The script for one player: which lines are theirs, and which of those
 * changed. Without roles it is the script for everyone.
 *
 * @phpstan-import-type Role from Roles
 */
readonly class ActorScript
{
    /**
     * @param  list<Role>  $roles
     */
    public function __construct(private ScriptText $script, private array $roles) {}

    public function isOwn(ScriptScene $scene, ScriptLine $line): bool
    {
        return $line->type === BlockType::Dialogue && collect($this->rolesIn($scene))->contains(fn (array $role) => $role['character_id'] === $line->characterId
            && ($role['generation_id'] === null || $line->generationId === null || $role['generation_id'] === $line->generationId));
    }

    /**
     * The scenes where one of the roles speaks, comes on or goes off.
     *
     * @return list<ScriptScene>
     */
    public function scenes(): array
    {
        return array_values(array_filter($this->script->scenes, fn (ScriptScene $scene) => $this->plays($scene)));
    }

    /**
     * The own lines whose words changed in this revision.
     *
     * @return list<array{scene: ScriptScene, line: ScriptLine}>
     */
    public function changedIn(int $revision): array
    {
        $changed = [];

        foreach ($this->script->scenes as $scene) {
            foreach ($scene->lines as $line) {
                if ($line->changed === $revision && $this->isOwn($scene, $line)) {
                    $changed[] = ['scene' => $scene, 'line' => $line];
                }
            }
        }

        return $changed;
    }

    /**
     * The marks to show: for a role the same as in 'Bekijk als', see kindsIn() in resources/js/lib/views.ts.
     *
     * @return list<AnnotationType>
     */
    public function marks(): array
    {
        return $this->roles === [] ? AnnotationType::cases() : [AnnotationType::Entrance, AnnotationType::Prop];
    }

    /** 'Marilou A', or every role of a player with more than one. */
    public function title(): string
    {
        return implode(', ', array_column($this->roles, 'name'));
    }

    private function plays(ScriptScene $scene): bool
    {
        $ids = array_column($this->rolesIn($scene), 'character_id');

        foreach ($scene->lines as $line) {
            if ($this->isOwn($scene, $line)) {
                return true;
            }

            foreach (BlockContent::annotations($line->content) as $mark) {
                if ($mark['kind'] === AnnotationType::Entrance->value && array_intersect($mark['subjects'], $ids) !== []) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return list<Role>
     */
    private function rolesIn(ScriptScene $scene): array
    {
        return array_values(array_filter($this->roles, fn (array $role) => $scene->has($role['generation_id'])));
    }
}
