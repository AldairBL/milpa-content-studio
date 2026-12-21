<?php

declare(strict_types=1);

namespace App\Plugins\TelegramPlugin\Service;

use App\Plugins\TelegramPlugin\Contract\ProductionDispatcherInterface;

/**
 * Despacha `php bin/coa telegram:produce` en segundo plano para que el webhook HTTP
 * responda en milisegundos sin bloquear a Telegram durante la síntesis de voz y el render.
 */
final readonly class DetachedCliProductionDispatcher implements ProductionDispatcherInterface
{
    public function __construct(private string $appRoot)
    {
    }

    public function dispatch(int|string $topicId, ?string $chatId = null): array
    {
        $logDir = $this->appRoot . '/var/log';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0775, true);
        }

        $logFile = $logDir . '/telegram-produce.log';
        $phpBin = escapeshellarg(\PHP_BINARY);
        $workerBin = escapeshellarg($this->appRoot . '/bin/telegram-worker.php');
        $idArg = escapeshellarg('--produce-id=' . (string) $topicId);
        $chatArg = $chatId !== null && trim($chatId) !== ''
            ? ' ' . escapeshellarg('--chat-id=' . trim($chatId))
            : '';

        $cmd = \sprintf(
            'nohup %s %s %s%s >> %s 2>&1 </dev/null &',
            $phpBin,
            $workerBin,
            $idArg,
            $chatArg,
            escapeshellarg($logFile),
        );

        $handle = popen($cmd, 'r');
        if ($handle === false) {
            return ['ok' => false, 'error' => 'No se pudo lanzar el worker en segundo plano para telegram:produce.'];
        }
        pclose($handle);

        return [
            'ok' => true,
            'mode' => 'detached_cli',
            'topicId' => $topicId,
            'log' => $logFile,
        ];
    }
}
