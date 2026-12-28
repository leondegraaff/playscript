<?php

namespace App\Support;

use App\Enums\Acquire;
use App\Enums\Department;
use App\Models\ProductionMember;
use BackedEnum;
use Illuminate\Validation\Rule;

/**
 * The rules for the fields that all work shares. Only what is sent changes.
 */
class WorkFields
{
    /** More than that is a typing error. */
    private const MAX_CENTS = 10_000_000;

    /**
     * Whoever may not see the costs of a department cannot set them either,
     * unless it is their own work.
     *
     * @param  class-string<BackedEnum>  $status
     * @return array<string, list<mixed>>
     */
    public static function rules(ProductionMember $member, ?Department $department, string $status, bool $isOwn = false): array
    {
        return [
            'owner_member_id' => ['nullable', 'integer', Rule::exists('production_members', 'id')->where('production_id', $member->production_id)],
            'status' => [Rule::enum($status)],
            'acquire' => ['nullable', Rule::enum(Acquire::class)],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'cost_cents' => $isOwn || $member->canSeeCosts($department) ? ['nullable', 'integer', 'min:0', 'max:'.self::MAX_CENTS] : ['prohibited'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
