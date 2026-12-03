<?php declare(strict_types=1);

namespace BroWorldErpConnector\Repository;

use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

final readonly class ProductStockRepository
{
    public function __construct(private EntityRepository $repository) {}

    public function findExactId(string $sku, Context $context): ?string
    {
        $criteria = (new Criteria())->addFilter(new EqualsFilter('productNumber', $sku))->setLimit(2);
        $products = $this->repository->search($criteria, $context)->getEntities();
        if ($products->count() !== 1) {
            return null;
        }
        $product = $products->first();
        // Shopware's product-number collation may be case insensitive; never lock aliases separately.
        return $product instanceof ProductEntity && $product->getProductNumber() === $sku ? $product->getId() : null;
    }

    public function updateStock(string $id, int $quantity, Context $context): void
    {
        $this->repository->update([['id'=>$id, 'stock'=>$quantity]], $context);
    }
}
