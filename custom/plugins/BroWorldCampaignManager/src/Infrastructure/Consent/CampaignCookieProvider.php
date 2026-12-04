<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\Consent;
use Shopware\Storefront\Framework\Cookie\CookieProviderInterface;
final class CampaignCookieProvider implements CookieProviderInterface
{
    public const COOKIE='bw-campaign-analytics';
    public function __construct(private readonly CookieProviderInterface $inner){}
    public function getCookieGroups():array
    {
        $groups=$this->inner->getCookieGroups();
        foreach($groups as &$group){
            if(($group['snippet_name']??null)==='cookie.groupStatistical'){
                $group['entries'][]=['cookie'=>self::COOKIE,'value'=>'1','expiration'=>'30','snippet_name'=>'bwCampaign.cookie.title','snippet_description'=>'bwCampaign.cookie.description'];
                return $groups;
            }
        }
        unset($group);
        $groups[]=['snippet_name'=>'cookie.groupStatistical','entries'=>[['cookie'=>self::COOKIE,'value'=>'1','expiration'=>'30','snippet_name'=>'bwCampaign.cookie.title','snippet_description'=>'bwCampaign.cookie.description']]];
        return $groups;
    }
}
