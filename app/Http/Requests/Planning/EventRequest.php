<?php

namespace App\Http\Requests\Planning;

use App\Actions\SyncSlots;
use App\Enums\Department;
use App\Enums\EventKind;
use App\Enums\SlotAssignment;
use App\Models\Event;
use App\Models\Production;
use App\Models\Scene;
use App\Support\BuildDayWork;
use App\Support\Group;
use App\Support\WorkLink;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EventRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|\Illuminate\Contracts\Validation\Rule|string>>
     */
    public function rules(): array
    {
        $kind = $this->kind();

        return [
            'kind' => ['required', Rule::enum(EventKind::class)],
            'title' => ['nullable', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'location' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'message' => ['nullable', 'string', 'max:5000'],
            'publish' => ['boolean'],

            'groups' => [$kind === EventKind::Rehearsal ? 'nullable' : 'required', 'array'],
            'groups.*.key' => ['required', 'string', 'distinct', Rule::in(array_column(Group::options($this->production()), 'key'))],
            'groups.*.call_time' => ['nullable', 'date_format:H:i', 'before:end_time'],
            'groups.*.note' => ['nullable', 'string', 'max:255'],

            'scenes' => ['array'],
            'scenes.*.scene_id' => ['required', 'integer', Rule::exists('scenes', 'id')->where('production_id', $this->production()->id)],
            'scenes.*.scene_part_id' => ['nullable', 'integer'],
            'scenes.*.generation_id' => ['nullable', 'integer'],
            'scenes.*.start_time' => ['required', 'date_format:H:i'],

            ...$this->signupRules($kind),

            'moments' => ['array'],
            'moments.*.time' => ['required', 'date_format:H:i'],
            'moments.*.title' => ['required', 'string', 'max:255'],
            'moments.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, array<int, ValidationRule|\Illuminate\Contracts\Validation\Rule|string>>
     */
    private function signupRules(?EventKind $kind): array
    {
        return [
            ...$kind?->isOpenToSignup() === true ? ['department' => ['required', Rule::enum(Department::class)]] : [],
            ...$kind === EventKind::BuildDay ? [
                'helpers_needed' => ['nullable', 'integer', 'min:1', 'max:500'],
                'signup_deadline' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:date'],
                'tasks' => ['array'],
                'tasks.*.title' => ['required', 'string', 'max:255'],
                'tasks.*.work' => ['nullable', 'string', Rule::in(array_column(BuildDayWork::options($this->production()), 'key'))],
            ] : [],
            ...$kind === EventKind::Fitting ? [
                'slot_minutes' => ['required', 'integer', 'min:5', 'max:240'],
                'slot_assignment' => ['required', Rule::enum(SlotAssignment::class)],
                'bring_along' => ['nullable', 'string', 'max:255'],
            ] : [],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $data = $validator->getData();

            if ($this->kind() === EventKind::Fitting && $validator->errors()->isEmpty()
                && SyncSlots::times($data['start_time'], $data['end_time'], (int) $data['slot_minutes']) === []) {
                $validator->errors()->add('slot_minutes', __('planning.slot_too_long'));
            }
        }, function (Validator $validator): void {
            if ($this->kind() !== EventKind::Rehearsal || $validator->errors()->isNotEmpty()) {
                return;
            }

            $data = $validator->getData();

            if (($data['scenes'] ?? []) === [] && ($data['groups'] ?? []) === []) {
                $validator->errors()->add('scenes', __('planning.needs_someone'));
            }

            $seen = [];

            foreach ($data['scenes'] ?? [] as $index => $row) {
                $scene = Scene::query()->with(['parts', 'generations'])->whereKey($row['scene_id'])->sole();
                $key = implode('.', [$row['scene_id'], $row['scene_part_id'] ?? 0, $row['generation_id'] ?? 0]);

                if (isset($seen[$key])
                    || (isset($row['scene_part_id']) && ! $scene->parts->contains('id', $row['scene_part_id']))
                    || (isset($row['generation_id']) && ! $scene->generations->contains('id', $row['generation_id']))) {
                    $validator->errors()->add("scenes.{$index}.scene_id", __('validation.in', ['attribute' => __('validation.attributes.scene')]));
                }

                if ($row['start_time'] < $data['start_time'] || $row['start_time'] >= $data['end_time']) {
                    $validator->errors()->add("scenes.{$index}.start_time", __('planning.scene_outside', ['start' => $data['start_time'], 'end' => $data['end_time']]));
                }

                $seen[$key] = true;
            }
        }];
    }

    /**
     * What an event of this kind does not have is left out.
     *
     * @return array{event: array<string, mixed>, groups: list<array{key: string, call_time?: string|null, note?: string|null}>, moments: list<array<string, mixed>>, scenes: list<array<string, mixed>>, tasks: list<array<string, mixed>>}
     */
    public function eventData(): array
    {
        $data = $this->validated();
        $isWholePlay = $this->kind()?->isWholePlay() === true;

        return [
            'event' => [
                ...$this->safe()->only(['kind', 'title', 'date', 'start_time', 'end_time', 'location', 'message']),
                ...$this->kind()?->isOpenToSignup() === false ? $this->safe()->only(['address', 'contact_name', 'contact_phone']) : [],
                ...$this->safe()->only(['department', 'helpers_needed', 'signup_deadline', 'slot_minutes', 'slot_assignment', 'bring_along']),
            ],
            'groups' => array_values($data['groups'] ?? []),
            'scenes' => $this->kind() === EventKind::Rehearsal ? $this->scenesInOrder($data['scenes'] ?? []) : [],
            'tasks' => array_map(
                fn (array $task, int $position) => ['title' => $task['title'], 'position' => $position, ...WorkLink::columns($task['work'] ?? null)],
                array_values($data['tasks'] ?? []),
                array_keys(array_values($data['tasks'] ?? [])),
            ),
            'moments' => $isWholePlay ? array_values($data['moments'] ?? []) : [],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $scenes
     * @return list<array<string, mixed>>
     */
    private function scenesInOrder(array $scenes): array
    {
        return array_values(collect($scenes)
            ->sortBy('start_time')
            ->values()
            ->map(fn (array $row, int $position) => [...$row, 'position' => $position])
            ->all());
    }

    /**
     * The kind is chosen once, when the event is made.
     */
    protected function prepareForValidation(): void
    {
        $event = $this->route('event');

        if ($event instanceof Event) {
            $this->merge(['kind' => $event->kind->value]);
        }
    }

    public function kind(): ?EventKind
    {
        $kind = $this->input('kind');

        return is_string($kind) ? EventKind::tryFrom($kind) : null;
    }

    protected function production(): Production
    {
        $production = $this->route('production');

        return $production instanceof Production ? $production : abort(404);
    }
}
