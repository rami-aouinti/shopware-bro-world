<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\Messaging;
use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\Messenger\MessageBusInterface;
final class Outbox
{
    public function __construct(private readonly Connection $db, private readonly MessageBusInterface $bus) {}
    public function append(string $campaignId,string $type,array $payload): void
    {
        $this->db->insert('bw_campaign_outbox',[
            'id'=>Uuid::randomBytes(),'campaign_id'=>Uuid::fromHexToBytes($campaignId),'event_type'=>$type,
            'payload'=>json_encode($payload,JSON_THROW_ON_ERROR),'created_at'=>gmdate('Y-m-d H:i:s')
        ]);
    }
    public function publish(): void
    {
        $rows=$this->db->fetchAllAssociative('SELECT LOWER(HEX(id)) AS id, LOWER(HEX(campaign_id)) AS campaign, event_type,payload FROM bw_campaign_outbox WHERE published_at IS NULL ORDER BY created_at,id LIMIT 200');
        foreach($rows as $row){
            $this->bus->dispatch(new CampaignMessage($row['id'],$row['campaign'],$row['event_type'],json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR)));
            $this->db->executeStatement('UPDATE bw_campaign_outbox SET published_at=UTC_TIMESTAMP(3) WHERE id=UNHEX(?) AND published_at IS NULL',[$row['id']]);
        }
    }
}
