<?php

declare(strict_types=1);

namespace App\Plugins\PinguinoContentPlugin;

use App\Plugins\PinguinoContentPlugin\Domain\Topic;
use App\Plugins\PinguinoContentPlugin\Operations\ContentOperations;
use App\Plugins\PinguinoContentPlugin\Service\TopicService;
use Milpa\Attributes\PluginMetadata;
use Milpa\Command\CommandProvider;
use Milpa\Command\Operation;
use Milpa\Data\RepositoryFactory;
use Milpa\Interfaces\Di\DIContainerInterface;
use Milpa\Interfaces\Plugin\PluginInterface;
use Milpa\Runtime\Config;
use Milpa\Runtime\Kernel;

#[PluginMetadata(
    version: '0.1.0',
    author: 'elpinguinoconsombrero',
    site: 'https://instagram.com/elpinguinoconsombrero',
    name: 'PinguinoContentPlugin',
    type: 'Content',
)]
final class PinguinoContentPlugin implements PluginInterface, CommandProvider
{
    private ?TopicService $topics = null;

    public function __construct(private readonly DIContainerInterface $container)
    {
    }

    public function boot(): void
    {
        $root = $this->root();
        $config = $this->container->has(Config::class) ? $this->container->get(Config::class) : null;
        $storage = $config instanceof Config ? $config->get('storage') : null;
        if (!\is_array($storage)) {
            $storage = [
                'driver' => 'file',
                'path' => $root . '/storage/data/topics.json',
            ];
        }

        /** @var array<string, mixed> $storage */
        $repository = RepositoryFactory::fromConfig($storage, Topic::class);
        TopicService::migrateFromJsonIfEmpty($repository, $root . '/storage/data/topics.json');

        $this->topics = new TopicService($repository, $root);
        $this->container->registerService(TopicService::class, $this->topics);
    }

    public function install(): void
    {
    }

    public function uninstall(): void
    {
    }

    public function enable(): void
    {
    }

    public function disable(): void
    {
    }

    /**
     * @return list<Operation>
     */
    public function operations(): array
    {
        if ($this->topics === null) {
            $this->boot();
        }

        return (new ContentOperations($this->topics))->operations();
    }

    private function root(): string
    {
        $kernel = $this->container->has(Kernel::class) ? $this->container->get(Kernel::class) : null;

        return $kernel instanceof Kernel ? $kernel->root() : \dirname(__DIR__, 3);
    }
}
