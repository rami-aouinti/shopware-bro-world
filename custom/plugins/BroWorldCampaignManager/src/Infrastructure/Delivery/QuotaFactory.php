<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\Delivery;
use BroWorldCampaignManager\Domain\Delivery\Quota;
use Psr\Log\LoggerInterface;
final class QuotaFactory
{
    public function __construct(private readonly DatabaseQuota $database,private readonly LoggerInterface $logger,private readonly string $secret){}
    public function create(): Quota
    {
        $host=getenv('BW_CAMPAIGN_REDIS_HOST');
        if(!$host)return $this->database;
        // Never switch backends on failure: independent counters would violate the cap.
        try {
            $redis=new \Redis();
            if(!$redis->connect($host,(int)(getenv('BW_CAMPAIGN_REDIS_PORT')?:6379),0.3))throw new \RuntimeException('Redis connection failed');
            $password=getenv('BW_CAMPAIGN_REDIS_PASSWORD');
            if($password && !$redis->auth($password))throw new \RuntimeException('Redis authentication failed');
            return new RedisQuota($redis,$this->secret);
        }catch(\Throwable $error){
            $this->logger->warning('Campaign quota unavailable',['exception'=>$error::class]);
            return new class implements Quota {
                public function reserve(string $scope,string $subject,int $limit,\DateTimeImmutable $expires):bool{return $limit<=0;}
            };
        }
    }
}
