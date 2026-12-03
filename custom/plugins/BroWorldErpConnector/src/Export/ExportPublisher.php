<?php declare(strict_types=1);
namespace BroWorldErpConnector\Export;

use BroWorldErpConnector\Repository\OrderExportQueue;
use BroWorldErpConnector\Message\ExportOrderMessage;
use Symfony\Component\Messenger\MessageBusInterface;
final readonly class ExportPublisher {
    public function __construct(private OrderExportQueue $queue,private MessageBusInterface $bus) {}
    public function publish(): int {
        $this->queue->reconcile();
        $ids=$this->queue->due();
        $count=0;
        foreach ($ids as $id) {
            if ($this->queue->publish($id,fn()=> $this->bus->dispatch(new ExportOrderMessage($id)))) { ++$count; }
        }
        return $count;
    }
}
