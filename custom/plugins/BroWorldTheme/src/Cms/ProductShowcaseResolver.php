<?php
declare(strict_types=1);

namespace BroWorldTheme\Cms;

use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Content\Cms\SalesChannel\Struct\ProductSliderStruct;
use Shopware\Core\Content\Product\Aggregate\ProductVisibility\ProductVisibilityDefinition;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Content\Product\SalesChannel\ProductAvailableFilter;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductCollection;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

final class ProductShowcaseResolver extends AbstractCmsElementResolver
{
    public function getType(): string
    {
        return 'bw-product-showcase';
    }

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        $ids = $this->ids($slot);
        if ($ids === []) {
            return null;
        }

        $criteria = new Criteria($ids);
        $criteria->addAssociation('cover.media');
        $criteria->addAssociation('manufacturer');
        $criteria->addAssociation('options.group');
        $criteria->addFilter(new ProductAvailableFilter(
            $resolverContext->getSalesChannelContext()->getSalesChannelId(),
            ProductVisibilityDefinition::VISIBILITY_ALL
        ));

        $collection = new CriteriaCollection();
        $collection->add($this->key($slot), ProductDefinition::class, $criteria);

        return $collection;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $products = new SalesChannelProductCollection();
        $loaded = $result->get($this->key($slot));

        foreach ($this->ids($slot) as $id) {
            $product = $loaded?->getEntities()->get($id);
            if ($product instanceof SalesChannelProductEntity) {
                $products->add($product);
            }
        }

        $data = new ProductSliderStruct();
        $data->setProducts($products);
        $slot->setData($data);
    }

    /** @return list<string> */
    private function ids(CmsSlotEntity $slot): array
    {
        $config = $slot->getFieldConfig()->get('products');
        return $config && $config->getSource() === 'static'
            ? ProductSelection::normalize($config->getValue())
            : [];
    }

    private function key(CmsSlotEntity $slot): string
    {
        return 'bw_showcase_' . $slot->getUniqueIdentifier();
    }
}
