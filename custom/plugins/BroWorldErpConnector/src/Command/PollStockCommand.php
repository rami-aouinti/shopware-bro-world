<?php declare(strict_types=1);
namespace BroWorldErpConnector\Command;

use BroWorldErpConnector\Message\PollStockMessage;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
final class PollStockCommand extends Command
{
    public function __construct(private readonly MessageBusInterface $bus) { parent::__construct('bw:erp:stock:poll'); }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->bus->dispatch(new PollStockMessage());
        $output->writeln('Stock poll queued.');
        return self::SUCCESS;
    }
}
