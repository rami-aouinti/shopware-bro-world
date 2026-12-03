<?php declare(strict_types=1);
namespace BroWorldErpConnector\Core\Content\OrderExport;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
/** @extends EntityCollection<OrderExportEntity> */
final class OrderExportCollection extends EntityCollection {
    protected function getExpectedClass(): string { return OrderExportEntity::class; }
}
