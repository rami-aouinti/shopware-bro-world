<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Domain\Campaign;
enum LifecycleState: string
{
    case Disabled = 'disabled';
    case Scheduled = 'scheduled';
    case Active = 'active';
    case Expired = 'expired';
    public static function determine(bool $enabled, ?\DateTimeInterface $start, ?\DateTimeInterface $end, \DateTimeInterface $now): self
    {
        if (!$enabled) return self::Disabled;
        if ($end !== null && $now >= $end) return self::Expired;
        if ($start !== null && $now < $start) return self::Scheduled;
        return self::Active;
    }
}
