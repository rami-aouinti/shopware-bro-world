<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Storefront\Controller;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
#[Route(defaults:['_routeScope'=>['api']])]
final class StatisticsController
{
    public function __construct(private readonly Connection $db){}
    #[Route(path:'/api/_action/bw-campaign/statistics',name:'api.action.bw_campaign.statistics',methods:['GET'],defaults:['_acl'=>['bw_campaign:read']])]
    public function statistics():JsonResponse
    {
        $rows=$this->db->fetchAllAssociative('SELECT LOWER(HEX(d.campaign_id)) campaignId,c.name,d.variant,SUM(d.impressions) impressions,SUM(d.clicks) clicks FROM bw_campaign_daily d INNER JOIN bw_campaign c ON c.id=d.campaign_id WHERE d.day>=UTC_DATE()-INTERVAL 29 DAY GROUP BY d.campaign_id,c.name,d.variant ORDER BY impressions DESC LIMIT 200');
        $response=new JsonResponse(['rows'=>$rows,'periodDays'=>30]);
        $response->headers->set('Cache-Control','private, no-store');
        return $response;
    }
}
