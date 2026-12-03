<?php
declare(strict_types=1);
namespace BroWorldErpConnector\Stock;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

final readonly class StockSynchronizer
{
    public function __construct(private Connection $db, private EntityRepository $products) {}

    public function apply(StockSnapshot $snapshot, Context $context): string
    {
        return $this->db->transactional(function () use ($snapshot, $context): string {
            $this->db->executeStatement('INSERT INTO bw_erp_stock_state (sku) VALUES (?) ON DUPLICATE KEY UPDATE sku = sku', [$snapshot->sku]);
            $state = $this->db->fetchAssociative('SELECT version, quantity FROM bw_erp_stock_state WHERE sku = ? FOR UPDATE', [$snapshot->sku]);
            $version = (int) $state['version'];
            $outcome = 'applied';
            if ($snapshot->version < $version) {
                $outcome = 'stale';
            } elseif ($snapshot->version === $version) {
                $outcome = (int) $state['quantity'] === $snapshot->quantity ? 'duplicate' : 'conflict';
            } else {
                $criteria = (new Criteria())->addFilter(new EqualsFilter('productNumber', $snapshot->sku))->setLimit(2);
                $ids = $this->products->searchIds($criteria, $context)->getIds();
                if (count($ids) !== 1) {
                    $outcome = 'unknown_sku';
                } else {
                    $this->products->update([['id'=>$ids[0],'stock'=>$snapshot->quantity]], $context);
                    $this->db->update('bw_erp_stock_state', ['version'=>$snapshot->version,'quantity'=>$snapshot->quantity], ['sku'=>$snapshot->sku]);
                }
            }
            $this->db->insert('bw_erp_stock_journal', ['sku'=>$snapshot->sku,'version'=>$snapshot->version,'quantity'=>$snapshot->quantity,'outcome'=>$outcome]);
            return $outcome;
        });
    }
}
