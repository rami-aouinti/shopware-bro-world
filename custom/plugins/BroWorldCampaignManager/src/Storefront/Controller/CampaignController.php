<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Storefront\Controller;
use BroWorldCampaignManager\Application\CampaignSelector;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use BroWorldCampaignManager\Domain\Tracking\TrackingToken;
use BroWorldCampaignManager\Application\TrackingIngest;
use Psr\Clock\ClockInterface;
use Symfony\Component\Routing\Attribute\Route;
#[Route(defaults: ['_routeScope'=>['storefront']])]
final class CampaignController extends StorefrontController
{
    public function __construct(private readonly CampaignSelector $selector,private readonly TrackingToken $tokens,private readonly TrackingIngest $tracking,private readonly ClockInterface $clock) {}
    #[Route(path:'/bw/campaign/{placement}',name:'frontend.bw.campaign',methods:['GET'],defaults:['_httpCache'=>false,'XmlHttpRequest'=>true])]
    public function campaign(string $placement,SalesChannelContext $context): JsonResponse
    {
        $data=$this->selector->select($placement,$context);
        if($data!==null){
            $data['trackingToken']=$this->tokens->issue($data['campaignId'],$data['variant']['key'],$context->getSalesChannelId(),$context->getToken(),$this->clock->now()->getTimestamp());
            unset($data['campaignId']);
        }
        $response = new JsonResponse($data);
        $response->headers->set('Cache-Control','private, no-store');
        return $response;
    }
    #[Route(path:'/bw/campaign-track',name:'frontend.bw.campaign.track',methods:['POST'],defaults:['_httpCache'=>false,'XmlHttpRequest'=>true])]
    public function track(Request $request,SalesChannelContext $context): JsonResponse
    {
        // Explicit opt-in is checked by the storefront integration; deny by default until CMP is connected.
        $response=new JsonResponse(null,403);
        if($request->attributes->getBoolean('_bw_campaign_analytics_consent') && strlen($request->getContent())<=4096){
            $data=json_decode($request->getContent(),true);
            if(is_array($data)&&is_string($data['token']??null)&&is_string($data['type']??null)){
                $response=new JsonResponse(null,$this->tracking->ingest($data['token'],$data['type'],$context)?202:400);
            }
        }
        $response->headers->set('Cache-Control','private, no-store');
        return $response;
    }
}
