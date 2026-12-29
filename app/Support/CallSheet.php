<?php

namespace App\Support;

use App\Enums\Department;
use App\Enums\EventKind;
use App\Enums\EventStatus;
use App\Enums\GroupType;
use App\Enums\Language;
use App\Models\Casting;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\EventGroup;
use App\Models\EventMoment;
use App\Models\Generation;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Who is there and what happens when, on paper. Someone who cancelled is not
 * on it, and nothing says why.
 *
 * A group must not be split over two pages, and the first page says who is on
 * the next. So the pages are divided here, by the height of what is on them.
 *
 * @phpstan-type Section array{name: string, short: string, time: string, people: list<array{name: string, what: string, time: string|null}>}
 * @phpstan-type Expected array{name: string, what: string, time: string, is_later: bool, scenes: string}
 */
class CallSheet
{
    /** In pixels: A4 without its margins, less what is on every page. */
    private const PAGE = 1000;

    private const HEAD = 95;

    private const BOXES = 110;

    private const TITLE = 45;

    private const FOOT = 45;

    /** A longer list than this fits on no page and goes on in the next column. */
    private const COLUMN = 28;

    /** @var Collection<int, Generation> */
    private readonly Collection $generations;

    /** @var Collection<int, EventAttendee> */
    private readonly Collection $present;

    public function __construct(private readonly Production $production, private readonly Event $event)
    {
        $event->load(['groups', 'moments', 'scenes.scene', 'scenes.part', 'scenes.generation', 'attendees.member.castings.character']);
        $this->generations = $production->generations()->get()->toBase()->keyBy('id');
        $this->present = $event->attendees->toBase()->reject(fn (EventAttendee $row) => $row->hasCancelled())->values();
    }

    public static function exists(Event $event): bool
    {
        return ! $event->kind->isOpenToSignup();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->event->kind === EventKind::Rehearsal ? $this->rehearsal() : $this->performance();
    }

    /**
     * @return array{program: list<array{time: string, who: string, what: string}>, open: EventMoment|null, count: string|null, pages: list<array{columns: list<list<Section>>, next: string|null}>}
     */
    private function performance(): array
    {
        $program = $this->program();
        $used = self::HEAD + self::BOXES + self::TITLE * 2 + self::FOOT + 30
            + array_sum(array_map(fn (array $row) => 13 + 19 * max(self::lines($row['who'], 30), self::lines($row['what'], 48)), $program));
        $sections = $this->sections();
        $pages = $this->columns($sections, self::PAGE - $used);

        return [
            'program' => $program,
            'open' => $this->event->moments->first(fn (EventMoment $moment) => self::isSame($moment->title, 'print.call.open')),
            'count' => $this->count(),
            'pages' => array_map(fn (array $columns, int $index) => [
                'columns' => $columns,
                'next' => isset($pages[$index + 1])
                    ? $this->shorts(array_values(array_filter($sections, fn (array $section) => in_array($section, array_merge(...array_merge(...array_slice($pages, $index + 1))), true)))).': '.Language::inText(__('print.page')).' '.($index + 2)
                    : null,
            ], $pages, array_keys($pages)),
        ];
    }

    /**
     * Every group whole, in the shortest column of the first page with room
     * for it.
     *
     * @param  list<Section>  $sections
     * @param  int  $room  What is left on the first page.
     * @return list<list<list<Section>>>
     */
    private function columns(array $sections, int $room): array
    {
        $empty = array_fill(0, 3, []);
        $pages = [$empty];
        $left = [array_fill(0, 3, $room)];

        foreach ($sections as $section) {
            $height = 24 + 18 * self::lines("{$section['name']} · {$section['time']}", 27) + array_sum(array_map(
                fn (array $person) => 8 + 18 * self::lines("{$person['name']} · {$person['what']} {$person['time']}", 27),
                $section['people'],
            ));
            $page = 0;

            while (isset($pages[$page]) && max($left[$page]) < $height) {
                $page++;
            }

            if (! isset($pages[$page])) {
                $pages[] = $empty;
                $left[] = array_fill(0, 3, self::PAGE - self::HEAD - self::TITLE - self::FOOT);
            }

            $column = (int) array_search(max($left[$page]), $left[$page], true);
            $pages[$page][$column][] = $section;
            $left[$page][$column] = max($left[$page]) - $height;
        }

        return array_map(fn (array $columns) => array_values($columns), $pages);
    }

    /**
     * 'Generatie B, C, D en band'
     *
     * @param  list<Section>  $sections
     */
    private function shorts(array $sections): string
    {
        $prefix = trim((string) __('planning.group.generation', ['letter' => '']));
        $names = array_values(array_unique(array_column($sections, 'short')));

        return self::join(array_map(fn (string $name, int $index) => $index === 0 ? $name
            : (str_starts_with($name, $prefix) && str_starts_with($names[$index - 1], $prefix) ? trim(Str::after($name, $prefix)) : Language::inText($name)), $names, array_keys($names)));
    }

    /** 'Voorstelling 1 van 2' */
    private function count(): ?string
    {
        if ($this->event->kind !== EventKind::Performance) {
            return null;
        }

        $ids = $this->production->events()
            ->where('kind', EventKind::Performance)
            ->where(fn ($query) => $query->where('status', EventStatus::Published)->orWhere('id', $this->event->id))
            ->orderBy('date')->orderBy('start_time')->orderBy('id')
            ->pluck('id');

        return __('planning.kind.performance').' '.__('print.of', ['index' => (int) $ids->search($this->event->id) + 1, 'total' => $ids->count()]);
    }

    /**
     * The evening by time: groups with the same time and note together, the
     * moments, and the start and end if nobody wrote those down.
     *
     * @return list<array{time: string, who: string, what: string}>
     */
    private function program(): array
    {
        $rows = $this->event->groups->toBase()
            ->groupBy(fn (EventGroup $group) => ($group->call_time ?? $this->event->start_time)."\n{$group->note}")
            ->map(fn (Collection $groups) => [
                'time' => $groups->first()->call_time ?? $this->event->start_time,
                'who' => $this->names(array_values($groups->map(fn (EventGroup $group) => $group->group())->all())),
                'what' => (string) $groups->first()->note,
            ])
            ->filter(fn (array $row) => $row['who'] !== '')
            ->values()
            ->concat($this->event->moments->map(fn (EventMoment $moment) => ['time' => $moment->time, 'who' => $moment->title, 'what' => (string) $moment->note]));

        foreach (['print.call.start' => $this->event->start_time, 'print.call.end' => $this->event->end_time] as $key => $time) {
            if (! $this->event->moments->contains(fn (EventMoment $moment) => self::isSame($moment->title, $key))) {
                $rows->push(['time' => $time, 'who' => (string) __($key), 'what' => '']);
            }
        }

        return array_values($rows->sortBy('time')->all());
    }

    /**
     * Everyone once: a player by generation, else among the supporting cast,
     * else by department.
     *
     * @return list<Section>
     */
    private function sections(): array
    {
        $groups = $this->present
            ->sortBy(fn (EventAttendee $row) => $row->member->display_name)
            ->groupBy(fn (EventAttendee $row) => $this->sectionOf($row->member)?->key() ?? '')
            ->map(fn (Collection $rows) => ['rows' => $rows, 'time' => $this->usualTime($rows)]);

        // Technicians and builders with the same time are one list; the band is its own.
        $crew = $groups->filter(fn (array $group, string $key) => str_starts_with($key, 'department:') && $key !== 'department:'.Department::Band->value);
        $sections = [];

        foreach ($groups->diffKeys($crew) as $key => ['rows' => $rows, 'time' => $time]) {
            $sections[] = $this->section($key === '' ? [] : [Group::fromKey($key)], $rows, $time);
        }

        foreach ($crew->groupBy('time', preserveKeys: true) as $time => $same) {
            $sections[] = $this->section(
                array_values($same->keys()->map(fn (string $key) => Group::fromKey($key))->all()),
                $same->flatMap(fn (array $group) => $group['rows']),
                (string) $time,
            );
        }

        $order = array_column(Group::options($this->production), 'label');
        $place = fn (array $section) => array_search($section['short'], $order, true) === false ? 99 : array_search($section['short'], $order, true);
        usort($sections, fn (array $a, array $b) => [$a['time'], $place($a)] <=> [$b['time'], $place($b)]);

        return array_merge(...array_map(fn (array $section) => array_map(
            fn (array $people) => [...$section, 'people' => $people],
            array_chunk($section['people'], self::COLUMN),
        ), $sections));
    }

    /**
     * @param  list<Group>  $groups
     * @param  Collection<int, EventAttendee>  $rows
     * @return Section
     */
    private function section(array $groups, Collection $rows, string $time): array
    {
        $isGeneration = ($groups[0] ?? null)?->type === GroupType::Generation;

        return [
            'name' => $groups === [] ? (string) __('print.call.others') : $this->names($groups, isLong: $isGeneration),
            'short' => $groups === [] ? (string) __('print.call.others') : $this->names($groups),
            'time' => $time,
            'people' => array_values($rows->map(fn (EventAttendee $row) => [
                'name' => $row->member->display_name,
                // A list of one department says it already.
                'what' => $row->member->castings->isEmpty() && count($groups) === 1 ? '' : $this->whatIs($row->member, $isGeneration ? (int) $groups[0]->id : null),
                'time' => $row->call_time === $time ? null : $row->call_time,
            ])->all()),
        ];
    }

    private function sectionOf(ProductionMember $member): ?Group
    {
        $letters = $member->castings->map(fn (Casting $casting) => $this->generations->get($casting->generation_id))->filter();

        return match (true) {
            $letters->isNotEmpty() => new Group(GroupType::Generation, (string) $letters->sortBy('letter')->first()->id),
            $member->castings->isNotEmpty() => new Group(GroupType::SupportingCast),
            $member->departments() !== [] => $this->departmentOf($member),
            default => null,
        };
    }

    /** Of someone in several, the one that is called. */
    private function departmentOf(ProductionMember $member): Group
    {
        $groups = array_map(fn (Department $department) => new Group(GroupType::Department, $department->value), $member->departments());
        $called = $this->event->groups->map(fn (EventGroup $row) => $row->group()->key());

        return collect($groups)->first(fn (Group $group) => $called->contains($group->key())) ?? $groups[0];
    }

    /**
     * The roles, without the letter of the list someone is on.
     */
    private function whatIs(ProductionMember $member, ?int $generationId = null): string
    {
        if ($member->castings->isEmpty()) {
            return implode(', ', array_map(fn (Department $department) => Language::inText(__("print.department.{$department->value}")), $member->departments()));
        }

        return $member->castings
            ->map(fn (Casting $casting) => trim("{$casting->character->name} ".($casting->generation_id === $generationId ? '' : $this->generations->get($casting->generation_id)?->letter)))
            ->unique()
            ->join(', ');
    }

    /**
     * @param  Collection<int, EventAttendee>  $rows
     */
    private function usualTime(Collection $rows): string
    {
        return (string) $rows->countBy('call_time')->sortKeys()->sortDesc()->keys()->first();
    }

    /**
     * 'Generatie B, C en D', 'Techniek en decor'.
     *
     * @param  list<Group>  $groups
     */
    private function names(array $groups, bool $isLong = false): string
    {
        $labels = array_column(Group::options($this->production), 'label', 'key');
        [$generations, $others] = collect($groups)
            ->filter(fn (Group $group) => isset($labels[$group->key()]))
            ->partition(fn (Group $group) => $group->type === GroupType::Generation);
        $order = array_flip(array_keys($labels));
        $names = array_values($others->sortBy(fn (Group $group) => $order[$group->key()])->map(fn (Group $group) => $labels[$group->key()])->all());

        if ($generations->isNotEmpty()) {
            $letters = self::join(array_values($generations->map(fn (Group $group) => (string) $this->generations->get((int) $group->id)?->letter)->sort()->all()));
            $name = (string) __('planning.group.generation', ['letter' => $letters]);
            array_unshift($names, $isLong ? __('planning.group.cast').' '.Language::inText($name) : $name);
        }

        return self::join(array_map(fn (string $name, int $index) => $index === 0 ? $name : Language::inText($name), $names, array_keys($names)));
    }

    /**
     * @return array{program: list<array{time: string, title: string, subtitle: string, who: string, what: string}>, pages: list<list<Expected>>, only: string|null, free: string|null}
     */
    private function rehearsal(): array
    {
        $cast = new SceneCast($this->production);
        $present = $this->present->keyBy('production_member_id');
        $used = [];
        $program = [];
        $roles = [];
        $scenes = [];
        $previous = null;

        foreach ($this->event->scenes as $row) {
            $pick = $row->pick();
            $letters = $row->generation === null ? $cast->scenes->get($row->scene_id)->generations ?? collect() : collect([$row->generation]);
            $used = [...$used, ...($letters->isEmpty() ? $this->generations : $letters)->pluck('id')->all()];
            $names = [];

            foreach ($cast->needs($pick) as ['member_id' => $id, 'name' => $name, 'roles' => $played]) {
                if ($id === null) {
                    $names[] = self::join($played).': '.Language::inText(__('print.nobody'));
                } elseif ($present->has($id)) {
                    $names[] = $name;
                    $roles[$id] = array_values(array_unique([...$roles[$id] ?? [], ...$played]));
                    $scenes[$id][] = $row->label();
                }
            }

            $props = $cast->props($pick);
            $program[] = [
                'time' => $row->start_time,
                'title' => (string) __('print.scene', ['number' => $row->label()]),
                'subtitle' => (string) $row->scene->title,
                'who' => implode(', ', $names),
                'what' => implode('. ', array_filter([
                    $previous !== null && $cast->shareSet($previous, $row->scene_id) ? (string) __('print.call.same_set') : null,
                    $props === [] ? null : (string) __('print.call.props', ['props' => self::join(array_map(fn (string $prop) => Language::inText($prop), $props))]),
                ])),
            ];
            $previous = $row->scene_id;
        }

        foreach ($this->event->groups as $row) {
            $group = $row->group();
            $name = $this->names([$group]);
            $used = [...$used, ...match ($group->type) {
                GroupType::Everyone, GroupType::Cast => $this->generations->keys()->all(),
                GroupType::Generation => [(int) $group->id],
                default => [],
            }];

            if ($name !== '') {
                $program[] = ['time' => $row->call_time ?? $this->event->start_time, 'title' => $name, 'subtitle' => '', 'who' => '', 'what' => (string) $row->note];
            }
        }

        usort($program, fn (array $a, array $b) => $a['time'] <=> $b['time']);
        $group = fn (Generation $generation) => new Group(GroupType::Generation, (string) $generation->id);
        [$busy, $free] = $this->generations->partition(fn (Generation $generation) => in_array($generation->id, $used, true));

        return [
            'program' => $program,
            'pages' => $this->divide($program, array_values($this->present->map(fn (EventAttendee $row) => [
                'name' => $row->member->display_name,
                'what' => isset($roles[$row->production_member_id]) ? implode(', ', $roles[$row->production_member_id]) : Str::ucfirst($this->whatIs($row->member)),
                'time' => $row->call_time,
                'is_later' => $row->call_time !== $this->event->start_time,
                'scenes' => self::join($scenes[$row->production_member_id] ?? []),
            ])->all())),
            'only' => $free->isEmpty() || $busy->isEmpty() ? null : $this->names(array_values($busy->map($group)->all())),
            'free' => $free->isEmpty() || $busy->isEmpty() ? null : trans_choice('print.call.free', $free->count(), ['names' => $this->names(array_values($free->map($group)->all()))]),
        ];
    }

    /**
     * @param  list<array{time: string, title: string, subtitle: string, who: string, what: string}>  $program
     * @param  list<Expected>  $people
     * @return list<list<Expected>>
     */
    private function divide(array $program, array $people): array
    {
        $used = self::HEAD + self::BOXES + self::TITLE * 2 + self::FOOT + 65 + ($program === [] ? 0 : 40)
            + array_sum(array_map(fn (array $row) => 17 + 20 * max(
                self::lines($row['title'], 24) + ($row['subtitle'] === '' ? 0 : self::lines($row['subtitle'], 24)),
                self::lines($row['who'], 26),
                self::lines($row['what'], 24),
            ), $program))
            + ($this->event->message === null ? 0 : 50 + 21 * array_sum(array_map(fn (string $line) => self::lines($line, 90), explode("\n", $this->event->message))));
        $pages = [[]];

        foreach ($people as $person) {
            $height = 17 + 20 * max(self::lines($person['name'], 20), self::lines($person['what'], 26), self::lines($person['scenes'], 12));

            if ($used + $height > self::PAGE) {
                $pages[] = [];
                $used = self::HEAD + self::TITLE + self::FOOT + 65;
            }

            $pages[array_key_last($pages)][] = $person;
            $used += $height;
        }

        return $pages;
    }

    private static function lines(string $text, int $length): int
    {
        return max(1, (int) ceil(mb_strlen(trim($text, ' ·')) / $length));
    }

    private static function isSame(string $title, string $key): bool
    {
        return Language::isText($title, $key);
    }

    /**
     * @param  list<string>  $names
     */
    private static function join(array $names): string
    {
        return collect($names)->join(', ', ' '.__('messages.and').' ');
    }
}
