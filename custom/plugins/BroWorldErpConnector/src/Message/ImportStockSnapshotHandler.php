<?php declare(strict_types=1);
namespace BroWorldErpConnector\Message;

use BroWorldErpConnector\Stock\{StockSnapshot, StockSynchronizer, SyncOutcome};
use Shopware\Core\Framework\Context;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
final readonly class ImportStockSnapshotHandler
{
    public function __construct(private StockSynchronizer $synchronizer) {}
    public function __invoke(ImportStockSnapshotMessage $message): void
    {
        try { $snapshot = new StockSnapshot($message->sku,$message->quantity,$message->revision); }
        catch (\InvalidArgumentException $e) { throw new UnrecoverableMessageHandlingException('Invalid stock snapshot.'); }
        $outcome = $this->synchronizer->apply($snapshot, Context::createDefaultContext(), true);
        if (!$outcome->isSuccessful()) {
            throw new UnrecoverableMessageHandlingException('ERP stock import: '.$outcome->value);
        }
    }
}
