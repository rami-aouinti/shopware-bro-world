<?php declare(strict_types=1);
namespace BroWorldErpConnector\Message;

use BroWorldErpConnector\Stock\StockFeed;
use Symfony\Component\Messenger\MessageBusInterface;
final readonly class PollStockHandler
{
    public function __construct(private StockFeed $feed, private MessageBusInterface $bus) {}
    public function __invoke(PollStockMessage $message): void
    {
        foreach ($this->feed->fetch() as $snapshot) {
            $this->bus->dispatch(new ImportStockSnapshotMessage($snapshot->sku,$snapshot->quantity,$snapshot->version));
        }
    }
}
