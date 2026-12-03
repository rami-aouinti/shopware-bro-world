<?php declare(strict_types=1);
namespace BroWorldErpConnector\Message;
use BroWorldErpConnector\Repository\OrderExportQueue;
use BroWorldErpConnector\Export\{OrderPayloadFactory,OrderGateway,ExportFailure,FailureClassifier};
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

final readonly class ExportOrderHandler {
    public function __construct(private OrderExportQueue $queue,private OrderPayloadFactory $factory,private OrderGateway $gateway,private FailureClassifier $classifier) {}
    public function __invoke(ExportOrderMessage $message): void {
        $id=$message->exportId; $token=Uuid::randomHex();
        $row=$this->queue->claim($id,$token);
        if (!$row) { return; }
        try {
            $payload=$row->getPayload();
            if ($payload===null) {
                $payload=$this->factory->build($row->getOrderId());
                if (!$this->queue->freeze($id,$token,$payload)) { throw new \RuntimeException('ERP export lease lost'); }
            }
            $this->gateway->send('shopware-order-'.$row->getOrderId(),$payload);
        } catch (ExportFailure $e) {
            $this->queue->finish($id,$token,'retrying','http_'.$e->httpStatus);
            if (!$this->classifier->retryable($e->httpStatus)) {
                throw new UnrecoverableMessageHandlingException('Permanent ERP HTTP error '.$e->httpStatus,0,$e);
            }
            throw $e;
        } catch (\DomainException $e) {
            $this->queue->finish($id,$token,'retrying','invalid_order');
            throw new UnrecoverableMessageHandlingException('Invalid order',0,$e);
        } catch (\Throwable $e) {
            $this->queue->finish($id,$token,'retrying','unexpected');
            throw new \RuntimeException('ERP export failed: '.get_class($e));
        }
        $this->queue->finish($id,$token,'exported',null);
    }
}
