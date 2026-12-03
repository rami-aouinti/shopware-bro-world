<?php declare(strict_types=1);
namespace BroWorldErpConnector\Export;
final class FailureClassifier {
    public function retryable(int $status): bool {
        return $status===0 || $status===408 || $status===429 || ($status>=500 && $status<=599);
    }
}
