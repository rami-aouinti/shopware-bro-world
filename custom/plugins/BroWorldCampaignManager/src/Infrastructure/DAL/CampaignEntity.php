<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\DAL;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\Checkout\Promotion\PromotionEntity;

final class CampaignEntity extends Entity
{
    use EntityIdTrait;
    protected string $name;
    protected string $placement;
    protected bool $active;
    protected int $priority;
    protected ?\DateTimeInterface $startsAt = null;
    protected ?\DateTimeInterface $endsAt = null;
    protected string $salesChannelId;
    protected ?string $customerGroupId = null;
    protected ?string $ruleId = null;
    protected ?string $promotionId = null;
    protected array $productIds = [];
    protected int $minimumStock;
    protected int $dailyCap = 0;
    public function getDailyCap(): int { return $this->dailyCap; }
    protected array $variants = [];
    protected ?PromotionEntity $promotion = null;
    public function getName(): string { return $this->name; }
    public function getPlacement(): string { return $this->placement; }
    public function isActive(): bool { return $this->active; }
    public function getPriority(): int { return $this->priority; }
    public function getStartsAt(): ?\DateTimeInterface { return $this->startsAt; }
    public function getEndsAt(): ?\DateTimeInterface { return $this->endsAt; }
    public function getSalesChannelId(): string { return $this->salesChannelId; }
    public function getCustomerGroupId(): ?string { return $this->customerGroupId; }
    public function getRuleId(): ?string { return $this->ruleId; }
    public function getPromotionId(): ?string { return $this->promotionId; }
    public function getProductIds(): array { return $this->productIds; }
    public function getMinimumStock(): int { return $this->minimumStock; }
    public function getVariants(): array { return $this->variants; }
    public function getPromotion(): ?PromotionEntity { return $this->promotion; }
}
