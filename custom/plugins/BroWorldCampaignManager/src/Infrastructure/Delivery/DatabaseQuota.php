<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\Delivery;
use BroWorldCampaignManager\Domain\Delivery\Quota;
use Doctrine\DBAL\Connection;
final class DatabaseQuota implements Quota
{
    public function __construct(private readonly Connection $db,private readonly string $secret){}
    public function reserve(string $scope,string $subject,int $limit,\DateTimeImmutable $expires): bool
    {
        if($limit<=0)return true;
        $key=hash_hmac('sha256',$scope."\0".$subject."\0".$expires->getTimestamp(),$this->secret,true);
        return $this->db->transactional(function()use($key,$limit,$expires):bool{
            $this->db->executeStatement('INSERT INTO bw_campaign_quota(bucket,hits,expires_at) VALUES(?,0,?) ON DUPLICATE KEY UPDATE bucket=bucket',[$key,$expires->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s')],[\Doctrine\DBAL\ParameterType::BINARY,\Doctrine\DBAL\ParameterType::STRING]);
            return $this->db->executeStatement('UPDATE bw_campaign_quota SET hits=hits+1 WHERE bucket=? AND hits<?',[$key,$limit],[\Doctrine\DBAL\ParameterType::BINARY,\Doctrine\DBAL\ParameterType::INTEGER])===1;
        });
    }
}
