<?php

namespace App\Http\Controllers;

use App\Enums\Department;
use App\Enums\LookItemStatus;
use App\Models\Look;
use App\Models\LookItem;
use App\Models\LookPhoto;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\CostumeChangeCalculator;
use App\Support\LookBook;
use App\Support\Photos;
use App\Support\WorkFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What everyone wears, and what a player sees of that.
 */
class LookController extends Controller
{
    /** More is a mistake, and a page with all of them would never load. */
    private const MAX_PHOTOS = 12;

    public function index(Request $request, Production $production): Response|RedirectResponse
    {
        $member = $this->member($request, $production);

        if (! $member->canSeeLooks()) {
            return $request->integer('open') > 0
                ? to_route('productions.looks.show', [$production, $request->integer('open')])
                : to_route('productions.looks.mine', $production);
        }

        $book = new LookBook($production, $member);

        return Inertia::render('productions/departments/looks', [
            'looks' => $book->looks()->map($book->toArray(...)),
            'generations' => $production->generations()->get(['id', 'letter'])->map->only('id', 'letter'),
            'members' => $production->memberOptions(),
        ]);
    }

    public function mine(Request $request, Production $production): Response
    {
        $member = $this->member($request, $production);
        $book = new LookBook($production, $member);

        return Inertia::render('productions/looks/index', [
            'looks' => $book->own()->map($book->toArray(...)),
            'changes' => $this->tight($production, $book, $member),
        ]);
    }

    public function show(Request $request, Production $production, Look $look): Response
    {
        $member = $this->member($request, $production);
        abort_unless($member->canSeeLook($look), 403);
        $book = new LookBook($production, $member);
        $looks = $book->own();

        return Inertia::render('productions/looks/show', [
            'look' => $book->toArray($look),
            'changes' => $this->tight($production, $book, $look->player())->where('to.id', $look->id)->values(),
            // Which of the own ones; nothing when it is of someone else.
            'index' => $looks->pluck('id')->search($look->id),
            'total' => $looks->count(),
        ]);
    }

    public function update(Request $request, Production $production, Look $look): RedirectResponse
    {
        $look->update($request->validate([
            'description' => ['nullable', 'string', 'max:2000'],
            'makeup_note' => ['nullable', 'string', 'max:2000'],
            'makeup_minutes' => ['nullable', 'integer', 'min:1', 'max:240'],
        ]));

        return back();
    }

    public function storeItem(Request $request, Production $production, Look $look): RedirectResponse
    {
        $look->items()->create($this->validatedItem($request, $production));

        return back();
    }

    public function updateItem(Request $request, Production $production, LookItem $lookItem): RedirectResponse
    {
        $lookItem->update($this->validatedItem($request, $production));

        return back();
    }

    public function destroyItem(Production $production, LookItem $lookItem): RedirectResponse
    {
        $lookItem->delete();

        return back();
    }

    public function photo(Request $request, Production $production, Look $look, LookPhoto $photo): StreamedResponse
    {
        abort_unless($this->member($request, $production)->canSeeLook($look), 403);

        return Photos::response($photo->path);
    }

    public function storePhoto(Request $request, Production $production, Look $look): RedirectResponse
    {
        $member = $this->member($request, $production);
        abort_unless($member->canAddPhotoTo($look), 403);
        $request->validate(['photo' => Photos::RULES]);
        abort_if($look->photos()->count() >= self::MAX_PHOTOS, 422);

        /** @var UploadedFile $file */
        $file = $request->file('photo');
        $look->photos()->create([
            'path' => $file->store("productions/{$production->id}/looks"),
            'uploaded_by' => $member->id,
        ]);

        return back();
    }

    public function destroyPhoto(Request $request, Production $production, Look $look, LookPhoto $photo): RedirectResponse
    {
        abort_unless($this->member($request, $production)->canRemove($photo), 403);
        $photo->delete();
        Photos::delete($photo->path);

        return back();
    }

    /**
     * The changes of a player that have to be quick.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function tight(Production $production, LookBook $book, ProductionMember $player): Collection
    {
        $calculator = new CostumeChangeCalculator($production, $book->appearances);

        return collect($calculator->tight($player->id))->map(CostumeChangeCalculator::toArray(...));
    }

    private function member(Request $request, Production $production): ProductionMember
    {
        return $production->memberFor($request->user()) ?? abort(404);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedItem(Request $request, Production $production): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            ...WorkFields::rules($this->member($request, $production), Department::Wardrobe, LookItemStatus::class),
        ]);
    }
}
