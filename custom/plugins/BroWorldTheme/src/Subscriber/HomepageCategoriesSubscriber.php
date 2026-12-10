<?php
declare(strict_types=1);

namespace BroWorldTheme\Subscriber;

use Shopware\Core\Content\Category\Service\NavigationLoaderInterface;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Storefront\Page\Navigation\NavigationPageLoadedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class HomepageCategoriesSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly NavigationLoaderInterface $navigationLoader)
    {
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
    }
}
