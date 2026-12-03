<?php declare(strict_types=1);
namespace BroWorldErpConnector\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
final class Migration1796310200OrderExport extends MigrationStep {
    public function getCreationTimestamp(): int { return 1796310200; }
    public function update(Connection $c): void {
        $c->executeStatement("CREATE TABLE IF NOT EXISTS bw_erp_order_export (
            id BINARY(16) NOT NULL PRIMARY KEY, order_id BINARY(16) NOT NULL,
            status VARCHAR(24) NOT NULL, attempts INT NOT NULL DEFAULT 0,
            available_at DATETIME(3) NOT NULL, lease_token VARCHAR(32) NULL,
            last_error VARCHAR(100) NULL, payload JSON NULL,
            created_at DATETIME(3) NOT NULL, updated_at DATETIME(3) NULL,
            UNIQUE KEY uniq_bw_export_order (order_id), KEY idx_bw_export_due (status, available_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $c->executeStatement("CREATE TABLE IF NOT EXISTS bw_erp_export_cursor (
            id INT NOT NULL PRIMARY KEY, since_at DATETIME(3) NOT NULL
        ) ENGINE=InnoDB");
        $c->executeStatement("INSERT IGNORE INTO bw_erp_export_cursor VALUES (1, UTC_TIMESTAMP(3))");
    }
    public function updateDestructive(Connection $c): void {}
}
