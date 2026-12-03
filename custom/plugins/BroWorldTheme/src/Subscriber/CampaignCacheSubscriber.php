<?php
declare(strict_types=1);

namespace BroWorldTheme\Subscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class CampaignCacheSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => ['onResponse', -2048]];
    }

    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $response = $event->getResponse();
        $content = $response->getContent();
        if (!$event->getRequest()->attributes->getBoolean('_bw_promotion_banner')
            && !(is_string($content) && str_contains($content, '<!-- bw-promotion-banner -->'))) {
            return;
        }
        $response->setPrivate();
        $response->headers->removeCacheControlDirective('s-maxage');
        $response->headers->removeCacheControlDirective('max-age');
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->addCacheControlDirective('no-cache');
    }
}
