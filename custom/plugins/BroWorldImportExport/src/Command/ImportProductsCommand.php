<?php declare(strict_types=1);

namespace BroWorldImportExport\Command;

use Shopware\Core\Content\Media\File\FileSaver;
use Shopware\Core\Content\Media\File\MediaFile;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

final class ImportProductsCommand extends Command
{
    public function __construct(
        private readonly EntityRepository $products,
        private readonly EntityRepository $categories,
        private readonly EntityRepository $manufacturers,
        private readonly EntityRepository $media,
        private readonly EntityRepository $salesChannels,
        private readonly EntityRepository $taxes,
        private readonly FileSaver $fileSaver,
    ) {
        parent::__construct('bw:import:products');
    }

    protected function configure(): void
    {
        $this->setDescription('Import demo products from DummyJSON (existing SKUs are skipped)')
            ->addArgument('provider', InputArgument::REQUIRED)
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum products', '200')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Preview without writes');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($input->getArgument('provider') !== 'dummyjson') {
            $output->writeln('<error>Only dummyjson is supported.</error>');
            return self::INVALID;
        }
        $limit = filter_var($input->getOption('limit'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
        if ($limit === false) {
            $output->writeln('<error>Limit must be between 1 and 500.</error>');
            return self::INVALID;
        }
        $context = Context::createDefaultContext();
        $channel = $this->salesChannels->search(new Criteria(['01994d5e4c0e73149ff3b38828de5312']), $context)->first();
        if (!$channel || !$channel->getNavigationCategoryId()) {
            throw new \RuntimeException('Configured BroWorld storefront not found.');
        }
        $currency = $channel->getCurrencyId();
        $taxId = $this->taxes->searchIds((new Criteria())->addFilter(new EqualsFilter('taxRate', 19))->setLimit(1), $context)->firstId();
        if (!$taxId) {
            throw new \RuntimeException('Configure a 19% demo tax before importing.');
        }
        $feed = json_decode($this->download('https://dummyjson.com/products?limit='.$limit, 'dummyjson.com', 8_000_000), true, 512, JSON_THROW_ON_ERROR);
        if (!isset($feed['products']) || !is_array($feed['products'])) {
            throw new \RuntimeException('Invalid DummyJSON response.');
        }
        $created = $skipped = $failed = 0;
        foreach (array_slice($feed['products'], 0, $limit) as $row) {
            try {
                if (!is_int($row['id'] ?? null) || $row['id'] <= 0 || !is_string($row['title'] ?? null) || trim($row['title']) === '' || !is_numeric($row['price'] ?? null) || $row['price'] <= 0 || $row['price'] > 1000000) {
                    throw new \RuntimeException('Invalid product data.');
                }
                $sku = 'DUMMYJSON-'.$row['id'];
                if ($this->products->searchIds((new Criteria())->addFilter(new EqualsFilter('productNumber', $sku))->setLimit(1), $context)->firstId()) {
                    ++$skipped;
                    continue;
                }
                if ($input->getOption('dry-run')) {
                    $output->writeln('Would import '.$sku);
                    ++$created;
                    continue;
                }
                $id = $this->id('product:'.$sku);
                $category = trim((string) ($row['category'] ?? 'Other')) ?: 'Other';
                $root = $this->id('category:root');
                $categoryId = $this->id('category:'.$category);
                $this->categories->upsert([
                    ['id'=>$root, 'name'=>'DummyJSON Demo', 'parentId'=>$channel->getNavigationCategoryId(), 'active'=>true],
                    ['id'=>$categoryId, 'name'=>ucwords(str_replace('-', ' ', $category)), 'parentId'=>$root, 'active'=>true],
                ], $context);
                $gross = round((float) $row['price'], 2);
                $data = [
                    'id'=>$id, 'productNumber'=>$sku, 'name'=>$row['title'],
                    'description'=>htmlspecialchars((string) ($row['description'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                    'stock'=>max(0, min(1000000, (int) ($row['stock'] ?? 0))),
                    'active'=>true, 'taxId'=>$taxId,
                    'price'=>[['currencyId'=>$currency, 'gross'=>$gross, 'net'=>round($gross/1.19, 2), 'linked'=>true]],
                    'categories'=>[['id'=>$categoryId]],
                    'visibilities'=>[['id'=>$this->id('visibility:'.$sku), 'salesChannelId'=>$channel->getId(), 'visibility'=>30]],
                ];
                $brand = trim((string) ($row['brand'] ?? ''));
                if ($brand !== '') {
                    $manufacturerId = $this->id('manufacturer:'.$brand);
                    $this->manufacturers->upsert([['id'=>$manufacturerId, 'name'=>$brand]], $context);
                    $data['manufacturerId'] = $manufacturerId;
                }
                if (is_string($row['thumbnail'] ?? null) && $row['thumbnail'] !== '') {
                    $mediaId = $this->importCover($sku, $row['thumbnail'], $context);
                    $coverId = $this->id('cover:'.$sku);
                    $data['media'] = [['id'=>$coverId, 'mediaId'=>$mediaId, 'position'=>0]];
                    $data['coverId'] = $coverId;
                }
                $this->products->upsert([$data], $context);
                ++$created;
                $output->writeln('Imported '.$sku);
            } catch (\Throwable $e) {
                ++$failed;
                $output->writeln('Import failed for ID '.(int) ($row['id'] ?? 0).': '.get_class($e).' '.$e->getMessage(), OutputInterface::OUTPUT_RAW);
            }
        }
        $output->writeln(sprintf('Created/planned: %d | Skipped: %d | Failed: %d', $created, $skipped, $failed));
        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function id(string $key): string
    {
        return Uuid::fromStringToHex('broworld:dummyjson:'.$key);
    }

    private function importCover(string $sku, string $url, Context $context): string
    {
        $bytes = $this->download($url, 'cdn.dummyjson.com', 5_000_000);
        $info = @getimagesizefromstring($bytes);
        $ext = match ($info['mime'] ?? '') {
            'image/png'=>'png', 'image/jpeg'=>'jpg', 'image/webp'=>'webp',
            default=>throw new \RuntimeException('Unsupported image format.'),
        };
        if ($info[0] > 4096 || $info[1] > 4096) {
            throw new \RuntimeException('Image too large.');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'bw-import-');
        if ($tmp === false) {
            throw new \RuntimeException('Cannot create temporary file.');
        }
        try {
            if (file_put_contents($tmp, $bytes) !== strlen($bytes)) {
                throw new \RuntimeException('Cannot write temporary image.');
            }
            $id = $this->id('media:'.$sku);
            $this->media->upsert([['id'=>$id, 'private'=>false]], $context);
            $this->fileSaver->persistFileToMedia(new MediaFile($tmp, $info['mime'], $ext, strlen($bytes)), strtolower($sku), $id, $context);
            return $id;
        } finally {
            unlink($tmp);
        }
    }

    private function download(string $url, string $host, int $maxBytes): string
    {
        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') !== 'https' || ($parts['host'] ?? '') !== $host || isset($parts['user'], $parts['pass']) || isset($parts['port'])) {
            throw new \RuntimeException('Unsupported feed URL.');
        }
        $ctx = stream_context_create(['http'=>['timeout'=>15, 'follow_location'=>0, 'max_redirects'=>0, 'user_agent'=>'BroWorldDemoImporter/1.0']]);
        $data = @file_get_contents($url, false, $ctx, 0, $maxBytes + 1);
        if ($data === false || strlen($data) > $maxBytes || !preg_match('~^HTTP/\\S+ 200(?: |$)~', $http_response_header[0] ?? '')) {
            throw new \RuntimeException('Feed download failed or exceeded size limit.');
        }
        return $data;
    }
}
