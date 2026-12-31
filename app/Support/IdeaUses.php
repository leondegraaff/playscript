<?php

namespace App\Support;

use App\Enums\SceneStatus;
use App\Models\Annotation;
use App\Models\Block;
use App\Models\Casting;
use App\Models\Character;
use App\Models\CharacterRelation;
use App\Models\Idea;
use App\Models\IdeaUse;
use App\Models\Production;
use App\Models\Prop;
use App\Models\PropCheck;
use App\Models\Scene;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use InvalidArgumentException;

/**
 * What became of the ideas: scenes in the plan, characters and props.
 */
class IdeaUses
{
    /** These say nothing about whether someone changed it. */
    private const IGNORED = ['id', 'production_id', 'position', 'tts_voice', 'text_version', 'created_at', 'updated_at'];

    public static function typeOf(Model $thing): string
    {
        return match (true) {
            $thing instanceof Scene => 'scene',
            $thing instanceof Character => 'character',
            $thing instanceof Prop => 'prop',
            default => throw new InvalidArgumentException($thing::class),
        };
    }

    /**
     * The idea that something is made from, if there is one.
     */
    public static function asked(Request $request, Production $production): ?Idea
    {
        if (! $request->filled('idea')) {
            return null;
        }

        abort_unless($request->user()->can('changePlan', $production), 404);

        return $production->ideas()->findOrFail($request->integer('idea'));
    }

    /**
     * Remembers what was made, and offers to undo it.
     */
    public static function made(Production $production, Idea $idea, Scene|Character|Prop $thing): void
    {
        $type = self::typeOf($thing);
        $use = $idea->uses()->create(['usable_type' => $type, 'usable_id' => $thing->id, 'made_as' => self::print($thing)]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __("messages.idea_became_{$type}", ['name' => self::name($thing)]),
            'undo' => route('productions.idea-uses.undo', [$production, $idea, $use], absolute: false),
        ]);
    }

    /**
     * A copy, so that the card keeps its own.
     */
    public static function copyPhoto(Production $production, Idea $idea): ?string
    {
        if ($idea->photo_path === null || ! Storage::exists($idea->photo_path)) {
            return null;
        }

        $path = "productions/{$production->id}/".str()->random(40).'.'.pathinfo($idea->photo_path, PATHINFO_EXTENSION);
        Storage::copy($idea->photo_path, $path);

        return $path;
    }

    /**
     * Everything that the ideas of a production are used for, by idea.
     *
     * @return array<int, list<array{id: int, type: string, thing_id: int, name: string, is_planned: bool, can_undo: bool}>>
     */
    public static function byIdea(Production $production): array
    {
        $uses = IdeaUse::query()->whereRelation('idea', 'production_id', $production->id)->orderBy('id')->get();
        $things = self::things($production, $uses);
        $found = [];

        foreach ($uses as $use) {
            $thing = $things["{$use->usable_type}-{$use->usable_id}"] ?? null;

            if ($thing !== null) {
                $found[$use->idea_id][] = [
                    'id' => $use->id,
                    'type' => $use->usable_type,
                    'thing_id' => $thing->id,
                    'name' => self::name($thing),
                    'is_planned' => $thing instanceof Scene && $thing->status === SceneStatus::Planned,
                    'can_undo' => self::isUntouched($use, $thing),
                ];
            }
        }

        return $found;
    }

    /**
     * The ideas that hang on the scenes, or on the characters, of a production.
     *
     * @return array<int, list<array{id: int, text: string|null, url: string|null}>>
     */
    public static function byThing(Production $production, string $type): array
    {
        $found = [];

        foreach (IdeaUse::query()->with('idea')->where('usable_type', $type)->whereRelation('idea', 'production_id', $production->id)->orderBy('id')->get() as $use) {
            $found[$use->usable_id][] = $use->idea->only('id', 'text', 'url');
        }

        return $found;
    }

    /**
     * Takes away what was made, as long as nobody did anything with it.
     */
    public static function undo(Production $production, IdeaUse $use): void
    {
        $path = DB::transaction(function () use ($production, $use): ?string {
            $production->lock();
            $thing = self::things($production, collect([$use]))->first();

            if ($thing === null || ! self::isUntouched($use, $thing)) {
                throw ValidationException::withMessages(['idea' => __('messages.idea_use_changed', ['name' => $thing === null ? '' : self::name($thing)])]);
            }

            if ($thing instanceof Scene) {
                RunningOrder::remove($production, $thing);
            }

            $thing->delete();

            return $thing instanceof Prop ? $thing->photo_path : null;
        });

        Photos::delete($path);
    }

    /**
     * @param  Collection<int, IdeaUse>  $uses
     * @return Collection<string, Scene|Character|Prop> by type and id
     */
    private static function things(Production $production, Collection $uses): Collection
    {
        $ids = fn (string $type) => $uses->where('usable_type', $type)->pluck('usable_id')->unique()->all();

        /** @var Collection<string, Scene|Character|Prop> $things */
        $things = collect([
            ...$production->planScenes()->with('plannedCharacters')->whereKey($ids('scene'))->get(),
            ...$production->characters()->with('aliases')->whereKey($ids('character'))->get(),
            ...$production->props()->whereKey($ids('prop'))->get(),
        ])->keyBy(fn (Scene|Character|Prop $thing) => self::typeOf($thing).'-'.$thing->id);

        return $things;
    }

    private static function name(Scene|Character|Prop $thing): string
    {
        return $thing instanceof Scene ? $thing->title : $thing->name;
    }

    private static function isUntouched(IdeaUse $use, Scene|Character|Prop $thing): bool
    {
        return $use->made_as !== null
            && $use->made_as === self::print($thing)
            && ! self::isUsed($use, $thing);
    }

    /**
     * By the script, by someone who plays it, or by another idea.
     */
    private static function isUsed(IdeaUse $use, Scene|Character|Prop $thing): bool
    {
        $type = self::typeOf($thing);
        $marks = Annotation::query()->where('subject_type', $type)->where('subject_id', $thing->id);

        return IdeaUse::query()->whereKeyNot($use->id)->where('usable_type', $type)->where('usable_id', $thing->id)->exists()
            || match (true) {
                $thing instanceof Scene => $thing->status !== SceneStatus::Planned,
                $thing instanceof Character => $marks->exists()
                    || Block::query()->where('character_id', $thing->id)->exists()
                    || Casting::query()->where('character_id', $thing->id)->exists()
                    || $thing->plannedScenes()->exists()
                    || $thing->parts()->exists()
                    || $thing->images()->exists()
                    || $thing->notes()->exists()
                    || CharacterRelation::query()->where('character_id', $thing->id)->orWhere('other_character_id', $thing->id)->exists(),
                default => $marks->exists() || PropCheck::query()->where('prop_id', $thing->id)->exists(),
            };
    }

    /**
     * The same as long as nobody changes it.
     */
    private static function print(Scene|Character|Prop $thing): string
    {
        // From the database, because that is what it is compared with later.
        $fields = Arr::except((array) DB::table($thing->getTable())->where('id', $thing->id)->first(), self::IGNORED);
        ksort($fields);

        $more = match (true) {
            $thing instanceof Scene => $thing->plannedCharacters()->orderBy('characters.id')->pluck('characters.id')->all(),
            $thing instanceof Character => $thing->aliases()->pluck('alias')->all(),
            default => [],
        };

        return md5((string) json_encode([array_map(strval(...), array_filter($fields, fn (mixed $value) => $value !== null)), $more]));
    }
}
