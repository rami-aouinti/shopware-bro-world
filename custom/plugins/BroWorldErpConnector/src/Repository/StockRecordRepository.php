<?php declare(strict_types=1);

namespace BroWorldErpConnector\Repository;

use BroWorldErpConnector\Core\Content\StockRecord\StockRecordEntity;
use BroWorldErpConnector\Stock\StockSnapshot;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;

final readonly class StockRecordRepository
{
    public function __construct(private EntityRepository $repository) {}

    public function findBySku(string $sku, Context $context): ?StockRecordEntity
    {
        $criteria = (new Criteria())->addFilter(new EqualsFilter('sku', $sku))->setLimit(1);
        $record = $this->repository->search($criteria, $context)->first();
        return $record instanceof StockRecordEntity ? $record : null;
    }

    public function createInitial(string $sku, Context $context): StockRecordEntity
    {
        $id = Uuid::randomHex();
        $this->repository->create([['id'=>$id, 'sku'=>$sku, 'revision'=>0, 'quantity'=>0]], $context);
        return $this->findBySku($sku, $context) ?? throw new \RuntimeException('Stock record not found after creation.');
    }

    public function advance(string $id, StockSnapshot $snapshot, Context $context): void
    {
        $this->repository->update([['id'=>$id, 'revision'=>$snapshot->version, 'quantity'=>$snapshot->quantity]], $context);
    }
}
