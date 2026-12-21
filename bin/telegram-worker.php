#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Plugins\TelegramPlugin\Service\TelegramBotService;
use App\Plugins\TelegramPlugin\Service\TelegramConfig;
use Milpa\AppRuntime\Config\MachineOverlay;
use Milpa\AppRuntime\Config\SecretOverlay;
use Milpa\Runtime\Kernel;
use Milpa\Runtime\Observability\ErrorLogLogger;

require __DIR__ . '/../vendor/autoload.php';

$root = \dirname(__DIR__);

/** @var array<string, mixed> $config */
$config = require $root . '/config/app.php';
if (class_exists(MachineOverlay::class)) {
    $config = MachineOverlay::sobre($config, $root);
}
if (class_exists(SecretOverlay::class)) {
    $config = SecretOverlay::sobre($config, $root);
}

/** @var array{container: \Milpa\Interfaces\Di\DIContainerInterface, plugins: list<class-string>} $boot */
$boot = require $root . '/config/boot.php';

$kernel = Kernel::boot([
    'root' => $root,
    'plugins' => $boot['plugins'],
    'config' => $config,
    'container' => $boot['container'],
    'logger' => new ErrorLogLogger(),
]);

$container = $boot['container'];
$container->registerService(Kernel::class, $kernel);

/** @var TelegramBotService $bot */
$bot = $container->get(TelegramBotService::class);

$opts = getopt('', ['produce-id:', 'chat-id::', 'timeout::', 'once']);

if (isset($opts['produce-id']) && \is_string($opts['produce-id']) && trim($opts['produce-id']) !== '') {
    $topicId = trim($opts['produce-id']);
    $chatId = isset($opts['chat-id']) && \is_string($opts['chat-id']) && trim($opts['chat-id']) !== ''
        ? trim($opts['chat-id'])
        : null;

    fwrite(\STDOUT, \sprintf("[%s] Starting production for topic #%s\n", gmdate('c'), $topicId));
    $result = $bot->produceAndPreview($topicId, $chatId);
    fwrite(\STDOUT, \sprintf("[%s] Production result: %s\n", gmdate('c'), json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)));
    exit(($result['ok'] ?? false) ? 0 : 1);
}

$timeout = isset($opts['timeout']) && is_numeric($opts['timeout']) ? max(1, min(50, (int) $opts['timeout'])) : 20;
$once = \array_key_exists('once', $opts);

// Sincroniza el menú nativo de comandos "/" en Telegram al iniciar el worker
if ($container->has(TelegramConfig::class)) {
    $tgConfig = $container->get(TelegramConfig::class);
    if ($tgConfig instanceof TelegramConfig && $tgConfig->botToken !== '') {
        $commands = [
            ['command' => 'reel', 'description' => 'Crear Reel: /reel Título + salto de línea + guion'],
            ['command' => 'post', 'description' => 'Crear Carrusel: /post Título + salto de línea + guion'],
            ['command' => 'estilo', 'description' => 'Elegir diseño visual (Fedora, Ubuntu, Mint, Canva…)'],
            ['command' => 'ideas', 'description' => 'Pedir 3 opciones de temas con botones'],
            ['command' => 'guion', 'description' => 'Crear video con tu título y guion en 1 mensaje'],
            ['command' => 'tema', 'description' => 'Guardar una idea rápida o producir con guion'],
            ['command' => 'preview', 'description' => 'Reenviar el preview de un tema por ID'],
            ['command' => 'list', 'description' => 'Listar temas por estado (ready, backlog…)'],
            ['command' => 'help', 'description' => 'Ver guía rápida de comandos'],
        ];
        $apiBase = rtrim($tgConfig->apiBaseUrl, '/') . '/bot' . $tgConfig->botToken;
        foreach ([['commands' => $commands], ['commands' => $commands, 'scope' => ['type' => 'all_private_chats']]] as $payload) {
            $ch = curl_init($apiBase . '/setMyCommands');
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    \CURLOPT_POST => true,
                    \CURLOPT_RETURNTRANSFER => true,
                    \CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                    \CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    \CURLOPT_TIMEOUT => 10,
                ]);
                curl_exec($ch);
            }
        }
    }
}

fwrite(\STDOUT, \sprintf("[%s] Telegram long-polling worker started (timeout=%ds)\n", gmdate('c'), $timeout));
fflush(\STDOUT);

while (true) {
    try {
        $batch = $bot->pollUpdates($timeout);
        if (!($batch['ok'] ?? false)) {
            fwrite(\STDERR, \sprintf("[%s] Poll error: %s\n", gmdate('c'), (string) ($batch['error'] ?? 'unknown')));
            if ($once) {
                exit(1);
            }
            sleep(3);
            continue;
        }

        $count = (int) ($batch['count'] ?? 0);
        if ($count > 0) {
            fwrite(
                \STDOUT,
                \sprintf(
                    "[%s] Processed %d update(s): %s\n",
                    gmdate('c'),
                    $count,
                    json_encode($batch['processed'] ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ),
            );
            fflush(\STDOUT);
        }
    } catch (\Throwable $e) {
        fwrite(\STDERR, \sprintf("[%s] Worker exception: %s\n", gmdate('c'), $e->getMessage()));
        if ($once) {
            exit(1);
        }
        sleep(3);
    }

    if ($once) {
        break;
    }
}
