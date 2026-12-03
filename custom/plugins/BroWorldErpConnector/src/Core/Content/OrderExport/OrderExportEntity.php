<?php declare(strict_types=1);
namespace BroWorldErpConnector\Core\Content\OrderExport;

use Shopware\Core\Framework\DataAbstractionLayer\{Entity,EntityIdTrait};
final class OrderExportEntity extends Entity {
    use EntityIdTrait;
    protected string $orderId;
    protected string $status;
    protected int $attempts;
    protected \DateTimeInterface $availableAt;
    protected ?string $lastError = null;
    protected ?string $leaseToken = null;
    protected ?array $payload = null;
    public function getOrderId(): string { return $this->orderId; }
    public function getStatus(): string { return $this->status; }
    public function getAttempts(): int { return $this->attempts; }
    public function getAvailableAt(): \DateTimeInterface { return $this->availableAt; }
    public function getLastError(): ?string { return $this->lastError; }
    public function getPayload(): ?array { return $this->payload; }
}
