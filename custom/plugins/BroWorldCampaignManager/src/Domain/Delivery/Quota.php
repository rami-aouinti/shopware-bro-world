<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Domain\Delivery;
interface Quota
{
    public function reserve(string $scope,string $subject,int $limit,\DateTimeImmutable $expires): bool;
}
