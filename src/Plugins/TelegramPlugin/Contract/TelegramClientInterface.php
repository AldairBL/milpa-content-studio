<?php

declare(strict_types=1);

namespace App\Plugins\TelegramPlugin\Contract;

/**
 * Puerto para interactuar con la Bot API de Telegram (envío de mensajes, videos, álbumes y polling).
 */
interface TelegramClientInterface
{
    /**
     * @param ?array<string, mixed> $replyMarkup
     *
     * @return array<string, mixed>
     */
    public function sendMessage(string $chatId, string $text, ?array $replyMarkup = null): array;

    /**
     * @param ?array<string, mixed> $replyMarkup
     *
     * @return array<string, mixed>
     */
    public function sendVideo(string $chatId, string $videoPath, string $caption, ?array $replyMarkup = null): array;

    /**
     * @param list<string> $imagePaths
     *
     * @return array<string, mixed>
     */
    public function sendMediaGroup(string $chatId, array $imagePaths, string $caption): array;

    /**
     * @return array<string, mixed>
     */
    public function answerCallbackQuery(string $callbackQueryId, string $text = ''): array;

    /**
     * @return array<string, mixed>
     */
    public function getUpdates(?int $offset = null, int $timeoutSec = 0): array;

    /**
     * @return array<string, mixed>
     */
    public function setWebhook(string $url, ?string $secretToken = null): array;
}
