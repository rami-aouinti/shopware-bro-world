<?php declare(strict_types=1);
namespace BroWorldErpConnector\ScheduledTask;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use BroWorldErpConnector\Message\PollStockMessage;
final class StockPollTaskHandler extends ScheduledTaskHandler
{
    public function __construct(EntityRepository $scheduledTaskRepository, LoggerInterface $logger, private readonly MessageBusInterface $bus) { parent::__construct($scheduledTaskRepository,$logger); }
    public function run(): void { $this->bus->dispatch(new PollStockMessage()); }
}
