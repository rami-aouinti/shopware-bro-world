<?php declare(strict_types=1);

namespace BroWorldErpConnector\Stock;

enum SyncOutcome: string
{
    case Applied = 'applied';
    case Duplicate = 'duplicate';
    case Stale = 'stale';
    case Conflict = 'conflict';
    case UnknownSku = 'unknown_sku';

    public function isSuccessful(): bool
    {
        return match ($this) {
            self::Applied, self::Duplicate, self::Stale => true,
            self::Conflict, self::UnknownSku => false,
        };
    }
}
