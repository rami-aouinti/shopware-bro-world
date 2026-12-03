<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\DAL;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
/** @extends EntityCollection<CampaignEntity> */
final class CampaignCollection extends EntityCollection
{
    protected function getExpectedClass(): string { return CampaignEntity::class; }
}
