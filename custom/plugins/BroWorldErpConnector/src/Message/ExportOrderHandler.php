<?php declare(strict_types=1);
namespace BroWorldErpConnector\Message;

use BroWorldErpConnector\Repository\OrderExportQueue;
use BroWorldErpConnector\Export\{OrderPayloadFactory,OrderGateway,RetryPolicy,ExportFailure};
use Shopware\Core\Framework\Uuid\Uuid;
use Psr\Log\LoggerInterface;
final readonly class ExportOrderHandler {
    public function __construct(private OrderExportQueue $queue,private OrderPayloadFactory $factory,private OrderGateway $gateway,private RetryPolicy $policy,private LoggerInterface $logger) {}
    public function __invoke(ExportOrderMessage $message): void {
        $id=$message->exportId; $token=Uuid::randomHex();
        $row=$this->queue->claim($id,$token);
        if (!$row) { return; }
        try {
            $payload=$row->getPayload();
            if ($payload===null) {
                $payload=$this->factory->build($row->getOrderId());
                if (!$this->queue->freeze($id,$token,$payload)) { return; }
            }
            $this->gateway->send('shopware-order-'.$row->getOrderId(),$payload);
        } catch (ExportFailure $e) {
            $retry=$row->getAttempts()<RetryPolicy::MAX_ATTEMPTS && $this->policy->retryable($e->httpStatus);
            $this->queue->finish($id,$token,$retry?'pending':'failed','http_'.$e->httpStatus,$retry?$this->policy->delay($row->getAttempts()):0);
            return;
        } catch (\DomainException $e) {
            $this->queue->finish($id,$token,'failed','invalid_order'); return;
        } catch (\Throwable $e) {
            $this->logger->error('ERP export unexpected failure',['exportId'=>$id,'exceptionClass'=>get_class($e)]);
            $retry=$row->getAttempts()<RetryPolicy::MAX_ATTEMPTS;
            $this->queue->finish($id,$token,$retry?'pending':'failed','unexpected',$retry?$this->policy->delay($row->getAttempts()):0);
            return;
        }
        $this->queue->finish($id,$token,'exported',null);
    }
}
