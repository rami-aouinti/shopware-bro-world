<?php declare(strict_types=1);

namespace BroWorldErpConnector\Core\Content\StockRecord;

use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use BroWorldErpConnector\Core\Content\SyncEntry\SyncEntryCollection;

final class StockRecordEntity extends Entity
{
    use EntityIdTrait;

    protected string $sku;
    protected int $revision;
    protected int $quantity;
    protected ?SyncEntryCollection $entries = null;

    public function getSku(): string { return $this->sku; }
    public function getRevision(): int { return $this->revision; }
    public function getQuantity(): int { return $this->quantity; }
    public function getEntries(): ?SyncEntryCollection { return $this->entries; }
}
