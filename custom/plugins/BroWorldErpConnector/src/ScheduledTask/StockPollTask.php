<?php declare(strict_types=1);
namespace BroWorldErpConnector\ScheduledTask;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;
final class StockPollTask extends ScheduledTask
{
    public static function getTaskName(): string { return 'bw.erp.stock_poll'; }
    public static function getDefaultInterval(): int { return 300; }
    public static function shouldRescheduleOnFailure(): bool { return true; }
}
