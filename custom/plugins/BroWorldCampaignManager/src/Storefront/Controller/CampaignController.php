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
use BroWorldCampaignManager\Infrastructure\Consent\AnalyticsConsent;
use BroWorldCampaignManager\Domain\Delivery\Quota;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Attribute\Route;
#[Route(defaults: ['_routeScope'=>['storefront']])]
final class CampaignController extends StorefrontController
{
    public function __construct(private readonly CampaignSelector $selector,private readonly TrackingToken $tokens,private readonly TrackingIngest $tracking,private readonly ClockInterface $clock,private readonly AnalyticsConsent $consent,private readonly Quota $quota,private readonly LoggerInterface $logger) {}
    #[Route(path:'/bw/campaign/{placement}',name:'frontend.bw.campaign',methods:['GET'],defaults:['_httpCache'=>false,'XmlHttpRequest'=>true])]
    public function campaign(string $placement,SalesChannelContext $context,Request $request): JsonResponse
    {
        $allowed=$this->consent->allows($request);
        $data=$this->selector->select($placement,$context,$allowed);
        if($data!==null){
            if($allowed)$data['trackingToken']=$this->tokens->issue($data['campaignId'],$data['variant']['key'],$context->getSalesChannelId(),$context->getToken(),$this->clock->now()->getTimestamp());
            unset($data['campaignId']);
        }
        $response = new JsonResponse($data);
        $response->headers->set('Cache-Control','private, no-store');
        return $response;
    }
    #[Route(path:'/bw/campaign-track',name:'frontend.bw.campaign.track',methods:['POST'],defaults:['_httpCache'=>false,'XmlHttpRequest'=>true])]
    public function track(Request $request,SalesChannelContext $context): JsonResponse
    {
        // The native optional statistical cookie is checked again for every event.
        $response=new JsonResponse(null,403);
        if($this->consent->allows($request) && $request->headers->get('X-Requested-With')==='XMLHttpRequest' && str_starts_with((string)$request->headers->get('Content-Type'),'application/json') && strlen($request->getContent())<=4096){
            $data=json_decode($request->getContent(),true);
            if(is_array($data)&&is_string($data['token']??null)&&is_string($data['type']??null)){
                try{
                    $now=$this->clock->now()->setTimezone(new \DateTimeZone('UTC'));
                    $expires=$now->setTime((int)$now->format('H'),(int)$now->format('i'),0)->modify('+1 minute');
                    $subject=$context->getToken();
                    if(!$this->quota->reserve('tracking:'.$context->getSalesChannelId(),$subject,60,$expires)){
                        $response=new JsonResponse(null,429);
                    }else{
                        $response=new JsonResponse(null,$this->tracking->ingest($data['token'],$data['type'],$context)?202:400);
                    }
                }catch(\Throwable $error){
                    $this->logger->warning('Campaign tracking unavailable',['exception'=>$error::class]);
                    $response=new JsonResponse(null,503);
                }
            }
        }
        $response->headers->set('Cache-Control','private, no-store');
        return $response;
    }
}
