<?php declare(strict_types=1);

namespace BroWorldErpConnector\Core\Content\SyncEntry;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/** @extends EntityCollection<SyncEntryEntity> */
final class SyncEntryCollection extends EntityCollection
{
    protected function getExpectedClass(): string { return SyncEntryEntity::class; }
}
