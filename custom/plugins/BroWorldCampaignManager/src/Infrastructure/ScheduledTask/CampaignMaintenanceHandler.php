<?php declare(strict_types=1);

namespace BroWorldCampaignManager\Infrastructure\ScheduledTask;
use BroWorldCampaignManager\Application\LifecycleReconciler;
use BroWorldCampaignManager\Infrastructure\Messaging\Outbox;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Psr\Log\LoggerInterface;
final class CampaignMaintenanceHandler extends ScheduledTaskHandler
{
    public function __construct(EntityRepository $repository,LoggerInterface $logger,private readonly LifecycleReconciler $reconciler,private readonly Outbox $outbox,private readonly \Doctrine\DBAL\Connection $db){parent::__construct($repository,$logger);}
    public function run(): void { $this->reconciler->reconcile(); $this->outbox->publish(); $this->db->executeStatement('DELETE FROM bw_campaign_quota WHERE expires_at < UTC_TIMESTAMP() LIMIT 10000'); }
}
