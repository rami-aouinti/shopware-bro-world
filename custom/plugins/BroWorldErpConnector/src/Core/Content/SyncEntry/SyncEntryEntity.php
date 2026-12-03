<?php declare(strict_types=1);

namespace BroWorldErpConnector\Core\Content\SyncEntry;

use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use BroWorldErpConnector\Core\Content\StockRecord\StockRecordEntity;
use BroWorldErpConnector\Stock\SyncOutcome;

final class SyncEntryEntity extends Entity
{
    use EntityIdTrait;

    protected string $sku;
    protected int $revision;
    protected int $quantity;
    protected string $outcome;
    protected string $stockRecordId;
    protected ?StockRecordEntity $stockRecord = null;

    public function getSku(): string { return $this->sku; }
    public function getRevision(): int { return $this->revision; }
    public function getQuantity(): int { return $this->quantity; }
    public function getOutcome(): string { return $this->outcome; }
    public function outcome(): SyncOutcome { return SyncOutcome::from($this->outcome); }
    public function getStockRecordId(): string { return $this->stockRecordId; }
    public function getStockRecord(): ?StockRecordEntity { return $this->stockRecord; }
}
