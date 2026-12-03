<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Application;
use BroWorldCampaignManager\Domain\Campaign\LifecycleState;
use BroWorldCampaignManager\Infrastructure\Messaging\Outbox;
use Doctrine\DBAL\Connection;
use Psr\Clock\ClockInterface;
final class LifecycleReconciler
{
    public function __construct(private readonly Connection $db,private readonly Outbox $outbox,private readonly ClockInterface $clock){}
    public function reconcile(): void
    {
        $cursor='00000000000000000000000000000000';
        $now=$this->clock->now();
        $tz=new \DateTimeZone('UTC');
        do {
            $ids=$this->db->fetchFirstColumn('SELECT LOWER(HEX(id)) FROM bw_campaign WHERE id>UNHEX(?) ORDER BY id LIMIT 200',[$cursor]);
            foreach($ids as $id){
                $this->db->transactional(function()use($id,$now,$tz):void{
                    $row=$this->db->fetchAssociative('SELECT active,starts_at,ends_at FROM bw_campaign WHERE id=UNHEX(?) FOR UPDATE',[$id]);
                    if(!$row)return;
                    $state=LifecycleState::determine((bool)$row['active'],$row['starts_at']?new \DateTimeImmutable($row['starts_at'],$tz):null,$row['ends_at']?new \DateTimeImmutable($row['ends_at'],$tz):null,$now)->value;
                    $previous=$this->db->fetchOne('SELECT state FROM bw_campaign_lifecycle WHERE campaign_id=UNHEX(?)',[$id]);
                    if($previous===$state)return;
                    $this->db->executeStatement('INSERT INTO bw_campaign_lifecycle(campaign_id,state,observed_at) VALUES(UNHEX(?),?,UTC_TIMESTAMP(3)) ON DUPLICATE KEY UPDATE state=VALUES(state),observed_at=VALUES(observed_at)',[$id,$state]);
                    $this->outbox->append($id,'lifecycle',['from'=>$previous?:null,'to'=>$state,'at'=>$now->format(DATE_ATOM)]);
                });
                $cursor=$id;
            }
        }while(count($ids)===200);
    }
}
