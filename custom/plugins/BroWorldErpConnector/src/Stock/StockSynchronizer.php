<?php declare(strict_types=1);

namespace BroWorldErpConnector\Stock;

use BroWorldErpConnector\Repository\ProductStockRepository;
use BroWorldErpConnector\Repository\StockLockRepository;
use BroWorldErpConnector\Repository\StockRecordRepository;
use BroWorldErpConnector\Repository\SyncEntryRepository;
use Doctrine\DBAL\Connection;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;

final readonly class StockSynchronizer
{
    public function __construct(
        private Connection $connection,
        private StockLockRepository $locks,
        private StockRecordRepository $records,
        private SyncEntryRepository $journal,
        private ProductStockRepository $products,
        private RevisionPolicy $policy,
    ) {}

    public function apply(StockSnapshot $snapshot, Context $context, bool $quietDuplicate = false): SyncOutcome
    {
        if ($context->getVersionId() !== Defaults::LIVE_VERSION || $context->getScope() !== Context::SYSTEM_SCOPE) {
            throw new \LogicException('ERP synchronization requires a live system context.');
        }

        return $this->connection->transactional(function () use ($snapshot, $context, $quietDuplicate): SyncOutcome {
            $this->locks->acquire($snapshot->sku);
            $record = $this->records->findBySku($snapshot->sku, $context)
                ?? $this->records->createInitial($snapshot->sku, $context);

            $outcome = $this->policy->decide($snapshot, $record->getRevision(), $record->getQuantity());

            if ($outcome === SyncOutcome::Applied) {
                $productId = $this->products->findExactId($snapshot->sku, $context);
                if ($productId === null) {
                    $outcome = SyncOutcome::UnknownSku;
                } else {
                    $this->products->updateStock($productId, $snapshot->quantity, $context);
                    $this->records->advance($record->getId(), $snapshot, $context);
                }
            }

            if (!$quietDuplicate || !in_array($outcome, [SyncOutcome::Duplicate, SyncOutcome::Stale], true)) {
                $this->journal->append($record->getId(), $snapshot, $outcome, $context);
            }
            return $outcome;
        });
    }
}
