<?php declare(strict_types=1);

namespace BroWorldErpConnector\Core\Content\StockRecord;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/** @extends EntityCollection<StockRecordEntity> */
final class StockRecordCollection extends EntityCollection
{
    protected function getExpectedClass(): string { return StockRecordEntity::class; }
}
