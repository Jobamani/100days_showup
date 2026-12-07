<?php

namespace App\Enums;

enum ReportReason: string
{
    case Spam = 'spam';
    case Abuse = 'abuse';
    case OffTopic = 'off_topic';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Spam => 'Spam',
            self::Abuse => 'Abusive or hateful',
            self::OffTopic => 'Off topic',
            self::Other => 'Something else',
        };
    }
}