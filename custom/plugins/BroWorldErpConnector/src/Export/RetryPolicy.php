<?php declare(strict_types=1);
namespace BroWorldErpConnector\Export;

final class RetryPolicy {
    public const MAX_ATTEMPTS = 5;
    public function delay(int $attempt): int { return min(900, 30 * (2 ** max(0,min(5,$attempt-1)))); }
    public function retryable(int $status): bool { return $status === 0 || $status === 408 || $status === 429 || $status >= 500; }
}
