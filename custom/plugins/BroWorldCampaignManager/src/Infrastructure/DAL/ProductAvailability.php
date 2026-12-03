<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\DAL;
use Shopware\Core\Content\Product\Aggregate\ProductVisibility\ProductVisibilityDefinition;
use Shopware\Core\Content\Product\SalesChannel\ProductAvailableFilter;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
final class ProductAvailability
{
    public function __construct(private readonly SalesChannelRepository $products) {}
    public function load(array $ids, SalesChannelContext $context): array
    {
        $ids = array_values(array_unique(array_filter($ids,static fn($id)=>is_string($id)&&Uuid::isValid($id))));
        $ids = array_slice($ids,0,300);
        if (!$ids) { return []; }
        $criteria = new Criteria($ids);
        $criteria->addFilter(new ProductAvailableFilter($context->getSalesChannelId(),ProductVisibilityDefinition::VISIBILITY_ALL));
        $result = [];
        foreach ($this->products->search($criteria,$context)->getEntities() as $product) {
            $result[$product->getId()] = ['id'=>$product->getId(),'name'=>$product->getTranslation('name'),'stock'=>$product->getStock()];
        }
        return $result;
    }
}
