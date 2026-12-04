<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Migration;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
final class Migration1796317000CampaignDelivery extends MigrationStep
{
    public function getCreationTimestamp(): int { return 1796317000; }
    public function update(Connection $connection): void
    {
        if (!$connection->createSchemaManager()->introspectTable('bw_campaign')->hasColumn('daily_cap')) {
            $connection->executeStatement('ALTER TABLE bw_campaign ADD daily_cap INT NOT NULL DEFAULT 0');
        }
        $connection->executeStatement('CREATE TABLE IF NOT EXISTS bw_campaign_quota (
            bucket BINARY(32) NOT NULL PRIMARY KEY, hits INT UNSIGNED NOT NULL, expires_at DATETIME NOT NULL,
            INDEX idx_expiry(expires_at)
        ) ENGINE=InnoDB');
    }
    public function updateDestructive(Connection $connection): void {}
}
