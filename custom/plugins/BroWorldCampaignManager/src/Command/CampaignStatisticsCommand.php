<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Command;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Helper\Table;
#[AsCommand(name:'bw:campaign:statistics')]
final class CampaignStatisticsCommand extends Command
{
    public function __construct(private readonly Connection $db){parent::__construct();}
    protected function execute(InputInterface $input,OutputInterface $output): int
    {
        $rows=$this->db->fetchAllAssociative('SELECT LOWER(HEX(campaign_id)),variant,SUM(impressions),SUM(clicks) FROM bw_campaign_daily WHERE day>=UTC_DATE()-INTERVAL 30 DAY GROUP BY campaign_id,variant ORDER BY SUM(impressions) DESC LIMIT 100');
        (new Table($output))->setHeaders(['Campaign','Variant','Impressions','Clicks'])->setRows(array_map('array_values',$rows))->render();
        return self::SUCCESS;
    }
}
