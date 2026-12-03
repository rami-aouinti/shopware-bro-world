<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Application;
use BroWorldCampaignManager\Infrastructure\DAL\CampaignEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
interface EligibilityStrategy
{
    public function allows(CampaignEntity $campaign, SalesChannelContext $context, \DateTimeInterface $now): bool;
}
