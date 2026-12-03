<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Migration;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

final class Migration1796315000Campaign extends MigrationStep
{
    public function getCreationTimestamp(): int { return 1796315000; }
    public function update(Connection $connection): void
    {
        $connection->executeStatement('CREATE TABLE IF NOT EXISTS bw_campaign (
            id BINARY(16) NOT NULL PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            placement VARCHAR(64) NOT NULL,
            active TINYINT(1) NOT NULL DEFAULT 0,
            priority INT NOT NULL DEFAULT 0,
            starts_at DATETIME(3) NULL,
            ends_at DATETIME(3) NULL,
            sales_channel_id BINARY(16) NOT NULL,
            customer_group_id BINARY(16) NULL,
            rule_id BINARY(16) NULL,
            promotion_id BINARY(16) NULL,
            product_ids JSON NOT NULL,
            minimum_stock INT NOT NULL DEFAULT 0,
            variants JSON NOT NULL,
            created_at DATETIME(3) NOT NULL,
            updated_at DATETIME(3) NULL,
            INDEX idx_bw_campaign_selection (sales_channel_id, placement, active, priority),
            CONSTRAINT fk_bw_campaign_channel FOREIGN KEY (sales_channel_id) REFERENCES sales_channel(id) ON DELETE CASCADE,
            CONSTRAINT fk_bw_campaign_group FOREIGN KEY (customer_group_id) REFERENCES customer_group(id) ON DELETE CASCADE,
            CONSTRAINT fk_bw_campaign_rule FOREIGN KEY (rule_id) REFERENCES rule(id) ON DELETE CASCADE,
            CONSTRAINT fk_bw_campaign_promotion FOREIGN KEY (promotion_id) REFERENCES promotion(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }
    public function updateDestructive(Connection $connection): void {}
}
