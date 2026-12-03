<?php declare(strict_types=1);
namespace BroWorldErpConnector\Export;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
final readonly class HttpOrderGateway implements OrderGateway {
    public function __construct(private HttpClientInterface $http,private ?string $baseUrl,private ?string $token) {}
    public function send(string $key,array $payload): void {
        if (!$this->baseUrl || !$this->token) { throw new ExportFailure(401); }
        try {
            $r=$this->http->request('POST',rtrim($this->baseUrl,'/').'/orders',[
                'auth_bearer'=>$this->token,'headers'=>['Idempotency-Key'=>$key],
                'json'=>$payload,'timeout'=>5,'max_duration'=>10,'max_redirects'=>0]);
            $status=$r->getStatusCode();
            if ($status<200 || $status>=300) { throw new ExportFailure($status); }
            $data=$r->toArray(false);
            if (($data['orderId']??null)!==$payload['orderId']) { throw new ExportFailure(502); }
        } catch (TransportExceptionInterface $e) { throw new ExportFailure(0); }
    }
}
