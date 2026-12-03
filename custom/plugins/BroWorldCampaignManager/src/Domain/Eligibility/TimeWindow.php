<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Domain\Eligibility;
final class TimeWindow
{
    public static function contains(?\DateTimeInterface $start, ?\DateTimeInterface $end, \DateTimeInterface $now): bool
    {
        return ($start === null || $now >= $start) && ($end === null || $now < $end);
    }
}
