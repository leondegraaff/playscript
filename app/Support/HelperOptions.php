<?php

namespace App\Support;

use App\Models\Application;
use App\Models\ApplicationChoice;
use App\Models\CustomRole;
use App\Models\Production;
use App\Models\ProductionMember;

/**
 * Who can help with a task, with what is needed to put the likely ones first.
 */
class HelperOptions
{
    /**
     * What someone once asked for is only for whoever decided about it.
     *
     * @return list<array{id: int, display_name: string, departments: list<string>, wanted: list<string>, custom: list<int>}>
     */
    public static function for(Production $production, ProductionMember $viewer): array
    {
        $wanted = $viewer->canManageMembers()
            ? $production->applications()->whereNotNull('production_member_id')->with('choices')->get()
                ->mapWithKeys(fn (Application $application) => [
                    (int) $application->production_member_id => array_values($application->choices->map(fn (ApplicationChoice $choice) => $choice->department?->value)->filter()->all()),
                ])->all()
            : [];

        return array_values($production->members()->orderBy('display_name')->get()->map(fn (ProductionMember $member) => [
            'id' => $member->id,
            'display_name' => $member->display_name,
            'departments' => array_column($member->departments(), 'value'),
            'wanted' => $wanted[$member->id] ?? [],
            'custom' => array_map(fn (CustomRole $custom) => $custom->id, $member->customRoles()),
        ])->all());
    }
}
