<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\Consent;
use Symfony\Component\HttpFoundation\Request;
final class AnalyticsConsent
{
    public function allows(Request $request):bool
    {
        return $request->cookies->get(CampaignCookieProvider::COOKIE)==='1';
    }
}
