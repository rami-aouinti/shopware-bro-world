<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Storefront\Cms;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Framework\Struct\ArrayStruct;
final class CampaignPlacementResolver extends AbstractCmsElementResolver
{
    public function getType(): string { return 'bw-campaign-placement'; }
    public function collect(CmsSlotEntity $slot,ResolverContext $context): ?CriteriaCollection { return null; }
    public function enrich(CmsSlotEntity $slot,ResolverContext $context,ElementDataCollection $result): void
    {
        $value = $slot->getFieldConfig()->get('placement')?->getValue();
        $slot->setData(new ArrayStruct(['placement'=>is_string($value)&&preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$value)?$value:'homepage'],'bw_campaign_placement'));
    }
}
