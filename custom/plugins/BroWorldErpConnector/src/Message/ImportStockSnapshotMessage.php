<?php declare(strict_types=1);
namespace BroWorldErpConnector\Message;

final readonly class ImportStockSnapshotMessage
{
    public function __construct(public string $sku, public int $quantity, public int $revision) {}
}
