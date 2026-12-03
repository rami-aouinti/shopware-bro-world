<?php declare(strict_types=1);

namespace BroWorldErpConnector\Stock;

final class RevisionPolicy
{
    public function decide(StockSnapshot $snapshot, int $currentRevision, int $currentQuantity): SyncOutcome
    {
        if ($snapshot->version < $currentRevision) {
            return SyncOutcome::Stale;
        }
        if ($snapshot->version === $currentRevision) {
            return $snapshot->quantity === $currentQuantity ? SyncOutcome::Duplicate : SyncOutcome::Conflict;
        }
        return SyncOutcome::Applied;
    }
}
