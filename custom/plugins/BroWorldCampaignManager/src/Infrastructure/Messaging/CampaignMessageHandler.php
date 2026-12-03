<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\Messaging;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
final class CampaignMessageHandler
{
    public function __construct(private readonly Connection $db,private readonly LoggerInterface $logger){}
    public function __invoke(CampaignMessage $message): void
    {
        $this->db->transactional(function()use($message):void{
            if(!$this->db->executeStatement('INSERT IGNORE INTO bw_campaign_inbox(id,consumed_at) VALUES(UNHEX(?),UTC_TIMESTAMP(3))',[$message->id]))return;
            if($message->type==='lifecycle'){
                $this->logger->info('Campaign lifecycle observed',['campaign'=>$message->campaignId,'state'=>$message->payload['to']??null]);
                return;
            }
            if(!in_array($message->type,['impression','click'],true))throw new \InvalidArgumentException('Unknown campaign message');
            $variant=$message->payload['variant']??'';
            $day=$message->payload['day']??'';
            if(!is_string($variant)||!preg_match('/^[a-zA-Z0-9_-]{1,32}$/D',$variant)||!is_string($day)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day))throw new \InvalidArgumentException('Malformed tracking message');
            $impressions=(int)($message->type==='impression');$clicks=(int)($message->type==='click');
            $this->db->executeStatement('INSERT INTO bw_campaign_daily(campaign_id,variant,day,impressions,clicks) VALUES(UNHEX(?),?,?,?,?) ON DUPLICATE KEY UPDATE impressions=impressions+VALUES(impressions),clicks=clicks+VALUES(clicks)',[$message->campaignId,$variant,$day,$impressions,$clicks]);
        });
    }
}
