<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Application;
use BroWorldCampaignManager\Domain\Experiment\VariantAssignment;
use BroWorldCampaignManager\Infrastructure\DAL\{CampaignRepository,ProductAvailability};
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Psr\Clock\ClockInterface;
use BroWorldCampaignManager\Domain\Delivery\Quota;
use Psr\Log\LoggerInterface;
final class CampaignSelector
{
    public function __construct(private readonly CampaignRepository $campaigns,private readonly ProductAvailability $products,
        private readonly ContextEligibility $contextEligibility,private readonly PromotionEligibility $promotionEligibility,
        private readonly VariantAssignment $assignment,private readonly ClockInterface $clock,private readonly string $secret,private readonly Quota $quota,private readonly LoggerInterface $logger) {}
    public function select(string $placement,SalesChannelContext $context,bool $consent=false): ?array
    {
        if (!preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$placement)) { return null; }
        $now = $this->clock->now();
        $eligible = []; $ids = [];
        foreach ($this->campaigns->candidates($placement,$context,$now) as $campaign) {
            if (!$this->contextEligibility->allows($campaign,$context,$now) || !$this->promotionEligibility->allows($campaign,$context,$now)) { continue; }
            $eligible[] = $campaign;
            array_push($ids,...array_slice($campaign->getProductIds(),0,12));
        }
        $available = $this->products->load($ids,$context);
        foreach ($eligible as $campaign) {
            $items = [];
            foreach (array_slice($campaign->getProductIds(),0,12) as $id) {
                if (!is_string($id) || !isset($available[$id]) || $available[$id]['stock'] < $campaign->getMinimumStock()) { continue; }
                $items[$id] = ['id'=>$id,'name'=>$available[$id]['name']];
            }
            if ($campaign->getProductIds() !== [] && !$items) { continue; }
            $variant = $this->assignment->choose($campaign->getVariants(),$campaign->getId(),$context->getCustomer()?->getId(),$this->secret);
            if ($variant === null) { continue; }
            if($campaign->getDailyCap()>0){
                // Without consent do not create a visitor counter; use an uncapped fallback.
                if(!$consent)continue;
                $subject=$context->getCustomer()?->getId()??$context->getToken();
                try {
                    if(!$this->quota->reserve('display:'.$campaign->getId(),$subject,$campaign->getDailyCap(),$now->setTimezone(new \DateTimeZone('UTC'))->modify('tomorrow')->setTime(0,0)))continue;
                }catch(\Throwable $error){$this->logger->warning('Campaign cap check failed',['exception'=>$error::class]);continue;}
            }
            return ['campaignId'=>$campaign->getId(),'variant'=>$variant,'products'=>array_values($items)];
        }
        return null;
    }
}
