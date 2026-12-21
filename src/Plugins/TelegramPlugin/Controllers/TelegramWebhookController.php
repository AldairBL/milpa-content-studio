<?php

declare(strict_types=1);

namespace App\Plugins\TelegramPlugin\Controllers;

use App\Plugins\TelegramPlugin\Service\TelegramBotService;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Recibe actualizaciones entrantes del Webhook de Telegram en modo fail-closed.
 */
final readonly class TelegramWebhookController
{
    public function __construct(
        private TelegramBotService $bot,
        private string $webhookSecret,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        // Fail-closed: exige un webhookSecret configurado y coincidente con X-Telegram-Bot-Api-Secret-Token
        if (trim($this->webhookSecret) === '') {
            return self::json(403, ['ok' => false, 'error' => 'telegram.webhookSecret no está configurado.']);
        }

        $provided = trim($request->getHeaderLine('X-Telegram-Bot-Api-Secret-Token'));
        if ($provided === '' || !hash_equals($this->webhookSecret, $provided)) {
            return self::json(403, ['ok' => false, 'error' => 'Token de webhook inválido.']);
        }

        $rawBody = (string) $request->getBody();
        $decoded = json_decode($rawBody, true);
        if (!\is_array($decoded)) {
            return self::json(400, ['ok' => false, 'error' => 'Payload JSON inválido.']);
        }

        /** @var array<string, mixed> $decoded */
        $result = $this->bot->handleUpdate($decoded);

        return self::json(200, $result);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function json(int $status, array $payload): ResponseInterface
    {
        return new Response(
            $status,
            ['Content-Type' => 'application/json; charset=utf-8'],
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        );
    }
}
