<?php declare(strict_types=1);
namespace BroWorldErpConnector\Subscriber;
use BroWorldErpConnector\Message\ExportOrderMessage;
use BroWorldErpConnector\Repository\OrderExportQueue;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Psr\Log\LoggerInterface;
final readonly class ErpMessengerSubscriber implements EventSubscriberInterface {
    public function __construct(private OrderExportQueue $queue,private LoggerInterface $logger) {}
    public static function getSubscribedEvents(): array {
        // After retry and failure transport listeners: willRetry has been decided.
        return [WorkerMessageFailedEvent::class=>['onFailed',-200]];
    }
    public function onFailed(WorkerMessageFailedEvent $event): void {
        $message=$event->getEnvelope()->getMessage();
        if (!$message instanceof ExportOrderMessage || $event->getReceiverName()!=='erp_async' || $event->willRetry()) { return; }
        try { $this->queue->markFailed($message->exportId); }
        catch (\Throwable $e) { $this->logger->error('ERP failure projection update failed',['exportId'=>$message->exportId,'exceptionClass'=>get_class($e)]); }
    }
}
