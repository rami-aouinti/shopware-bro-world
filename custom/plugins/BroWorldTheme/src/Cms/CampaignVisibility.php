<?php
declare(strict_types=1);

namespace BroWorldTheme\Cms;

final class CampaignVisibility
{
    public static function allows(bool $active, ?\DateTimeInterface $from, ?\DateTimeInterface $until, bool $assigned, \DateTimeInterface $now): bool
    {
        return $active && $assigned && ($from === null || $now >= $from) && ($until === null || $now < $until);
    }
}
