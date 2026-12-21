<?php

declare(strict_types=1);

namespace App\Plugins\TelegramPlugin\Client;

use App\Plugins\TelegramPlugin\Contract\TelegramClientInterface;

/**
 * Adaptador HTTP nativo con ext-curl para la Bot API de Telegram (sin dependencias Composer adicionales).
 */
final readonly class CurlTelegramClient implements TelegramClientInterface
{
    public function __construct(
        private string $botToken,
        private string $apiBaseUrl = 'https://api.telegram.org',
    ) {
    }

    public function sendMessage(string $chatId, string $text, ?array $replyMarkup = null): array
    {
        $payload = [
            'chat_id' => $chatId,
            'text' => mb_substr($text, 0, 4096),
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ];
        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        return $this->postJson('sendMessage', $payload);
    }

    public function sendVideo(string $chatId, string $videoPath, string $caption, ?array $replyMarkup = null): array
    {
        if (!is_file($videoPath)) {
            return ['ok' => false, 'description' => \sprintf('Archivo de video no encontrado: %s', $videoPath)];
        }

        $fields = [
            'chat_id' => $chatId,
            'video' => new \CURLFile($videoPath, 'video/mp4', basename($videoPath)),
            'caption' => mb_substr($caption, 0, 1024),
            'parse_mode' => 'HTML',
            'supports_streaming' => 'true',
        ];
        if ($replyMarkup !== null) {
            $fields['reply_markup'] = json_encode($replyMarkup, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }

        return $this->postMultipart('sendVideo', $fields, 120);
    }

    public function sendMediaGroup(string $chatId, array $imagePaths, string $caption): array
    {
        if ($imagePaths === []) {
            return ['ok' => false, 'description' => 'Se requiere al menos una imagen para enviar el carrusel.'];
        }

        $fields = ['chat_id' => $chatId];
        $media = [];

        foreach (\array_slice($imagePaths, 0, 10) as $idx => $path) {
            if (!is_file($path)) {
                return ['ok' => false, 'description' => \sprintf('Imagen no encontrada: %s', $path)];
            }
            $attachName = 'photo_' . $idx;
            $fields[$attachName] = new \CURLFile($path, 'image/png', basename($path));
            $item = [
                'type' => 'photo',
                'media' => 'attach://' . $attachName,
            ];
            if ($idx === 0 && trim($caption) !== '') {
                $item['caption'] = mb_substr($caption, 0, 1024);
                $item['parse_mode'] = 'HTML';
            }
            $media[] = $item;
        }

        $fields['media'] = json_encode($media, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return $this->postMultipart('sendMediaGroup', $fields, 120);
    }

    public function answerCallbackQuery(string $callbackQueryId, string $text = ''): array
    {
        $payload = ['callback_query_id' => $callbackQueryId];
        if (trim($text) !== '') {
            $payload['text'] = mb_substr($text, 0, 200);
        }

        return $this->postJson('answerCallbackQuery', $payload);
    }

    public function getUpdates(?int $offset = null, int $timeoutSec = 0): array
    {
        $payload = [
            'timeout' => max(0, min(50, $timeoutSec)),
            'allowed_updates' => ['message', 'callback_query'],
        ];
        if ($offset !== null) {
            $payload['offset'] = $offset;
        }

        return $this->postJson('getUpdates', $payload, max(15, $timeoutSec + 10));
    }

    public function setWebhook(string $url, ?string $secretToken = null): array
    {
        $payload = [
            'url' => $url,
            'allowed_updates' => ['message', 'callback_query'],
        ];
        if ($secretToken !== null && trim($secretToken) !== '') {
            $payload['secret_token'] = trim($secretToken);
        }

        return $this->postJson('setWebhook', $payload);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function postJson(string $method, array $payload, int $timeoutSec = 30): array
    {
        if (trim($this->botToken) === '') {
            return ['ok' => false, 'description' => 'telegram.botToken no está configurado (usa php bin/coa provider:declare --key=telegram.botToken --sign).'];
        }

        $url = \sprintf('%s/bot%s/%s', rtrim($this->apiBaseUrl, '/'), $this->botToken, $method);
        $ch = curl_init($url);
        if ($ch === false) {
            return ['ok' => false, 'description' => 'No se pudo inicializar curl.'];
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        curl_setopt_array($ch, [
            \CURLOPT_POST => true,
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            \CURLOPT_POSTFIELDS => $body,
            \CURLOPT_TIMEOUT => $timeoutSec,
        ]);

        return $this->executeCurl($ch);
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    private function postMultipart(string $method, array $fields, int $timeoutSec = 120): array
    {
        if (trim($this->botToken) === '') {
            return ['ok' => false, 'description' => 'telegram.botToken no está configurado (usa php bin/coa provider:declare --key=telegram.botToken --sign).'];
        }

        $url = \sprintf('%s/bot%s/%s', rtrim($this->apiBaseUrl, '/'), $this->botToken, $method);
        $ch = curl_init($url);
        if ($ch === false) {
            return ['ok' => false, 'description' => 'No se pudo inicializar curl.'];
        }

        curl_setopt_array($ch, [
            \CURLOPT_POST => true,
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_POSTFIELDS => $fields,
            \CURLOPT_TIMEOUT => $timeoutSec,
        ]);

        return $this->executeCurl($ch);
    }

    /**
     * @return array<string, mixed>
     */
    private function executeCurl(\CurlHandle $ch): array
    {
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int) curl_getinfo($ch, \CURLINFO_HTTP_CODE);

        if (!\is_string($raw)) {
            return ['ok' => false, 'http_status' => $status, 'description' => $err !== '' ? $err : 'Error de red con Telegram API.'];
        }

        $decoded = json_decode($raw, true);
        if (!\is_array($decoded)) {
            return ['ok' => false, 'http_status' => $status, 'description' => 'Respuesta JSON inválida desde Telegram API.'];
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
