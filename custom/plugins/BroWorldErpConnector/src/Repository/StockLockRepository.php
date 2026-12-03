<?php declare(strict_types=1);

namespace BroWorldErpConnector\Repository;

use Doctrine\DBAL\Connection;

final readonly class StockLockRepository
{
    public function __construct(private Connection $connection) {}

    /** Acquire a per-SKU row lock within the caller's transaction. */
    public function acquire(string $sku): void
    {
        if (!$this->connection->isTransactionActive()) {
            throw new \LogicException('Stock lock requires an active transaction.');
        }
        $this->connection->executeStatement(
            'INSERT INTO bw_erp_stock_lock (sku) VALUES (?) ON DUPLICATE KEY UPDATE sku = sku',
            [$sku]
        );
        $this->connection->fetchOne('SELECT sku FROM bw_erp_stock_lock WHERE sku = ? FOR UPDATE', [$sku]);
    }
}
