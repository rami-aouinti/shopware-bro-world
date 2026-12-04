<?php declare(strict_types=1);
namespace BroWorldErpConnector\Subscriber;

use BroWorldErpConnector\Repository\OrderExportQueue;
use Doctrine\DBAL\Connection;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\InsertCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Validation\PostWriteValidationEvent;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final readonly class TransactionalOrderSubscriber implements EventSubscriberInterface
{
    public function __construct(private OrderExportQueue $queue, private Connection $connection) {}

    public static function getSubscribedEvents(): array
    {
        return [PostWriteValidationEvent::class => ['capture', -100]];
    }

    public function capture(PostWriteValidationEvent $event): void
    {
        if ($event->getContext()->getVersionId() !== Defaults::LIVE_VERSION) {
            return;
        }
        foreach ($event->getCommands() as $command) {
            if (!$command instanceof InsertCommand || $command->getEntityName() !== 'order' || !$command->isValid() || $command->isFailed()) {
                continue;
            }
            $pk = $command->getPrimaryKey();
            if (($pk['version_id'] ?? null) !== Uuid::fromHexToBytes(Defaults::LIVE_VERSION)) {
                continue;
            }
            $id = $command->getDecodedPrimaryKey()['id'] ?? null;
            if (!is_string($id) || !Uuid::isValid($id) || !$this->connection->isTransactionActive()) {
                throw new \LogicException('ERP order capture requires an active DAL transaction and a valid order ID.');
            }
            // Deliberately do not swallow errors: the native order write must roll back if capture fails.
            $this->queue->enqueue($id);
        }
    }
}
