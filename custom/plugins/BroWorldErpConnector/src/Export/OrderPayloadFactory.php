<?php declare(strict_types=1);
namespace BroWorldErpConnector\Export;

use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
final readonly class OrderPayloadFactory {
    public function __construct(private EntityRepository $orders) {}
    public function build(string $id): array {
        $criteria=(new Criteria([$id]))->addAssociation('lineItems')->addAssociation('currency');
        $order=$this->orders->search($criteria,Context::createDefaultContext())->first();
        if (!$order instanceof OrderEntity || !$order->getCurrency() || !$order->getLineItems()) { throw new \DomainException('Order missing'); }
        $items=[];
        foreach ($order->getLineItems() as $item) {
            $items[]=['id'=>$item->getId(),'type'=>$item->getType(),'sku'=>$item->getPayloadValue('productNumber'),'quantity'=>$item->getQuantity(),'total'=>$item->getTotalPrice(),'unitPrice'=>$item->getUnitPrice(),'parentId'=>$item->getParentId()];
        }
        usort($items,static fn(array $a,array $b):int=>strcmp($a['id'],$b['id']));
        return ['orderId'=>$id,'orderNumber'=>$order->getOrderNumber(),'currency'=>$order->getCurrency()->getIsoCode(),'total'=>$order->getAmountTotal(),'shipping'=>$order->getShippingTotal(),'items'=>$items];
    }
}
