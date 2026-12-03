<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Application;
use BroWorldCampaignManager\Domain\Eligibility\TimeWindow;
use BroWorldCampaignManager\Infrastructure\DAL\CampaignEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
final class PromotionEligibility implements EligibilityStrategy
{
    public function allows(CampaignEntity $campaign, SalesChannelContext $context, \DateTimeInterface $now): bool
    {
        if ($campaign->getPromotionId() === null) { return true; }
        $promotion = $campaign->getPromotion();
        if (!$promotion || !$promotion->isActive() || !TimeWindow::contains($promotion->getValidFrom(),$promotion->getValidUntil(),$now)) { return false; }
        foreach ($promotion->getSalesChannels() ?? [] as $channel) {
            if ($channel->getSalesChannelId() === $context->getSalesChannelId()) { return true; }
        }
        return false;
    }
}
