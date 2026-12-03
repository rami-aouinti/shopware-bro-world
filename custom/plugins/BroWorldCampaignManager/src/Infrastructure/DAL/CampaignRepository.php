<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\DAL;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\{EqualsFilter,RangeFilter,MultiFilter};
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
final class CampaignRepository
{
    public function __construct(private readonly EntityRepository $repository) {}
    public function candidates(string $placement, SalesChannelContext $context, \DateTimeInterface $now): iterable
    {
        $criteria = (new Criteria())->setLimit(25);
        $criteria->addFilter(new EqualsFilter('placement',$placement),new EqualsFilter('active',true),new EqualsFilter('salesChannelId',$context->getSalesChannelId()));
        $time = \DateTimeImmutable::createFromInterface($now)->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s.v');
        $criteria->addFilter(new MultiFilter(MultiFilter::CONNECTION_OR,[new EqualsFilter('startsAt',null),new RangeFilter('startsAt',[RangeFilter::LTE=>$time])]));
        $criteria->addFilter(new MultiFilter(MultiFilter::CONNECTION_OR,[new EqualsFilter('endsAt',null),new RangeFilter('endsAt',[RangeFilter::GT=>$time])]));
        $criteria->addSorting(new FieldSorting('priority',FieldSorting::DESCENDING),new FieldSorting('id'));
        $criteria->addAssociation('promotion.salesChannels');
        return $this->repository->search($criteria,$context->getContext())->getEntities();
    }
}
