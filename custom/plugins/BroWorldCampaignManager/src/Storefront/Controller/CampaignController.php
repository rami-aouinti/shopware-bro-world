<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Storefront\Controller;
use BroWorldCampaignManager\Application\CampaignSelector;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
#[Route(defaults: ['_routeScope'=>['storefront']])]
final class CampaignController extends StorefrontController
{
    public function __construct(private readonly CampaignSelector $selector) {}
    #[Route(path:'/bw/campaign/{placement}',name:'frontend.bw.campaign',methods:['GET'],defaults:['_httpCache'=>false,'XmlHttpRequest'=>true])]
    public function campaign(string $placement,SalesChannelContext $context): JsonResponse
    {
        $response = new JsonResponse($this->selector->select($placement,$context));
        $response->headers->set('Cache-Control','private, no-store');
        return $response;
    }
}
