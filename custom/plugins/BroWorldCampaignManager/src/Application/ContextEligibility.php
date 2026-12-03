<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Application;
use BroWorldCampaignManager\Domain\Eligibility\TimeWindow;
use BroWorldCampaignManager\Infrastructure\DAL\CampaignEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
final class ContextEligibility implements EligibilityStrategy
{
    public function allows(CampaignEntity $campaign, SalesChannelContext $context, \DateTimeInterface $now): bool
    {
        return $campaign->isActive()
            && TimeWindow::contains($campaign->getStartsAt(),$campaign->getEndsAt(),$now)
            && $campaign->getSalesChannelId() === $context->getSalesChannelId()
            && ($campaign->getCustomerGroupId() === null || ($context->getCustomer() !== null && $campaign->getCustomerGroupId() === $context->getCurrentCustomerGroup()->getId()))
            && ($campaign->getRuleId() === null || in_array($campaign->getRuleId(),$context->getRuleIds(),true));
    }
}
