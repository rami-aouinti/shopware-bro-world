<?php
declare(strict_types=1);
namespace BroWorldErpConnector\Stock;

interface StockSource
{
    public function fetch(string $sku, int $demoQuantity, int $demoVersion): StockSnapshot;
}
