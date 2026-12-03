<?php declare(strict_types=1);
namespace BroWorldErpConnector\ScheduledTask;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Psr\Log\LoggerInterface;
use BroWorldErpConnector\Export\ExportPublisher;
final class OrderExportTaskHandler extends ScheduledTaskHandler {
    public function __construct(EntityRepository $scheduledTaskRepository,LoggerInterface $logger,private readonly ExportPublisher $publisher) { parent::__construct($scheduledTaskRepository,$logger); }
    public function run(): void { $this->publisher->publish(); }
}
