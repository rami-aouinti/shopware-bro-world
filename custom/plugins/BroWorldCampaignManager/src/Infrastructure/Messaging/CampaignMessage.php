<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\Messaging;
use Shopware\Core\Framework\MessageQueue\AsyncMessageInterface;
final class CampaignMessage implements AsyncMessageInterface
{
    public function __construct(public readonly string $id, public readonly string $campaignId, public readonly string $type, public readonly array $payload) {}
}
