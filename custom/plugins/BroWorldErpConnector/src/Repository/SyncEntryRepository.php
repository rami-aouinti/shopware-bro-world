<?php declare(strict_types=1);

namespace BroWorldErpConnector\Repository;

use BroWorldErpConnector\Stock\StockSnapshot;
use BroWorldErpConnector\Stock\SyncOutcome;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;

final readonly class SyncEntryRepository
{
    public function __construct(private EntityRepository $repository) {}

    public function append(string $recordId, StockSnapshot $snapshot, SyncOutcome $outcome, Context $context): void
    {
        $this->repository->create([[
            'id'=>Uuid::randomHex(), 'stockRecordId'=>$recordId, 'sku'=>$snapshot->sku,
            'revision'=>$snapshot->version, 'quantity'=>$snapshot->quantity, 'outcome'=>$outcome->value,
        ]], $context);
    }
}
