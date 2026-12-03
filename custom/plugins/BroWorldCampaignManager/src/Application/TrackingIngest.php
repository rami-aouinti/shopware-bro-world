<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Application;
use BroWorldCampaignManager\Domain\Tracking\TrackingToken;
use BroWorldCampaignManager\Infrastructure\Messaging\CampaignMessage;
use Symfony\Component\Messenger\MessageBusInterface;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Psr\Clock\ClockInterface;
final class TrackingIngest
{
    public function __construct(private readonly TrackingToken $tokens,private readonly MessageBusInterface $bus,private readonly ClockInterface $clock){}
    public function ingest(string $token,string $type,SalesChannelContext $context): bool
    {
        if(!in_array($type,['impression','click'],true))return false;
        $now=$this->clock->now();
        $data=$this->tokens->verify($token,$context->getSalesChannelId(),$context->getToken(),$now->getTimestamp());
        if(!$data)return false;
        $id=substr(hash('sha256',$data['n'].':'.$type),0,32);
        $this->bus->dispatch(new CampaignMessage($id,$data['c'],$type,['variant'=>$data['v'],'day'=>$now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d')]));
        return true;
    }
}
