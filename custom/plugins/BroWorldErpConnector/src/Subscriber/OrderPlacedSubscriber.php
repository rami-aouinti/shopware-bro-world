<?php declare(strict_types=1);
namespace BroWorldErpConnector\Subscriber;

use BroWorldErpConnector\Repository\OrderExportQueue;
use Shopware\Core\Checkout\Cart\Event\CheckoutOrderPlacedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Psr\Log\LoggerInterface;
final readonly class OrderPlacedSubscriber implements EventSubscriberInterface {
    public function __construct(private OrderExportQueue $queue,private LoggerInterface $logger) {}
    public static function getSubscribedEvents(): array { return [CheckoutOrderPlacedEvent::class=>'onPlaced']; }
    public function onPlaced(CheckoutOrderPlacedEvent $event): void {
        try { $this->queue->enqueue($event->getOrderId()); }
        catch (\Throwable $e) { $this->logger->error('ERP capture failed; reconciliation will recover',['orderId'=>$event->getOrderId(),'exceptionClass'=>get_class($e)]); }
    }
}
