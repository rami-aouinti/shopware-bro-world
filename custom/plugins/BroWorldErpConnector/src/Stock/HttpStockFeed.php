<?php declare(strict_types=1);
namespace BroWorldErpConnector\Stock;

use BroWorldErpConnector\Export\FailureClassifier;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

final readonly class HttpStockFeed implements StockFeed
{
    public function __construct(private HttpClientInterface $http, private ?string $baseUrl, private ?string $token, private StockFeedDecoder $decoder, private FailureClassifier $classifier) {}
    public function fetch(): array
    {
        if (!$this->baseUrl || !$this->token) {
            throw new UnrecoverableMessageHandlingException('ERP stock feed not configured.');
        }
        try {
            $response = $this->http->request('GET', rtrim($this->baseUrl, '/').'/stocks', [
                'auth_bearer'=>$this->token, 'timeout'=>5, 'max_duration'=>10, 'max_redirects'=>0,
            ]);
            $status = $response->getStatusCode();
            if ($status !== 200) {
                if ($this->classifier->retryable($status)) { throw new \RuntimeException('ERP stock feed HTTP '.$status); }
                throw new UnrecoverableMessageHandlingException('ERP stock feed HTTP '.$status);
            }
            try { return $this->decoder->decode($response->toArray(false)); }
            catch (\InvalidArgumentException|\Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface $e) {
                throw new UnrecoverableMessageHandlingException('Invalid ERP stock feed.');
            }
        } catch (TransportExceptionInterface $e) {
            throw new \RuntimeException('ERP stock feed transport failure.');
        }
    }
}
