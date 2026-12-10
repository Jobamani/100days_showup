<?php

namespace App\Enums;

enum AuditAction: string
{
    case ReportDismissed = 'report_dismissed';
    case ContentRemoved = 'content_removed';
    case UserBanned = 'user_banned';
    case UserUnbanned = 'user_unbanned';

    public function label(): string
    {
        return match ($this) {
            self::ReportDismissed => 'Dismissed report',
            self::ContentRemoved => 'Removed content',
            self::UserBanned => 'Banned user',
            self::UserUnbanned => 'Unbanned user',
        };
    }
}