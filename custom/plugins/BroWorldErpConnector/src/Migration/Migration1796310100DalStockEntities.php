<?php declare(strict_types=1);

namespace BroWorldErpConnector\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

final class Migration1796310100DalStockEntities extends MigrationStep
{
    public function getCreationTimestamp(): int { return 1796310100; }

    public function update(Connection $connection): void
    {
        $connection->executeStatement('CREATE TABLE IF NOT EXISTS bw_erp_stock_record (
            id BINARY(16) NOT NULL,
            sku VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            revision INT UNSIGNED NOT NULL,
            quantity INT UNSIGNED NOT NULL,
            created_at DATETIME(3) NOT NULL,
            updated_at DATETIME(3) NULL,
            PRIMARY KEY (id), UNIQUE KEY uniq_bw_erp_record_sku (sku)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $connection->executeStatement('CREATE TABLE IF NOT EXISTS bw_erp_sync_entry (
            id BINARY(16) NOT NULL,
            stock_record_id BINARY(16) NOT NULL,
            sku VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            revision INT UNSIGNED NOT NULL,
            quantity INT UNSIGNED NOT NULL,
            outcome VARCHAR(24) NOT NULL,
            created_at DATETIME(3) NOT NULL,
            updated_at DATETIME(3) NULL,
            PRIMARY KEY (id),
            KEY idx_bw_erp_entry_sku_revision (sku, revision),
            KEY idx_bw_erp_entry_record (stock_record_id),
            CONSTRAINT fk_bw_erp_entry_record FOREIGN KEY (stock_record_id)
                REFERENCES bw_erp_stock_record (id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $connection->executeStatement('CREATE TABLE IF NOT EXISTS bw_erp_stock_lock (
            sku VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            PRIMARY KEY (sku)
        ) ENGINE=InnoDB');
        // Stable IDs make a partially executed migration safe to resume.
        $connection->executeStatement("INSERT INTO bw_erp_stock_record (id, sku, revision, quantity, created_at)
            SELECT UNHEX(LEFT(SHA2(CONCAT('bw-erp-stock:', sku), 256), 32)), sku, version, quantity, UTC_TIMESTAMP(3)
            FROM bw_erp_stock_state
            ON DUPLICATE KEY UPDATE id = bw_erp_stock_record.id");
        $connection->executeStatement("INSERT INTO bw_erp_sync_entry (id, stock_record_id, sku, revision, quantity, outcome, created_at)
            SELECT UNHEX(LEFT(SHA2(CONCAT('bw-erp-legacy-journal:', j.id), 256), 32)), r.id, j.sku, j.version, j.quantity, j.outcome, j.created_at
            FROM bw_erp_stock_journal j JOIN bw_erp_stock_record r ON r.sku = j.sku
            ON DUPLICATE KEY UPDATE id = bw_erp_sync_entry.id");
    }

    public function updateDestructive(Connection $connection): void {}
}
