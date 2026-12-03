<?php
declare(strict_types=1);
namespace BroWorldErpConnector\Stock;

final readonly class StockSnapshot
{
    public function __construct(public string $sku, public int $quantity, public int $version)
    {
        if (!preg_match('/^[A-Za-z0-9._-]{1,64}$/D', $sku) || $quantity < 0 || $quantity > 1000000 || $version < 1 || $version > 2147483647) {
            throw new \InvalidArgumentException('Invalid ERP stock snapshot.');
        }
    }

    public static function fromArray(array $data): self
    {
        if (!is_string($data['sku'] ?? null) || !is_int($data['quantity'] ?? null) || !is_int($data['version'] ?? null)) {
            throw new \InvalidArgumentException('Invalid ERP response schema.');
        }
        return new self($data['sku'], $data['quantity'], $data['version']);
    }
}
