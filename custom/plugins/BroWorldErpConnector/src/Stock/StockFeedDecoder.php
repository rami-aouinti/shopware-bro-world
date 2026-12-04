<?php declare(strict_types=1);
namespace BroWorldErpConnector\Stock;

final class StockFeedDecoder
{
    /** @return list<StockSnapshot> */
    public function decode(array $data): array
    {
        $items = $data['items'] ?? null;
        if (!is_array($items) || !array_is_list($items) || count($items) > 100) {
            throw new \InvalidArgumentException('Invalid stock feed envelope.');
        }
        $result = [];
        $seen = [];
        foreach ($items as $item) {
            if (!is_array($item)) { throw new \InvalidArgumentException('Invalid stock feed item.'); }
            $snapshot = StockSnapshot::fromArray($item);
            if (isset($seen[$snapshot->sku])) { throw new \InvalidArgumentException('Duplicate stock feed SKU.'); }
            $seen[$snapshot->sku] = true;
            $result[] = $snapshot;
        }
        return $result;
    }
}
