<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\Delivery;
use BroWorldCampaignManager\Domain\Delivery\Quota;
final class RedisQuota implements Quota
{
    public function __construct(private readonly \Redis $redis,private readonly string $secret){}
    public function reserve(string $scope,string $subject,int $limit,\DateTimeImmutable $expires): bool
    {
        if($limit<=0)return true;
        $key='bw:campaign:quota:'.hash_hmac('sha256',$scope."\0".$subject."\0".$expires->getTimestamp(),$this->secret);
        $script=<<<'LUA'
local current=tonumber(redis.call('GET',KEYS[1]) or '0')
if current>=tonumber(ARGV[1]) then return 0 end
redis.call('INCR',KEYS[1])
redis.call('EXPIREAT',KEYS[1],tonumber(ARGV[2]))
return 1
LUA;
        return $this->redis->eval($script,[$key,$limit,$expires->getTimestamp()],1)===1;
    }
}
