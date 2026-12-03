<?php declare(strict_types=1);
namespace BroWorldErpConnector\Message;

use Shopware\Core\Framework\MessageQueue\AsyncMessageInterface;
final readonly class ExportOrderMessage implements AsyncMessageInterface {
    public function __construct(public string $exportId) {}
}
