<?php declare(strict_types=1);
namespace BroWorldErpConnector\Export;

interface OrderGateway { public function send(string $key,array $payload): void; }
