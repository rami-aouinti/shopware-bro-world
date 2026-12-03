<?php
declare(strict_types=1);
namespace BroWorldErpConnector\Command;

use BroWorldErpConnector\Stock\StockSource;
use BroWorldErpConnector\Stock\StockSynchronizer;
use BroWorldErpConnector\Stock\StockSnapshot;
use Shopware\Core\Framework\Context;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

final class SyncStockCommand extends Command
{
    public function __construct(private readonly StockSource $source, private readonly StockSynchronizer $sync)
    {
        parent::__construct('bw:erp:stock:sync');
    }

    protected function configure(): void
    {
        $this->setDescription('Import one versioned ERP stock snapshot (local mock).')
            ->addArgument('sku', InputArgument::REQUIRED)
            ->addOption('quantity', null, InputOption::VALUE_REQUIRED, 'Mock quantity', '42')
            ->addOption('revision', null, InputOption::VALUE_REQUIRED, 'Mock revision', '1')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Fetch and validate without writing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $q = filter_var($input->getOption('quantity'), FILTER_VALIDATE_INT);
            $v = filter_var($input->getOption('revision'), FILTER_VALIDATE_INT);
            if ($q === false || $v === false) { throw new \InvalidArgumentException(); }
            $requested = new StockSnapshot((string) $input->getArgument('sku'), $q, $v);
            $snapshot = $this->source->fetch($requested->sku, $q, $v);
            if ($input->getOption('dry-run')) {
                $output->writeln(sprintf('dry-run: %s stock=%d version=%d', $snapshot->sku, $snapshot->quantity, $snapshot->version));
                return self::SUCCESS;
            }
            $result = $this->sync->apply($snapshot, Context::createDefaultContext());
            $output->writeln(sprintf('%s: %s stock=%d version=%d', $result, $snapshot->sku, $snapshot->quantity, $snapshot->version));
            return in_array($result, ['applied','duplicate','stale'], true) ? self::SUCCESS : self::FAILURE;
        } catch (\LogicException $e) {
            if ($e->getMessage() === 'ERP configuration missing: set BW_ERP_BASE_URL and BW_ERP_TOKEN.') {
                $output->writeln('<error>ERP configuration missing: set BW_ERP_BASE_URL and BW_ERP_TOKEN.</error>');
                return self::FAILURE;
            }
            $output->writeln('<error>ERP stock sync failed ('.get_class($e).'). Check configuration and service logs.</error>');
            return self::FAILURE;
        } catch (\Throwable $e) {
            $output->writeln('<error>ERP stock sync failed ('.get_class($e).'). Check configuration and service logs.</error>');
            return self::FAILURE;
        }
    }
}
