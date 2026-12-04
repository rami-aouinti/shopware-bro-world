<?php declare(strict_types=1);
namespace BroWorldErpConnector\Stock;

interface StockFeed
{
    /** @return list<StockSnapshot> */
    public function fetch(): array;
}
