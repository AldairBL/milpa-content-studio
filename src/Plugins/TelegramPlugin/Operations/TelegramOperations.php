<?php

declare(strict_types=1);

namespace App\Plugins\TelegramPlugin\Operations;

use App\Plugins\TelegramPlugin\Service\TelegramBotService;
use Milpa\Command\CommandProvider;
use Milpa\Command\Effect\Authority;
use Milpa\Command\Effect\EffectProfile;
use Milpa\Command\Effect\Externality;
use Milpa\Command\Effect\Mutation;
use Milpa\Command\Effect\Reversibility;
use Milpa\Command\Effect\Subject;
use Milpa\Command\Operation;

/**
 * Operaciones Command-as-atom de TelegramPlugin (CLI + MCP).
 */
final readonly class TelegramOperations implements CommandProvider
{
    public function __construct(private TelegramBotService $bot)
    {
    }

    /**
     * @return list<Operation>
     */
    public function operations(): array
    {
        $externalMutation = new EffectProfile(
            mutation: Mutation::Persistent,
            externality: Externality::ThirdParty,
            reversibility: Reversibility::Compensatable,
            authority: Authority::WriteAsUser,
            subject: Subject::Data,
        );

        $webhookConfigMutation = new EffectProfile(
            mutation: Mutation::Persistent,
            externality: Externality::ThirdParty,
            reversibility: Reversibility::Compensatable,
            authority: Authority::Privileged,
            subject: Subject::Configuration,
        );

        return [
            new Operation(
                name: 'telegram:send-preview',
                effects: $externalMutation,
                description: 'Envía por Telegram el video o carrusel renderizado junto con su copy y botones de aprobación.',
                handler: function (array $input): array {
                    $id = trim((string) ($input['id'] ?? ''));
                    if ($id === '') {
                        return ['ok' => false, 'error' => 'id es obligatorio.'];
                    }
                    $chatId = isset($input['chat_id']) && \is_string($input['chat_id']) ? $input['chat_id'] : null;

                    return $this->bot->sendPreview($id, $chatId);
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'string', 'description' => 'ID del tema en estado rendered'],
                        'chat_id' => ['type' => 'string', 'description' => 'Chat ID de Telegram (opcional si el tema ya tiene uno)'],
                    ],
                    'required' => ['id'],
                ],
            ),

            new Operation(
                name: 'telegram:produce',
                effects: $externalMutation,
                description: 'Genera voz y render visual (pinguino-ds) para un tema scripted y envía el preview resultante a Telegram.',
                handler: function (array $input): array {
                    $id = trim((string) ($input['id'] ?? ''));
                    if ($id === '') {
                        return ['ok' => false, 'error' => 'id es obligatorio.'];
                    }
                    $chatId = isset($input['chat_id']) && \is_string($input['chat_id']) ? $input['chat_id'] : null;

                    return $this->bot->produceAndPreview($id, $chatId);
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'string', 'description' => 'ID del tema en estado scripted o audio_ready'],
                        'chat_id' => ['type' => 'string', 'description' => 'Chat ID de Telegram destino (opcional)'],
                    ],
                    'required' => ['id'],
                ],
            ),

            new Operation(
                name: 'telegram:poll',
                effects: $externalMutation,
                description: 'Consulta actualizaciones pendientes de Telegram mediante long polling (desarrollo local sin webhook HTTPS).',
                handler: function (array $input): array {
                    $timeout = isset($input['timeout']) && is_numeric($input['timeout']) ? (int) $input['timeout'] : 0;

                    return $this->bot->pollUpdates($timeout);
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'timeout' => ['type' => 'integer', 'description' => 'Segundos de espera de long polling (0-50, default 0)'],
                    ],
                    'required' => [],
                ],
            ),

            new Operation(
                name: 'telegram:set-webhook',
                effects: $webhookConfigMutation,
                description: 'Registra la URL HTTPS pública del webhook en Telegram Bot API usando telegram.webhookSecret.',
                handler: function (array $input): array {
                    $url = trim((string) ($input['url'] ?? ''));
                    if ($url === '') {
                        return ['ok' => false, 'error' => 'url es obligatoria (ej. https://tu-dominio/telegram/webhook).'];
                    }

                    return $this->bot->setWebhook($url);
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'url' => ['type' => 'string', 'description' => 'URL HTTPS pública que apunta a /telegram/webhook'],
                    ],
                    'required' => ['url'],
                ],
            ),
        ];
    }
}
