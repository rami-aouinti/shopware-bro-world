<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Migration;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
final class Migration1796316000CampaignOperations extends MigrationStep
{
    public function getCreationTimestamp(): int { return 1796316000; }
    public function update(Connection $connection): void
    {
        $connection->executeStatement("CREATE TABLE IF NOT EXISTS bw_campaign_lifecycle (
            campaign_id BINARY(16) NOT NULL PRIMARY KEY, state VARCHAR(16) NOT NULL,
            observed_at DATETIME(3) NOT NULL,
            FOREIGN KEY (campaign_id) REFERENCES bw_campaign(id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
        $connection->executeStatement("CREATE TABLE IF NOT EXISTS bw_campaign_outbox (
            id BINARY(16) NOT NULL PRIMARY KEY, campaign_id BINARY(16) NOT NULL,
            event_type VARCHAR(32) NOT NULL, payload JSON NOT NULL,
            created_at DATETIME(3) NOT NULL, published_at DATETIME(3) NULL,
            INDEX idx_pending (published_at,created_at)
        ) ENGINE=InnoDB");
        $connection->executeStatement("CREATE TABLE IF NOT EXISTS bw_campaign_inbox (
            id BINARY(16) NOT NULL PRIMARY KEY, consumed_at DATETIME(3) NOT NULL,
            INDEX idx_consumed (consumed_at)
        ) ENGINE=InnoDB");
        $connection->executeStatement("CREATE TABLE IF NOT EXISTS bw_campaign_daily (
            campaign_id BINARY(16) NOT NULL, variant VARCHAR(32) NOT NULL, day DATE NOT NULL,
            impressions BIGINT UNSIGNED NOT NULL DEFAULT 0, clicks BIGINT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY(campaign_id,variant,day)
        ) ENGINE=InnoDB");
    }
    public function updateDestructive(Connection $connection): void {}
}
