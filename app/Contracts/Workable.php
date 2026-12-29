<?php

namespace App\Contracts;

use App\Enums\Department;
use App\Enums\StatusGroup;
use App\Models\ProductionMember;
use App\Models\User;

/**
 * Something that has to be done. The owner, the status, the deadline and the
 * costs are on the thing itself; every list of work reads them there.
 */
interface Workable
{
    /** What a list of all kinds of work calls it. */
    public function title(): string;

    /** Null is general, for the whole production. */
    public function department(): ?Department;

    public function statusGroup(): StatusGroup;

    /** The day it has to be done, from wherever that comes. */
    public function deadline(): ?string;

    /** Past its deadline and not done. Calculated, never a status. */
    public function isLate(): bool;

    /** No longer in the script. Counts for the costs, not for the progress. */
    public function isOrphaned(): bool;

    /** Where it is in the script, if it comes from there. */
    public function sceneLabel(): ?string;

    public function isOwnedBy(ProductionMember $member): bool;

    /** On someone's own list: the owner, and whoever helps. */
    public function isFor(ProductionMember $member): bool;

    /**
     * @return list<int> the ids of the members
     */
    public function helperIds(): array;

    public function costCents(): int;

    /**
     * What every list shows of it, as far as this member may know.
     *
     * @return array<string, mixed>
     */
    public function toWork(ProductionMember $member): array;

    /** Who this user is in the production that the work belongs to. */
    public function memberFor(User $user): ?ProductionMember;
}
