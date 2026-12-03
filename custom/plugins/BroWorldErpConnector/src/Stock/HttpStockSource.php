<?php
declare(strict_types=1);
namespace BroWorldErpConnector\Stock;

use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class HttpStockSource implements StockSource
{
    public function __construct(private HttpClientInterface $http, private ?string $baseUrl, private ?string $token) {}

    public function fetch(string $sku, int $demoQuantity, int $demoVersion): StockSnapshot
    {
        if ($this->baseUrl === null || trim($this->baseUrl) === '' || $this->token === null || trim($this->token) === '') {
            throw new \LogicException('ERP configuration missing: set BW_ERP_BASE_URL and BW_ERP_TOKEN.');
        }

        $response = $this->http->request('GET', rtrim($this->baseUrl, '/').'/stock', [
            'auth_bearer' => $this->token,
            'query' => ['sku'=>$sku,'quantity'=>$demoQuantity,'version'=>$demoVersion],
            'timeout' => 5,
            'max_duration' => 10,
            'max_redirects' => 0,
        ]);
        $snapshot = StockSnapshot::fromArray($response->toArray());
        if ($snapshot->sku !== $sku) {
            throw new \UnexpectedValueException('ERP returned a different SKU.');
        }
        return $snapshot;
    }
}
