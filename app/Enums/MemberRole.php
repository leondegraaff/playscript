<?php

namespace App\Enums;

/**
 * The table 'Rollen en rechten' in docs/fase-1-specificatie.md.
 */
enum MemberRole: string
{
    case Admin = 'admin';
    case Director = 'director';
    case Writer = 'writer';
    case Department = 'department';
    case Actor = 'actor';
    /** Named by the production itself; see App\Models\CustomRole. */
    case Custom = 'custom';

    public function canEditScript(): bool
    {
        return in_array($this, [self::Admin, self::Director, self::Writer], true);
    }

    public function canAnnotate(AnnotationType $type, ?Department $department): bool
    {
        if ($this === self::Department) {
            return $department !== null && in_array($type, $department->annotationTypes(), true);
        }

        return $this->canEditScript();
    }

    /**
     * Props belong to the props department, scenery to set, cues to tech.
     * Writers keep those three too: they come from the script. Costumes do not.
     */
    public function canManage(Department $subject, ?Department $department): bool
    {
        return match ($this) {
            self::Admin, self::Director => true,
            self::Writer => $subject->annotationTypes() !== [],
            self::Department => $department === $subject,
            self::Actor, self::Custom => false,
        };
    }

    public function canCreateRevision(): bool
    {
        return in_array($this, [self::Admin, self::Director], true);
    }

    public function canManageMembers(): bool
    {
        return in_array($this, [self::Admin, self::Director], true);
    }

    public function canReviewRecordings(): bool
    {
        return in_array($this, [self::Admin, self::Director], true);
    }

    /**
     * Removing the ideas and replies of others. A writer can put them aside.
     */
    public function canModerateIdeas(): bool
    {
        return in_array($this, [self::Admin, self::Director], true);
    }

    public function canPlan(): bool
    {
        return in_array($this, [self::Admin, self::Director], true);
    }
}
