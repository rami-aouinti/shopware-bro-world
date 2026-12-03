<?php
declare(strict_types=1);
namespace BroWorldErpConnector\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

final class Migration1796310000StockJournal extends MigrationStep
{
    public function getCreationTimestamp(): int { return 1796310000; }

    public function update(Connection $connection): void
    {
        $connection->executeStatement('CREATE TABLE IF NOT EXISTS bw_erp_stock_state (
            sku VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            version INT UNSIGNED NOT NULL DEFAULT 0,
            quantity INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (sku)
        ) ENGINE=InnoDB');
        $connection->executeStatement('CREATE TABLE IF NOT EXISTS bw_erp_stock_journal (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            sku VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            version INT UNSIGNED NOT NULL,
            quantity INT UNSIGNED NOT NULL,
            outcome VARCHAR(24) NOT NULL,
            created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
            INDEX idx_sku_version (sku, version)
        ) ENGINE=InnoDB');
    }

    public function updateDestructive(Connection $connection): void {}
}
