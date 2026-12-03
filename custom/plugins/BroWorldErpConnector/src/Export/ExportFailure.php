<?php declare(strict_types=1);
namespace BroWorldErpConnector\Export;

final class ExportFailure extends \RuntimeException {
    public function __construct(public readonly int $httpStatus) { parent::__construct('ERP export HTTP status '.$httpStatus); }
}
