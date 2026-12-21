<?php

declare(strict_types=1);

namespace App\Plugins\TelegramPlugin;

use App\Plugins\PinguinoContentPlugin\Domain\Topic;
use App\Plugins\PinguinoContentPlugin\Service\TopicService;
use App\Plugins\TelegramPlugin\Client\CurlTelegramClient;
use App\Plugins\TelegramPlugin\Client\OllamaContentAdvisor;
use App\Plugins\TelegramPlugin\Contract\ContentAdvisorInterface;
use App\Plugins\TelegramPlugin\Contract\ProductionDispatcherInterface;
use App\Plugins\TelegramPlugin\Contract\TelegramClientInterface;
use App\Plugins\TelegramPlugin\Controllers\TelegramWebhookController;
use App\Plugins\TelegramPlugin\Operations\TelegramOperations;
use App\Plugins\TelegramPlugin\Service\DetachedCliProductionDispatcher;
use App\Plugins\TelegramPlugin\Service\TelegramBotService;
use App\Plugins\TelegramPlugin\Service\TelegramConfig;
use Milpa\Attributes\PluginMetadata;
use Milpa\Command\CommandProvider;
use Milpa\Command\Operation;
use Milpa\Data\RepositoryFactory;
use Milpa\Http\HttpMethod;
use Milpa\Http\Routing\HandlerReference;
use Milpa\Http\Routing\Route;
use Milpa\Interfaces\Di\DIContainerInterface;
use Milpa\Interfaces\Plugin\PluginInterface;
use Milpa\Runtime\Config;
use Milpa\Runtime\Http\RouteProviderInterface;
use Milpa\Runtime\Kernel;

#[PluginMetadata(
    version: '0.1.0',
    author: 'elpinguinoconsombrero',
    site: 'https://instagram.com/elpinguinoconsombrero',
    name: 'TelegramPlugin',
    type: 'Mixed',
)]
final class TelegramPlugin implements PluginInterface, CommandProvider, RouteProviderInterface
{
    private ?TelegramBotService $bot = null;

    public function __construct(private readonly DIContainerInterface $container)
    {
    }

    public function boot(): void
    {
        $root = $this->root();
        $config = $this->container->has(Config::class) ? $this->container->get(Config::class) : null;
        $tgConfig = TelegramConfig::fromMilpaConfig($config instanceof Config ? $config : null, $root);

        $topics = $this->resolveTopicService($config instanceof Config ? $config : null, $root);

        $client = $this->container->has(TelegramClientInterface::class)
            ? $this->container->get(TelegramClientInterface::class)
            : new CurlTelegramClient($tgConfig->botToken, $tgConfig->apiBaseUrl);
        \assert($client instanceof TelegramClientInterface);

        $dispatcher = $this->container->has(ProductionDispatcherInterface::class)
            ? $this->container->get(ProductionDispatcherInterface::class)
            : new DetachedCliProductionDispatcher($root);
        \assert($dispatcher instanceof ProductionDispatcherInterface);

        $advisor = $this->resolveAdvisor($config instanceof Config ? $config : null);

        $this->bot = new TelegramBotService($topics, $client, $dispatcher, $tgConfig, $advisor);
        $this->container->registerService(TelegramConfig::class, $tgConfig);
        if ($advisor !== null) {
            $this->container->registerService(ContentAdvisorInterface::class, $advisor);
        }
        $this->container->registerService(TelegramBotService::class, $this->bot);
        $this->container->registerService(
            TelegramWebhookController::class,
            new TelegramWebhookController($this->bot, $tgConfig->webhookSecret),
        );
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
        if ($this->bot === null) {
            $this->boot();
        }

        return (new TelegramOperations($this->bot))->operations();
    }

    /**
     * @return list<Route>
     */
    public function routes(): array
    {
        return [
            new Route(
                path: '/telegram/webhook',
                methods: HttpMethod::POST,
                name: 'telegram.webhook',
                handler: new HandlerReference(TelegramWebhookController::class, 'handle'),
            ),
        ];
    }

    private function resolveTopicService(?Config $config, string $root): TopicService
    {
        if ($this->container->has(TopicService::class)) {
            $existing = $this->container->get(TopicService::class);
            if ($existing instanceof TopicService) {
                return $existing;
            }
        }

        $storage = $config?->get('storage');
        if (!\is_array($storage)) {
            $storage = [
                'driver' => 'file',
                'path' => $root . '/storage/data/topics.json',
            ];
        }

        /** @var array<string, mixed> $storage */
        $repository = RepositoryFactory::fromConfig($storage, Topic::class);

        return new TopicService($repository, $root);
    }

    private function resolveAdvisor(?Config $config): ?ContentAdvisorInterface
    {
        if ($this->container->has(ContentAdvisorInterface::class)) {
            $existing = $this->container->get(ContentAdvisorInterface::class);
            if ($existing instanceof ContentAdvisorInterface) {
                return $existing;
            }
        }

        $baseUrl = $config?->get('agent.baseUrl');
        $model = $config?->get('agent.model');
        $instructions = $config?->get('agent.instructions', '');

        if (!\is_string($baseUrl) || trim($baseUrl) === '' || !\is_string($model) || trim($model) === '') {
            return null;
        }

        return new OllamaContentAdvisor(
            baseUrl: trim($baseUrl),
            model: trim($model),
            instructions: \is_string($instructions) ? $instructions : '',
        );
    }

    private function root(): string
    {
        $kernel = $this->container->has(Kernel::class) ? $this->container->get(Kernel::class) : null;

        return $kernel instanceof Kernel ? $kernel->root() : \dirname(__DIR__, 3);
    }
}
