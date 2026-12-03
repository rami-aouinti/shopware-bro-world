<?php declare(strict_types=1);
namespace BroWorldErpConnector\Command;

use BroWorldErpConnector\Repository\OrderExportQueue;
use BroWorldErpConnector\Export\ExportPublisher;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface,InputArgument};
use Symfony\Component\Console\Output\OutputInterface;
final class ExportQueueCommand extends Command {
    public function __construct(private readonly OrderExportQueue $queue,private readonly ExportPublisher $publisher) { parent::__construct('bw:erp:orders'); }
    protected function configure(): void {
        $this->addArgument('action',InputArgument::REQUIRED,'enqueue|publish|retry-legacy')->addArgument('id',InputArgument::OPTIONAL,'Order ID for enqueue, export ID for retry-legacy');
    }
    protected function execute(InputInterface $input,OutputInterface $output): int {
        $id=(string)$input->getArgument('id');
        switch ($input->getArgument('action')) {
            case 'enqueue': $this->queue->enqueue($id); break;
            case 'publish': $output->writeln('Dispatched: '.$this->publisher->publish()); break;
            case 'retry-legacy': if (!$this->queue->retryLegacy($id)) { return self::FAILURE; } break;
            default: return self::INVALID;
        }
        return self::SUCCESS;
    }
}
