<?php declare(strict_types=1);
namespace BroWorldErpConnector\Repository;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use BroWorldErpConnector\Core\Content\OrderExport\OrderExportEntity;
final readonly class OrderExportQueue {
    public function __construct(private Connection $db, private EntityRepository $repository) {}
    public function enqueue(string $orderId): void {
        if (!Uuid::isValid($orderId)) { throw new \InvalidArgumentException('Invalid order ID'); }
        $this->db->executeStatement("INSERT INTO bw_erp_order_export (id,order_id,status,attempts,available_at,created_at)
            VALUES (UNHEX(?),UNHEX(?),'pending',0,UTC_TIMESTAMP(3),UTC_TIMESTAMP(3))
            ON DUPLICATE KEY UPDATE id=id",[Uuid::randomHex(),$orderId]);
    }
    public function reconcile(): void {
        // Recover orders created since activation, including Admin API orders; no historical mass export.
        $this->db->executeStatement("INSERT IGNORE INTO bw_erp_order_export (id,order_id,status,attempts,available_at,created_at)
            SELECT UNHEX(LEFT(SHA2(CONCAT('bw-order:',HEX(o.id)),256),32)),o.id,'pending',0,UTC_TIMESTAMP(3),UTC_TIMESTAMP(3)
            FROM `order` o CROSS JOIN bw_erp_export_cursor c
            LEFT JOIN bw_erp_order_export e ON e.order_id=o.id
            WHERE c.id=1 AND o.version_id=UNHEX(?) AND o.created_at>=c.since_at AND e.id IS NULL
            ORDER BY o.created_at,o.id LIMIT 200",[\Shopware\Core\Defaults::LIVE_VERSION]);
    }
    public function due(): array {
        return $this->db->fetchFirstColumn("SELECT LOWER(HEX(id)) FROM bw_erp_order_export
            WHERE status='pending' AND available_at<=UTC_TIMESTAMP(3)
            ORDER BY available_at,id LIMIT 100");
    }

    /** The Doctrine sender and this transaction must use the same default DBAL connection. */
    public function publish(string $id, callable $send): bool {
        return $this->db->transactional(function () use ($id,$send): bool {
            $n=$this->db->executeStatement("UPDATE bw_erp_order_export SET status='queued',updated_at=UTC_TIMESTAMP(3)
                WHERE id=UNHEX(?) AND status='pending' AND available_at<=UTC_TIMESTAMP(3)",[$id]);
            if (!$n) { return false; }
            $send();
            return true;
        });
    }

    public function claim(string $id,string $token): ?OrderExportEntity {
        $n=$this->db->executeStatement("UPDATE bw_erp_order_export SET status='processing',attempts=attempts+1,lease_token=?,available_at=DATE_ADD(UTC_TIMESTAMP(3),INTERVAL 120 SECOND),updated_at=UTC_TIMESTAMP(3)
            WHERE id=UNHEX(?) AND (status IN ('queued','retrying','failed') OR (status='processing' AND available_at<=UTC_TIMESTAMP(3)))",[$token,$id]);
        if (!$n) {
            $status=$this->db->fetchOne("SELECT status FROM bw_erp_order_export WHERE id=UNHEX(?)",[$id]);
            if ($status==='processing') { throw new \RuntimeException('ERP export lease busy'); }
            return null;
        }
        $row=$this->repository->search(new Criteria([$id]),Context::createDefaultContext())->first();
        return $row instanceof OrderExportEntity ? $row : throw new \RuntimeException('Export record missing');
    }
    public function freeze(string $id,string $token,array $payload): bool {
        return $this->db->executeStatement("UPDATE bw_erp_order_export SET payload=?,updated_at=UTC_TIMESTAMP(3) WHERE id=UNHEX(?) AND lease_token=? AND status='processing' AND available_at>UTC_TIMESTAMP(3)",[json_encode($payload,JSON_THROW_ON_ERROR),$id,$token])===1;
    }
    public function finish(string $id,string $token,string $status,?string $error): void {
        $n=$this->db->executeStatement("UPDATE bw_erp_order_export SET status=?,last_error=?,lease_token=NULL,available_at=UTC_TIMESTAMP(3),updated_at=UTC_TIMESTAMP(3)
            WHERE id=UNHEX(?) AND lease_token=? AND status='processing'",[$status,$error,$id,$token]);
        if (!$n) { throw new \RuntimeException('ERP export lease lost'); }
    }
    public function markFailed(string $id): void {
        $this->db->executeStatement("UPDATE bw_erp_order_export SET status='failed',updated_at=UTC_TIMESTAMP(3)
            WHERE id=UNHEX(?) AND status IN ('queued','retrying')",[$id]);
    }
    // Only for legacy failed rows without a failure transport message. Do not mix with native retry.
    public function retryLegacy(string $id): bool {
        return $this->db->executeStatement("UPDATE bw_erp_order_export SET status='pending',available_at=UTC_TIMESTAMP(3),updated_at=UTC_TIMESTAMP(3)
            WHERE id=UNHEX(?) AND status='legacy_failed'",[$id])===1;
    }
}
