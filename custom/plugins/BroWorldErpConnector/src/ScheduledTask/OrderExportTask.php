<?php declare(strict_types=1);
namespace BroWorldErpConnector\ScheduledTask;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;
final class OrderExportTask extends ScheduledTask {
    public static function getTaskName(): string { return 'bw.erp.order_export'; }
    public static function getDefaultInterval(): int { return 60; }
    public static function shouldRescheduleOnFailure(): bool { return true; }
}
