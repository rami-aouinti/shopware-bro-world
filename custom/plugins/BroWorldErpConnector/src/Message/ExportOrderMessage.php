<?php declare(strict_types=1);
namespace BroWorldErpConnector\Message;

final readonly class ExportOrderMessage {
    public function __construct(public string $exportId) {}
}
