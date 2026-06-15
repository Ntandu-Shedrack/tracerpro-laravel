<?php

namespace App\Enums;

enum MemberRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Member = 'member';

    /**
     * Determine if this role can manage organization settings and members.
     */
    public function canManageOrganization(): bool
    {
        return in_array($this, [self::Owner, self::Admin]);
    }

    /**
     * Determine if this role can manage projects within an organization.
     */
    public function canManageProjects(): bool
    {
        return in_array($this, [self::Owner, self::Admin]);
    }
}
