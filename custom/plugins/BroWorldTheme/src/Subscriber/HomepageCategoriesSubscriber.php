<?php
declare(strict_types=1);

namespace BroWorldTheme\Subscriber;

use Shopware\Core\Content\Category\Service\NavigationLoaderInterface;
use Shopware\Core\Content\Product\Aggregate\ProductVisibility\ProductVisibilityDefinition;
use Shopware\Core\Content\Product\SalesChannel\ProductAvailableFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use Shopware\Storefront\Page\Navigation\NavigationPageLoadedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class HomepageCategoriesSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly NavigationLoaderInterface $navigationLoader,
        private readonly SalesChannelRepository $products,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [NavigationPageLoadedEvent::class => 'onPageLoaded'];
    }

    public function onPageLoaded(NavigationPageLoadedEvent $event): void
    {
        if ($event->getRequest()->attributes->get('_route') !== 'frontend.home.page') {
            return;
        }

        $context = $event->getSalesChannelContext();
        $root = $context->getSalesChannel()->getNavigationCategoryId();
        $tree = $this->navigationLoader->load($root, $context, $root, 1);
        $items = [];
        foreach ($tree->getTree() as $item) {
            $category = $item->getCategory();
            if (!$category->getActive() || !$category->getVisible() || $category->getType() !== 'page') {
                continue;
            }
            $items[] = $category;
            if (count($items) >= 6) {
                break;
            }
        }
        $event->getPage()->addExtension('bwHomeCategories', new ArrayStruct(['items' => $items]));

        // Bounded, channel-aware selection; no raw SQL or administrative price data.
        $criteria = new Criteria();
        $criteria->setTitle('bw-home-recent-products');
        $criteria->setLimit(8);
        $criteria->setTotalCountMode(Criteria::TOTAL_COUNT_MODE_NONE);
        $criteria->addFilter(new ProductAvailableFilter($context->getSalesChannelId(), ProductVisibilityDefinition::VISIBILITY_ALL));
        $criteria->addFilter(new EqualsFilter('parentId', null));
        $criteria->addAssociation('cover.media');
        $criteria->addAssociation('manufacturer');
        $criteria->addSorting(new FieldSorting('createdAt', FieldSorting::DESCENDING));
        $criteria->addSorting(new FieldSorting('id', FieldSorting::ASCENDING));
        $products = $this->products->search($criteria, $context)->getEntities();
        $event->getPage()->addExtension('bwHomeProducts', new ArrayStruct(['items' => $products]));
    }
}
