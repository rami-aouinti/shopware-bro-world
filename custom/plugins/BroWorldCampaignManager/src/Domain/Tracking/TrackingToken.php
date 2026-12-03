<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Domain\Tracking;
final class TrackingToken
{
    public function __construct(private readonly string $secret){}
    public function issue(string $campaign,string $variant,string $channel,string $context,int $now): string
    {
        $body=bin2hex(json_encode(['c'=>$campaign,'v'=>$variant,'s'=>$channel,'x'=>hash_hmac('sha256',$context,$this->secret),'n'=>bin2hex(random_bytes(16)),'exp'=>$now+900],JSON_THROW_ON_ERROR));
        return $body.'.'.hash_hmac('sha256',$body,$this->secret);
    }
    public function verify(string $token,string $channel,string $context,int $now): ?array
    {
        if(strlen($token)>2048||!preg_match('/^([a-f0-9]+)\.([a-f0-9]{64})$/D',$token,$m)||strlen($m[1])%2!==0)return null;
        if(!hash_equals(hash_hmac('sha256',$m[1],$this->secret),$m[2]))return null;
        $data=json_decode(hex2bin($m[1]),true);
        if(!is_array($data)||($data['s']??null)!==$channel||($data['x']??null)!==hash_hmac('sha256',$context,$this->secret)||($data['exp']??0)<=$now)return null;
        return $data;
    }
}
