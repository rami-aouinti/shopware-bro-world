<?php declare(strict_types=1);
namespace BroWorldErpConnector;
use Shopware\Core\Framework\Plugin;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\Config\FileLocator;
class BroWorldErpConnector extends Plugin
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        // Shopware plugins register services during build; explicitly load extension configuration.
        (new YamlFileLoader($container,new FileLocator(__DIR__.'/Resources/config/packages')))->load('messenger.yaml');
    }
}
