<?php declare(strict_types=1);
namespace BroWorldErpConnector\Migration;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
final class Migration1796310300NativeMessenger extends MigrationStep {
    public function getCreationTimestamp(): int { return 1796310300; }
    public function update(Connection $connection): void {
        // Stop old workers before update. Preserve payload and history.
        $connection->executeStatement("UPDATE bw_erp_order_export SET status='pending',lease_token=NULL,available_at=UTC_TIMESTAMP(3) WHERE status='processing'");
        $connection->executeStatement("UPDATE bw_erp_order_export SET status='legacy_failed' WHERE status='failed'");
    }
    public function updateDestructive(Connection $connection): void {}
}
