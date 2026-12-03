<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\ScheduledTask;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;
final class CampaignMaintenanceTask extends ScheduledTask
{
    public static function getTaskName(): string {return 'bw.campaign.maintenance';}
    public static function getDefaultInterval(): int {return 60;}
    public static function shouldRescheduleOnFailure(): bool {return true;}
}
