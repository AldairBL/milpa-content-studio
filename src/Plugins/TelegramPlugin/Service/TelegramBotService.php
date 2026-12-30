<?php

declare(strict_types=1);

namespace App\Plugins\TelegramPlugin\Service;

use App\Plugins\PinguinoContentPlugin\Domain\ContentCategory;
use App\Plugins\PinguinoContentPlugin\Domain\ContentFormat;
use App\Plugins\PinguinoContentPlugin\Domain\InstagramCaptionFormatter;
use App\Plugins\PinguinoContentPlugin\Domain\Pillar;
use App\Plugins\PinguinoContentPlugin\Domain\ScriptSceneBuilder;
use App\Plugins\PinguinoContentPlugin\Domain\Topic;
use App\Plugins\PinguinoContentPlugin\Domain\TopicStatus;
use App\Plugins\PinguinoContentPlugin\Service\TopicService;
use App\Plugins\TelegramPlugin\Contract\ContentAdvisorInterface;
use App\Plugins\TelegramPlugin\Contract\ProductionDispatcherInterface;
use App\Plugins\TelegramPlugin\Contract\TelegramClientInterface;

/**
 * Orquesta toda la interacción con Telegram delegando siempre el estado y las guardas a TopicService.
 */
final readonly class TelegramBotService
{
    /**
     * Catálogo de temas visuales disponibles en pinguino-ds para carruseles y reels.
     *
     * @var array<string, array{icon: string, label: string, desc: string}>
     */
    private const VISUAL_THEMES = [
        'fedora' => ['icon' => '🔵', 'label' => 'Fedora · Workstation', 'desc' => 'GNOME Adwaita, dock flotante y Vista Actividades'],
        'ubuntu' => ['icon' => '🟠', 'label' => 'Ubuntu · Yaru', 'desc' => 'Berenjena/naranja, dock lateral y Alt+Tab'],
        'mint' => ['icon' => '🟢', 'label' => 'Linux Mint · Cinnamon', 'desc' => 'Verde diagonal, barra Cinnamon y minimizar/restaurar'],
        'pop_os' => ['icon' => '🩵', 'label' => 'Pop!_OS · COSMIC', 'desc' => 'Turquesa/ámbar espacial, barra TILE y COSMIC Launcher'],
        'omarchy' => ['icon' => '🟣', 'label' => 'Omarchy · Hyprland', 'desc' => 'Tokyo Night, Waybar con workspaces 1..5 y tiling'],
        'flat' => ['icon' => '🎨', 'label' => 'Plano estilo Canva', 'desc' => 'Crema, bordes gruesos y sombra dura'],
        'gnome2005' => ['icon' => '🖥️', 'label' => 'GNOME 2005', 'desc' => 'Escritorio clásico GNOME 2 con ventanas azules'],
        'neon' => ['icon' => '⚡', 'label' => 'Neón circuito', 'desc' => 'Azul marino y brillo neón cian'],
        'ide' => ['icon' => '💻', 'label' => 'Editor IDE', 'desc' => 'Editor oscuro estilo VS Code'],
    ];

    public function __construct(
        private TopicService $topics,
        private TelegramClientInterface $client,
        private ProductionDispatcherInterface $dispatcher,
        private TelegramConfig $config,
        private ?ContentAdvisorInterface $advisor = null,
    ) {
    }

    /**
     * @param array<string, mixed> $update
     *
     * @return array<string, mixed>
     */
    public function handleUpdate(array $update): array
    {
        if (\is_array($update['callback_query'] ?? null)) {
            /** @var array<string, mixed> $callback */
            $callback = $update['callback_query'];

            return $this->handleCallbackQuery($callback);
        }

        if (\is_array($update['message'] ?? null)) {
            /** @var array<string, mixed> $message */
            $message = $update['message'];

            return $this->handleMessage($message);
        }

        return ['ok' => true, 'action' => 'ignored'];
    }

    /**
     * Envía el contenido visual renderizado (.mp4 o carrusel .png) + copy + botones de confirmación a Telegram.
     *
     * @return array<string, mixed>
     */
    public function sendPreview(int|string $topicId, ?string $chatId = null): array
    {
        $topic = $this->topics->find($topicId);
        if ($topic === null) {
            return ['ok' => false, 'error' => 'Tema no encontrado.'];
        }
        if ($topic->status !== TopicStatus::Rendered) {
            return [
                'ok' => false,
                'error' => \sprintf('El tema #%s debe estar en estado rendered para enviar preview (actual: %s).', (string) $topic->id(), $topic->status->value),
            ];
        }

        $targetChat = $chatId !== null && trim($chatId) !== ''
            ? trim($chatId)
            : ($topic->telegramChatId ?? ($this->config->allowedChatIds[0] ?? ''));

        if ($targetChat === '') {
            return ['ok' => false, 'error' => 'No hay chat_id destino configurado para enviar el preview.'];
        }

        $cleanCaption = InstagramCaptionFormatter::clean($topic->igCaption ?? $topic->title, $topic->igHashtags);
        $keyboard = self::approvalKeyboard((string) $topic->id(), $cleanCaption);
        $mediaHeader = self::formatMediaHeader($topic);
        $reviewMessage = self::formatReviewMessage($topic, $cleanCaption);

        if ($topic->format === ContentFormat::Reel30s) {
            if ($topic->videoPath === null || !is_file($topic->videoPath)) {
                return ['ok' => false, 'error' => 'El tema no tiene un archivo de video renderizado válido en disco.'];
            }

            $sent = $this->client->sendVideo($targetChat, $topic->videoPath, $mediaHeader);
            if (!($sent['ok'] ?? false)) {
                return ['ok' => false, 'error' => (string) ($sent['description'] ?? 'Error al enviar el video por Telegram.')];
            }

            $promptSent = $this->client->sendMessage($targetChat, $reviewMessage, $keyboard);
            $messageId = self::extractMessageId($promptSent) ?? self::extractMessageId($sent);
            $this->topics->attachTelegramMessage($topicId, $targetChat, $messageId);

            return [
                'ok' => true,
                'action' => 'preview_sent',
                'format' => $topic->format->value,
                'chatId' => $targetChat,
                'messageId' => $messageId,
            ];
        }

        if ($topic->imagePaths === []) {
            return ['ok' => false, 'error' => 'El tema post-ig no tiene imágenes renderizadas.'];
        }

        $groupSent = $this->client->sendMediaGroup($targetChat, $topic->imagePaths, $mediaHeader);
        if (!($groupSent['ok'] ?? false)) {
            return ['ok' => false, 'error' => (string) ($groupSent['description'] ?? 'Error al enviar el carrusel por Telegram.')];
        }

        $promptSent = $this->client->sendMessage($targetChat, $reviewMessage, $keyboard);
        $messageId = self::extractMessageId($promptSent) ?? self::extractMessageId($groupSent);
        $this->topics->attachTelegramMessage($topicId, $targetChat, $messageId);

        return [
            'ok' => true,
            'action' => 'preview_sent',
            'format' => $topic->format->value,
            'chatId' => $targetChat,
            'messageId' => $messageId,
            'slides' => \count($topic->imagePaths),
        ];
    }

    /**
     * Ejecuta el pipeline de producción (voz + render o carrusel) para un tema scripted/audio_ready
     * y envía el preview visual resultante a Telegram.
     *
     * @return array<string, mixed>
     */
    public function produceAndPreview(int|string $topicId, ?string $chatId = null): array
    {
        $topic = $this->topics->find($topicId);
        if ($topic === null) {
            return ['ok' => false, 'error' => 'Tema no encontrado.'];
        }

        $targetChat = $chatId !== null && trim($chatId) !== '' ? trim($chatId) : $topic->telegramChatId;

        if ($topic->visualPlan === null && $targetChat !== null && trim($targetChat) !== '') {
            $preferredTheme = $this->readChatTheme(trim($targetChat));
            if ($preferredTheme !== null) {
                $topic = $this->topics->setVisualTheme($topicId, $preferredTheme) ?? $topic;
            }
        }

        if ($topic->status === TopicStatus::Approved) {
            if ($topic->script30s !== null && trim($topic->script30s) !== '') {
                $built = ScriptSceneBuilder::build(
                    title: $topic->title,
                    script: $topic->script30s,
                    pillar: $topic->pillar,
                    category: $topic->effectiveCategory(),
                    format: $topic->format,
                    igCaption: $topic->igCaption,
                    igHashtags: $topic->igHashtags,
                    hook: $topic->hook,
                );
                $drafted = $this->topics->draft(
                    id: $topicId,
                    igCaption: $built['igCaption'],
                    igHashtags: $built['igHashtags'],
                    hook: $built['hook'],
                    script30s: $built['script30s'],
                    scenes: $built['scenes'],
                );
                if (!$drafted->ok) {
                    $this->notifyError($targetChat, $topicId, 'Error guardando borrador: ' . ($drafted->error ?? 'desconocido'));

                    return ['ok' => false, 'step' => 'content:draft', 'error' => $drafted->error];
                }
                $topic = $drafted->entity ?? $topic;
            } else {
                if ($this->advisor === null) {
                    $this->notifyError($targetChat, $topicId, 'El asistente de redacción no está disponible en este momento.');

                    return ['ok' => false, 'step' => 'content:draft', 'error' => 'Advisor no configurado.'];
                }

                $draftData = $this->advisor->draftTopic($topic);
                if (!$draftData['ok']) {
                    $err = $draftData['error'] ?? 'No se pudo redactar el borrador.';
                    $this->notifyError($targetChat, $topicId, 'No pude completar la redacción del borrador. Intenta de nuevo.');

                    return ['ok' => false, 'step' => 'content:draft', 'error' => $err];
                }

                $drafted = $this->topics->draft(
                    id: $topicId,
                    igCaption: (string) ($draftData['igCaption'] ?? ''),
                    igHashtags: $draftData['igHashtags'] ?? [],
                    hook: (string) ($draftData['hook'] ?? ''),
                    script30s: (string) ($draftData['script30s'] ?? ''),
                    scenes: $draftData['scenes'] ?? [],
                );
                if (!$drafted->ok) {
                    $this->notifyError($targetChat, $topicId, 'Error guardando borrador: ' . ($drafted->error ?? 'desconocido'));

                    return ['ok' => false, 'step' => 'content:draft', 'error' => $drafted->error];
                }
                $topic = $drafted->entity ?? $topic;
            }
        }

        if ($topic->format === ContentFormat::Reel30s) {
            if ($topic->status === TopicStatus::Scripted) {
                $voice = $this->topics->generateVoice($topicId);
                if (!$voice->ok) {
                    $this->notifyError($targetChat, $topicId, 'No pude generar el audio del Reel. Intenta nuevamente.');

                    return ['ok' => false, 'step' => 'reel:voice', 'error' => $voice->error];
                }
                $topic = $voice->entity ?? $topic;
            }

            if ($topic->status === TopicStatus::AudioReady || $this->topics->needsVisualRerender($topic)) {
                $render = $this->topics->renderVideo($topicId);
                if (!$render->ok) {
                    $this->notifyError($targetChat, $topicId, 'No pude completar el render del Reel. Intenta nuevamente.');

                    return ['ok' => false, 'step' => 'reel:render', 'error' => $render->error];
                }
            }
        } else {
            if ($topic->status === TopicStatus::Scripted || $this->topics->needsVisualRerender($topic)) {
                $render = $this->topics->renderPost($topicId);
                if (!$render->ok) {
                    $this->notifyError($targetChat, $topicId, 'No pude completar el diseño del carrusel. Intenta nuevamente.');

                    return ['ok' => false, 'step' => 'post:render', 'error' => $render->error];
                }
            }
        }

        return $this->sendPreview($topicId, $targetChat);
    }

    /**
     * Consume actualizaciones pendientes mediante long polling (`getUpdates`), ideal para desarrollo local.
     *
     * @return array<string, mixed>
     */
    public function pollUpdates(int $timeoutSec = 0): array
    {
        $lastUpdateId = $this->readLastUpdateId();
        $offset = $lastUpdateId !== null ? $lastUpdateId + 1 : null;

        $response = $this->client->getUpdates($offset, $timeoutSec);
        if (!($response['ok'] ?? false)) {
            return [
                'ok' => false,
                'error' => (string) ($response['description'] ?? 'No se pudieron obtener actualizaciones de Telegram.'),
            ];
        }

        $updates = \is_array($response['result'] ?? null) ? $response['result'] : [];
        $processed = [];
        $maxId = $lastUpdateId;

        foreach ($updates as $item) {
            if (!\is_array($item)) {
                continue;
            }
            /** @var array<string, mixed> $item */
            $updateId = isset($item['update_id']) && is_numeric($item['update_id']) ? (int) $item['update_id'] : null;
            $processed[] = [
                'update_id' => $updateId,
                'result' => $this->handleUpdate($item),
            ];
            if ($updateId !== null && ($maxId === null || $updateId > $maxId)) {
                $maxId = $updateId;
            }
        }

        if ($maxId !== null && $maxId !== $lastUpdateId) {
            $this->writeLastUpdateId($maxId);
        }

        return [
            'ok' => true,
            'count' => \count($processed),
            'lastUpdateId' => $maxId,
            'processed' => $processed,
        ];
    }

    /**
     * Registra la URL pública HTTPS del webhook en Telegram Bot API.
     *
     * @return array<string, mixed>
     */
    public function setWebhook(string $url): array
    {
        $cleanUrl = trim($url);
        if ($cleanUrl === '' || !str_starts_with($cleanUrl, 'https://')) {
            return ['ok' => false, 'error' => 'La URL del webhook de Telegram debe comenzar con https://.'];
        }

        $secret = $this->config->webhookSecret !== '' ? $this->config->webhookSecret : null;
        $res = $this->client->setWebhook($cleanUrl, $secret);

        return [
            'ok' => (bool) ($res['ok'] ?? false),
            'url' => $cleanUrl,
            'secretConfigured' => $secret !== null,
            'response' => $res,
        ];
    }

    /**
     * @param array<string, mixed> $message
     *
     * @return array<string, mixed>
     */
    private function handleMessage(array $message): array
    {
        $chat = \is_array($message['chat'] ?? null) ? $message['chat'] : [];
        $chatId = isset($chat['id']) ? (string) $chat['id'] : '';
        if ($chatId === '' || !$this->config->isChatAllowed($chatId)) {
            return ['ok' => false, 'reason' => 'unauthorized_chat', 'chatId' => $chatId];
        }

        $from = \is_array($message['from'] ?? null) ? $message['from'] : [];
        $username = isset($from['username']) && \is_string($from['username']) ? trim($from['username']) : '';
        $actor = $username !== '' ? \sprintf('telegram:%s:@%s', $chatId, $username) : \sprintf('telegram:%s', $chatId);
        $text = isset($message['text']) && \is_string($message['text']) ? trim($message['text']) : '';

        if ($text === '') {
            return ['ok' => true, 'action' => 'ignored_non_text'];
        }

        if (str_starts_with($text, '/start') || str_starts_with($text, '/help')) {
            $this->client->sendMessage($chatId, self::helpText());

            return ['ok' => true, 'action' => 'help'];
        }

        if (preg_match('/^\/(estilo|dise[nñ]o|visual)\b/iu', $text) === 1) {
            return $this->handleThemeCommand($chatId, $text);
        }

        if (str_starts_with($text, '/list')) {
            $parts = preg_split('/\s+/', $text) ?: [];
            $view = $parts[1] ?? 'all';
            $items = $this->topics->list(view: $view, limit: 10);
            $this->client->sendMessage($chatId, self::formatTopicList($items, $view));

            return ['ok' => true, 'action' => 'list', 'count' => \count($items)];
        }

        if (str_starts_with($text, '/preview')) {
            $parts = preg_split('/\s+/', $text) ?: [];
            $topicId = trim((string) ($parts[1] ?? ''));
            if ($topicId === '') {
                $this->client->sendMessage($chatId, 'Indica el número del tema. Ejemplo: <code>/preview 5</code>');

                return ['ok' => false, 'action' => 'preview', 'error' => 'Falta id'];
            }

            $res = $this->sendPreview($topicId, $chatId);
            if (!($res['ok'] ?? false)) {
                $this->client->sendMessage($chatId, '⚠️ No pude enviar el preview: ' . self::esc((string) ($res['error'] ?? 'error')));
            }

            return $res;
        }

        if (str_starts_with($text, '/ideas')) {
            return $this->handleIdeasRequest($chatId, $text);
        }

        if (
            str_starts_with($text, '/guion')
            || preg_match('/^(tema|t[ií]tulo)\s*:.+\R+gui[oó]n\s*:/isu', $text) === 1
        ) {
            return $this->handleUserScriptMessage($chatId, $actor, $text);
        }

        if (preg_match('/^\/(tema|reel|post|carrusel)\b/iu', $text) === 1) {
            if (self::hasMultiLineScript($text)) {
                return $this->handleUserScriptMessage($chatId, $actor, $text);
            }

            return $this->handleTopicProposalMessage($chatId, $text);
        }

        if (self::looksLikeIdeasRequest($text)) {
            return $this->handleIdeasRequest($chatId, $text);
        }

        $this->client->sendMessage($chatId, "Comando no reconocido.\n\n" . self::helpText());

        return ['ok' => true, 'action' => 'unknown_command'];
    }

    /**
     * @return array<string, mixed>
     */
    private function handleIdeasRequest(string $chatId, string $text): array
    {
        if ($this->advisor === null) {
            $this->client->sendMessage($chatId, '⚠️ El asistente de sugerencias no está disponible en este momento.');

            return ['ok' => false, 'action' => 'ideas_proposed', 'error' => 'Advisor no configurado.'];
        }

        [$count, $focus] = self::parseIdeasPrompt($text);
        $this->client->sendMessage(
            $chatId,
            \sprintf('🔎 <b>Buscando %d sugerencias de contenido…</b>', $count),
        );

        $existingTitles = array_map(
            static fn (Topic $t): string => $t->title,
            $this->topics->list(limit: 30),
        );

        $proposed = $this->advisor->proposeIdeas($count, $focus, $existingTitles);
        if (!$proposed['ok'] || ($proposed['ideas'] ?? []) === []) {
            $err = $proposed['error'] ?? 'No se pudieron generar ideas.';
            $this->client->sendMessage($chatId, '⚠️ No pude generar sugerencias en este momento. Intenta nuevamente.');

            return ['ok' => false, 'action' => 'ideas_proposed', 'error' => $err];
        }

        $lines = [
            '✨ <b>Sugerencias para @elpinguinoconsombrero</b>',
        ];
        $buttons = [];
        $createdIds = [];

        foreach ($proposed['ideas'] as $idx => $idea) {
            $pillar = Pillar::tryFrom($idea['pillar']) ?? $this->config->defaultPillar;
            $category = ContentCategory::tryFrom($idea['category']) ?? ContentCategory::defaultFromPillar($pillar);
            $format = ContentFormat::tryFrom($idea['format']) ?? $this->config->defaultFormat;

            $topic = $this->topics->propose(
                title: $idea['title'],
                pillar: $pillar,
                format: $format,
                score: $idea['score'],
                category: $category,
                telegramChatId: $chatId,
                scriptSource: 'ai',
            );

            $topicId = (string) $topic->id();
            $createdIds[] = $topic->id();
            $num = $idx + 1;
            $formatBadge = $topic->format === ContentFormat::Reel30s ? '🎬 Reel' : '🖼 Carrusel';
            $catLabel = self::categoryLabel($topic->effectiveCategory());

            $lines[] = '';
            $lines[] = \sprintf('<b>%d. %s</b>', $num, self::esc($topic->title));
            $lines[] = \sprintf('%s · %s  <i>(#%s)</i>', $formatBadge, self::esc($catLabel), self::esc($topicId));
            $lines[] = \sprintf('<blockquote>%s</blockquote>', self::esc($idea['hook']));

            $shortTitle = mb_strlen($topic->title) > 34 ? rtrim(mb_substr($topic->title, 0, 33)) . '…' : $topic->title;
            $buttons[] = [
                ['text' => \sprintf('%d · %s', $num, $shortTitle), 'callback_data' => 'idea_pick:' . $topicId],
            ];
        }

        $activeThemeLabel = self::themeDisplayLabel($this->readChatTheme($chatId));
        $lines[] = '';
        $lines[] = \sprintf('🎨 <i>Diseño activo: %s (usa /estilo para cambiarlo)</i>', self::esc($activeThemeLabel));
        $lines[] = '👇 <i>Elige una opción para comenzar la producción:</i>';

        $this->client->sendMessage($chatId, implode("\n", $lines), ['inline_keyboard' => $buttons]);

        return [
            'ok' => true,
            'action' => 'ideas_proposed',
            'count' => \count($createdIds),
            'topicIds' => $createdIds,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function handleTopicProposalMessage(string $chatId, string $text): array
    {
        $format = $this->config->defaultFormat;
        $isPostCmd = preg_match('/^\/(post|carrusel)\b/iu', $text) === 1;
        $isReelCmd = preg_match('/^\/reel\b/iu', $text) === 1;
        if ($isPostCmd) {
            $format = ContentFormat::PostIg;
        } elseif ($isReelCmd) {
            $format = ContentFormat::Reel30s;
        }

        $title = trim((string) preg_replace('/^\/(tema|reel|post|carrusel)\b\s*/iu', '', $text));
        if ($title === '') {
            if ($isReelCmd) {
                $msg = "🎬 <b>Crear Reel con tu título y guion en 1 mensaje:</b>\n\n<code>/reel Título de tu video\nEscribe aquí tu guion completo…</code>\n\n<i>O manda solo <code>/reel Tu título</code> para guardarlo como idea.</i>";
            } elseif ($isPostCmd) {
                $msg = "🖼 <b>Crear Carrusel con tu título y guion en 1 mensaje:</b>\n\n<code>/post Título de tu carrusel\nEscribe aquí los puntos o guion…</code>\n\n<i>O manda solo <code>/post Tu título</code> para guardarlo como idea.</i>";
            } else {
                $msg = "📝 <b>Envía un tema rápido o con tu guion en 1 mensaje:</b>\n\n<code>/reel Título de tu video\nEscribe aquí tu guion…</code>\n\n<i>O solo el título:</i> <code>/tema Healthchecks en Docker</code>";
            }
            $this->client->sendMessage($chatId, $msg);

            return ['ok' => false, 'action' => 'topic_proposed', 'error' => 'Título vacío'];
        }

        $topic = $this->topics->propose(
            title: $title,
            pillar: $this->config->defaultPillar,
            format: $format,
            score: 80,
            category: $this->config->defaultCategory,
            telegramChatId: $chatId,
            scriptSource: 'ai',
        );

        $formatBadge = $topic->format === ContentFormat::Reel30s ? '🎬 Reel' : '🖼 Carrusel';
        $catLabel = self::categoryLabel($topic->effectiveCategory());

        $this->client->sendMessage(
            $chatId,
            \sprintf(
                "📝 <b>Tema guardado (#%s)</b>\n<b>%s</b>\n%s · %s\n\nPuedes aprobarlo aquí para iniciar la producción o usar <code>/guion</code> si prefieres escribir tu propio guion.",
                self::esc((string) $topic->id()),
                self::esc($topic->title),
                $formatBadge,
                self::esc($catLabel),
            ),
            [
                'inline_keyboard' => [
                    [
                        ['text' => '✨ Aprobar y producir ahora', 'callback_data' => 'idea_pick:' . (string) $topic->id()],
                    ],
                ],
            ],
        );

        return ['ok' => true, 'action' => 'topic_proposed', 'topicId' => $topic->id()];
    }

    /**
     * @return array<string, mixed>
     */
    private function handleUserScriptMessage(string $chatId, string $actor, string $text): array
    {
        $parsed = self::parseUserScript($text, $this->config->defaultFormat, $this->config->defaultCategory);
        if ($parsed === null) {
            $this->client->sendMessage(
                $chatId,
                implode("\n", [
                    '✍️ <b>Manda tu título y guion en un solo mensaje así:</b>',
                    '',
                    '<b>Para Reel (video):</b>',
                    "<code>/reel Título de tu video\nEscribe aquí tu guion completo…</code>",
                    '',
                    '<b>Para Carrusel:</b>',
                    "<code>/post Título de tu carrusel\nEscribe aquí los puntos o guion…</code>",
                    '',
                    '<i>También funciona sin comando escribiendo:</i>',
                    "<code>Título: Tu título\nGuion: Tu guion aquí…</code>",
                ]),
            );

            return ['ok' => false, 'action' => 'script_submitted', 'error' => 'Formato de guion inválido'];
        }

        $result = $this->topics->submitUserScript(
            title: $parsed['title'],
            script: $parsed['script'],
            approvedBy: $actor,
            pillar: $this->config->defaultPillar,
            format: $parsed['format'],
            category: $parsed['category'],
            telegramChatId: $chatId,
        );

        if (!$result->ok || !$result->entity instanceof Topic) {
            $this->client->sendMessage($chatId, '⚠️ No se pudo guardar el guion: ' . self::esc($result->error ?? 'error desconocido'));

            return ['ok' => false, 'action' => 'script_submitted', 'error' => $result->error];
        }

        $topic = $result->entity;
        $topicId = $topic->id();
        \assert($topicId !== null);

        $formatBadge = $topic->format === ContentFormat::Reel30s ? '🎬 Reel' : '🖼 Carrusel';
        $catLabel = self::categoryLabel($topic->effectiveCategory());
        $activeThemeLabel = self::themeDisplayLabel($this->readChatTheme($chatId));

        $dispatchResult = null;
        if ($this->config->autoRender) {
            $dispatchResult = $this->dispatcher->dispatch($topicId, $chatId);
            $this->client->sendMessage(
                $chatId,
                \sprintf(
                    "⚙️ <b>Produciendo tu guion (#%s)</b>\n<b>%s</b>\n%s · %s · %s\n\nEstoy preparando la voz y el diseño visual. En cuanto esté listo te envío el preview aquí para tu aprobación.",
                    self::esc((string) $topicId),
                    self::esc($topic->title),
                    $formatBadge,
                    self::esc($catLabel),
                    self::esc($activeThemeLabel),
                ),
            );
        } else {
            $this->client->sendMessage(
                $chatId,
                \sprintf(
                    "📝 <b>Guion guardado (#%s)</b>\n<b>%s</b>\n%s · %s\n\nQuedó listo para producción.",
                    self::esc((string) $topicId),
                    self::esc($topic->title),
                    $formatBadge,
                    self::esc($catLabel),
                ),
            );
        }

        return [
            'ok' => true,
            'action' => 'script_submitted',
            'topicId' => $topicId,
            'dispatched' => $dispatchResult,
        ];
    }

    /**
     * @param array<string, mixed> $callback
     *
     * @return array<string, mixed>
     */
    private function handleCallbackQuery(array $callback): array
    {
        $callbackId = isset($callback['id']) && \is_string($callback['id']) ? $callback['id'] : '';
        $message = \is_array($callback['message'] ?? null) ? $callback['message'] : [];
        $chat = \is_array($message['chat'] ?? null) ? $message['chat'] : [];
        $from = \is_array($callback['from'] ?? null) ? $callback['from'] : [];

        $chatId = isset($chat['id']) ? (string) $chat['id'] : (isset($from['id']) ? (string) $from['id'] : '');
        if ($chatId === '' || !$this->config->isChatAllowed($chatId)) {
            if ($callbackId !== '') {
                $this->client->answerCallbackQuery($callbackId, 'No autorizado.');
            }

            return ['ok' => false, 'reason' => 'unauthorized_chat', 'chatId' => $chatId];
        }

        $username = isset($from['username']) && \is_string($from['username']) ? trim($from['username']) : '';
        $actor = $username !== '' ? \sprintf('telegram:%s:@%s', $chatId, $username) : \sprintf('telegram:%s', $chatId);
        $data = isset($callback['data']) && \is_string($callback['data']) ? trim($callback['data']) : '';

        if (!str_contains($data, ':')) {
            $this->client->answerCallbackQuery($callbackId, 'Acción no reconocida.');

            return ['ok' => false, 'action' => 'invalid_callback', 'data' => $data];
        }

        [$action, $topicId] = explode(':', $data, 2);
        $topicId = trim($topicId);

        if ($action === 'set_theme') {
            $normalized = self::normalizeThemeInput($topicId);
            if ($normalized === null) {
                $this->client->answerCallbackQuery($callbackId, 'Diseño no reconocido.');

                return ['ok' => false, 'action' => 'theme_set', 'error' => 'Diseño inválido.'];
            }

            $stored = $normalized === 'auto' ? null : $normalized;
            $this->writeChatTheme($chatId, $stored);
            $label = self::themeDisplayLabel($stored);
            $this->client->answerCallbackQuery($callbackId, 'Diseño: ' . $label);
            $this->client->sendMessage(
                $chatId,
                \sprintf(
                    "🎨 <b>Diseño visual activo</b>\n%s\n\nSe aplicará automáticamente a tus próximos carruseles y reels. Usa <code>/estilo</code> para cambiarlo cuando quieras.",
                    self::esc($label),
                ),
            );

            return ['ok' => true, 'action' => 'theme_set', 'theme' => $stored ?? 'auto'];
        }

        if ($action === 'pick_theme') {
            $topic = $this->topics->find($topicId);
            if ($topic === null) {
                $this->client->answerCallbackQuery($callbackId, 'Tema no encontrado.');

                return ['ok' => false, 'action' => 'pick_theme', 'error' => 'Tema no encontrado.'];
            }

            $current = \is_array($topic->visualPlan) && \is_string($topic->visualPlan['theme'] ?? null)
                ? $topic->visualPlan['theme']
                : null;
            $this->client->answerCallbackQuery($callbackId, 'Elige un diseño visual');
            $this->client->sendMessage(
                $chatId,
                self::formatThemeCatalogMessage($current, $topic),
                self::themePickerKeyboard($topicId, $current),
            );

            return ['ok' => true, 'action' => 'pick_theme', 'topicId' => $topicId];
        }

        if ($action === 'apply_theme') {
            if (!str_contains($topicId, ':')) {
                $this->client->answerCallbackQuery($callbackId, 'Selección inválida.');

                return ['ok' => false, 'action' => 'theme_applied', 'error' => 'Formato inválido.'];
            }
            [$targetTopicId, $rawTheme] = explode(':', $topicId, 2);
            $targetTopicId = trim($targetTopicId);
            $normalized = self::normalizeThemeInput($rawTheme);
            if ($normalized === null || $normalized === 'auto') {
                $this->client->answerCallbackQuery($callbackId, 'Diseño no válido.');

                return ['ok' => false, 'action' => 'theme_applied', 'error' => 'Diseño inválido.'];
            }

            $updated = $this->topics->setVisualTheme($targetTopicId, $normalized);
            if ($updated === null) {
                $this->client->answerCallbackQuery($callbackId, 'Tema no encontrado.');

                return ['ok' => false, 'action' => 'theme_applied', 'error' => 'Tema no encontrado.'];
            }

            $label = self::themeDisplayLabel($normalized);
            $this->client->answerCallbackQuery($callbackId, 'Aplicando ' . $label);

            $dispatched = null;
            $canRender = \in_array($updated->status, [TopicStatus::Rendered, TopicStatus::AudioReady, TopicStatus::Scripted], true);
            if ($this->config->autoRender && $canRender) {
                $dispatched = $this->dispatcher->dispatch($targetTopicId, $chatId);
                $this->client->sendMessage(
                    $chatId,
                    \sprintf(
                        "🎨 <b>Tema #%s · %s</b>\n<b>%s</b>\n\nGenerando el nuevo diseño visual. Te enviaré el preview aquí en cuanto esté listo.",
                        self::esc($targetTopicId),
                        self::esc($label),
                        self::esc($updated->title),
                    ),
                );
            } else {
                $this->client->sendMessage(
                    $chatId,
                    \sprintf(
                        "🎨 <b>Diseño actualizado (#%s)</b>\n%s\n\nSe usará al renderizar <b>%s</b>.",
                        self::esc($targetTopicId),
                        self::esc($label),
                        self::esc($updated->title),
                    ),
                );
            }

            return [
                'ok' => true,
                'action' => 'theme_applied',
                'topicId' => $targetTopicId,
                'theme' => $normalized,
                'dispatched' => $dispatched,
            ];
        }

        if ($action === 'copy_caption') {
            $topic = $this->topics->find($topicId);
            if ($topic === null) {
                $this->client->answerCallbackQuery($callbackId, 'Tema no encontrado.');

                return ['ok' => false, 'action' => 'caption_copied', 'error' => 'Tema no encontrado.'];
            }

            $clean = InstagramCaptionFormatter::clean($topic->igCaption ?? $topic->title, $topic->igHashtags);
            $this->client->answerCallbackQuery($callbackId, 'Usa el botón Copiar del recuadro');
            $this->client->sendMessage(
                $chatId,
                \sprintf('<pre><code class="language-instagram">%s</code></pre>', self::esc(mb_substr($clean, 0, 3800))),
            );

            return ['ok' => true, 'action' => 'caption_copied', 'topicId' => $topicId];
        }

        if ($action === 'idea_pick') {
            $approved = $this->topics->approve($topicId, $actor);
            if (!$approved->ok) {
                $this->client->answerCallbackQuery($callbackId, $approved->error ?? 'No se pudo aprobar el tema.');

                return ['ok' => false, 'action' => 'idea_picked', 'error' => $approved->error];
            }

            $topicTitle = $approved->entity instanceof Topic ? $approved->entity->title : ('Tema #' . $topicId);
            $this->topics->attachTelegramMessage($topicId, $chatId);
            $this->client->answerCallbackQuery($callbackId, 'Producción iniciada');

            $dispatched = null;
            if ($this->config->autoRender) {
                $dispatched = $this->dispatcher->dispatch($topicId, $chatId);
                $this->client->sendMessage(
                    $chatId,
                    \sprintf(
                        "⚙️ <b>Tema #%s en producción</b>\n<b>%s</b>\n\nEstoy preparando el contenido y el diseño visual. Te lo enviaré aquí en cuanto esté listo para tu revisión.",
                        self::esc($topicId),
                        self::esc($topicTitle),
                    ),
                );
            } else {
                $this->client->sendMessage(
                    $chatId,
                    \sprintf("✅ <b>Tema #%s aprobado</b>\n<b>%s</b>\n\nQuedó listo para producir.", self::esc($topicId), self::esc($topicTitle)),
                );
            }

            return [
                'ok' => true,
                'action' => 'idea_picked',
                'topicId' => $topicId,
                'approvedBy' => $actor,
                'dispatched' => $dispatched,
            ];
        }

        if ($action === 'pub_approve') {
            $res = $this->topics->approvePublish($topicId, $actor);
            if (!$res->ok) {
                $this->client->answerCallbackQuery($callbackId, $res->error ?? 'No se pudo aprobar.');

                return ['ok' => false, 'action' => 'publish_approved', 'error' => $res->error];
            }
            $topicTitle = $res->entity instanceof Topic ? $res->entity->title : ('Tema #' . $topicId);
            $this->client->answerCallbackQuery($callbackId, 'Publicación aprobada');
            $this->client->sendMessage(
                $chatId,
                \sprintf(
                    "✅ <b>Publicación aprobada (#%s)</b>\n<b>%s</b>\n\nTu contenido quedó listo para publicarse en <b>@elpinguinoconsombrero</b>.",
                    self::esc($topicId),
                    self::esc($topicTitle),
                ),
            );

            return ['ok' => true, 'action' => 'publish_approved', 'topicId' => $topicId, 'approvedBy' => $actor];
        }

        if ($action === 'pub_pause') {
            $res = $this->topics->pause($topicId, 'Pausado desde Telegram por ' . $actor);
            $this->client->answerCallbackQuery($callbackId, $res->ok ? 'Tema pausado.' : ($res->error ?? 'Error al pausar.'));
            if ($res->ok) {
                $this->client->sendMessage($chatId, \sprintf("⏸ <b>Tema #%s pausado</b>\nPuedes retomarlo cuando quieras.", self::esc($topicId)));
            }

            return ['ok' => $res->ok, 'action' => 'paused', 'topicId' => $topicId, 'error' => $res->error];
        }

        if ($action === 'pub_discard') {
            $res = $this->topics->discard($topicId, 'Descartado desde Telegram por ' . $actor);
            $this->client->answerCallbackQuery($callbackId, $res->ok ? 'Tema descartado.' : ($res->error ?? 'Error al descartar.'));
            if ($res->ok) {
                $this->client->sendMessage($chatId, \sprintf('🗑 <b>Tema #%s descartado</b>', self::esc($topicId)));
            }

            return ['ok' => $res->ok, 'action' => 'discarded', 'topicId' => $topicId, 'error' => $res->error];
        }

        $this->client->answerCallbackQuery($callbackId, 'Acción desconocida.');

        return ['ok' => false, 'action' => 'unknown_callback', 'data' => $data];
    }

    private static function hasMultiLineScript(string $text): bool
    {
        $lines = array_values(array_filter(
            array_map('trim', preg_split('/\R/', $text) ?: []),
            static fn (string $line): bool => $line !== '',
        ));
        if (\count($lines) < 2) {
            return false;
        }
        $firstAfterCmd = trim((string) preg_replace('/^\/(tema|reel|post|carrusel)\b\s*/iu', '', $lines[0]));

        // Si el título viene en la línea 1 (ej. "/reel Mi título\nGuion...") bastan 2 líneas;
        // si el comando viene solo en la línea 1 (ej. "/reel\nMi título\nGuion...") se necesitan 3 líneas.
        return $firstAfterCmd !== '' || \count($lines) >= 3;
    }

    /**
     * @return ?array{title: string, script: string, format: ContentFormat, category: ?ContentCategory}
     */
    private static function parseUserScript(
        string $text,
        ContentFormat $defaultFormat,
        ?ContentCategory $defaultCategory,
    ): ?array {
        if (preg_match('/^(?:\/(?:reel|post|carrusel|guion|tema)\b\s*)?(?:tema|t[ií]tulo)\s*:\s*(.+?)\R+gui[oó]n\s*:\s*(.+)/isu', trim($text), $matches) === 1) {
            $format = $defaultFormat;
            if (preg_match('/^\/(post|carrusel)\b/iu', trim($text)) === 1) {
                $format = ContentFormat::PostIg;
            } elseif (preg_match('/^\/reel\b/iu', trim($text)) === 1) {
                $format = ContentFormat::Reel30s;
            }
            $title = trim($matches[1]);
            $script = trim($matches[2]);
            if ($title !== '' && $script !== '') {
                return [
                    'title' => $title,
                    'script' => $script,
                    'format' => $format,
                    'category' => $defaultCategory,
                ];
            }
        }

        $lines = preg_split('/\R/', trim($text)) ?: [];
        if (\count($lines) < 2) {
            return null;
        }

        $header = trim($lines[0]);
        $format = $defaultFormat;
        $category = $defaultCategory;
        $inlineTitle = '';

        if (preg_match('/^\/(guion|reel|post|carrusel|tema)\b(.*)$/iu', $header, $cmdMatch) === 1) {
            $cmd = strtolower($cmdMatch[1]);
            $rest = trim($cmdMatch[2]);

            if ($cmd === 'post' || $cmd === 'carrusel') {
                $format = ContentFormat::PostIg;
            } elseif ($cmd === 'reel') {
                $format = ContentFormat::Reel30s;
            }

            if ($rest !== '') {
                if ($cmd === 'guion') {
                    // Si la primera línea de /guion solo tiene modificadores (ej. "/guion reel devops"),
                    // se consumen como opciones y el título viene en la línea siguiente.
                    // Si contiene texto normal (ej. "/guion Mi título aquí"), se usa directo como título.
                    $tokens = preg_split('/\s+/', $rest) ?: [];
                    $allModifiers = true;
                    $parsedFormat = $format;
                    $parsedCategory = $category;
                    foreach ($tokens as $tok) {
                        $lower = strtolower($tok);
                        if ($lower === 'post' || $lower === 'post-ig' || $lower === 'carrusel') {
                            $parsedFormat = ContentFormat::PostIg;
                        } elseif ($lower === 'reel' || $lower === 'reel-30s') {
                            $parsedFormat = ContentFormat::Reel30s;
                        } elseif (ContentCategory::tryFrom($lower) !== null) {
                            $parsedCategory = ContentCategory::from($lower);
                        } else {
                            $allModifiers = false;
                            break;
                        }
                    }

                    if ($allModifiers) {
                        $format = $parsedFormat;
                        $category = $parsedCategory;
                    } else {
                        $inlineTitle = $rest;
                    }
                } else {
                    $inlineTitle = $rest;
                }
            }

            array_shift($lines);
        }

        if ($inlineTitle !== '') {
            $scriptBody = trim(implode("\n", $lines));
            $scriptBody = trim((string) preg_replace('/^---+\R+/s', '', $scriptBody));
            $scriptBody = trim((string) preg_replace('/^gui[oó]n\s*:\s*/iu', '', $scriptBody));
            $title = trim((string) preg_replace('/^(tema|t[ií]tulo)\s*:\s*/iu', '', $inlineTitle));
            if ($title === '' || $scriptBody === '') {
                return null;
            }

            return [
                'title' => $title,
                'script' => $scriptBody,
                'format' => $format,
                'category' => $category,
            ];
        }

        $body = trim(implode("\n", $lines));
        if ($body === '') {
            return null;
        }

        if (preg_match('/^(.+?)\R+---+\R+(.+)$/s', $body, $parts) === 1) {
            $title = trim($parts[1]);
            $script = trim($parts[2]);
        } else {
            $bodyLines = preg_split('/\R/', $body) ?: [];
            $title = trim((string) array_shift($bodyLines));
            $script = trim(implode("\n", $bodyLines));
        }

        $title = trim((string) preg_replace('/^(tema|t[ií]tulo)\s*:\s*/iu', '', $title));
        $script = trim((string) preg_replace('/^gui[oó]n\s*:\s*/iu', '', $script));

        if ($title === '' || $script === '') {
            return null;
        }

        return [
            'title' => $title,
            'script' => $script,
            'format' => $format,
            'category' => $category,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function approvalKeyboard(string $topicId, string $cleanCaption): array
    {
        $rows = [];
        // Telegram Bot API limita CopyTextButton (`copy_text`) a 256 caracteres;
        // para descripciones más largas el copiado nativo de 1 clic vive en el bloque
        // `<pre><code class="language-instagram">` del mensaje de revisión.
        if (mb_strlen($cleanCaption) <= 256) {
            $rows[] = [
                ['text' => '📋 Copiar descripción IG', 'copy_text' => ['text' => $cleanCaption]],
            ];
        }

        $rows[] = [
            ['text' => '✅ Aprobar publicación IG', 'callback_data' => 'pub_approve:' . $topicId],
        ];
        $rows[] = [
            ['text' => '🎨 Cambiar diseño', 'callback_data' => 'pick_theme:' . $topicId],
        ];
        $rows[] = [
            ['text' => '⏸ Pausar', 'callback_data' => 'pub_pause:' . $topicId],
            ['text' => '❌ Descartar', 'callback_data' => 'pub_discard:' . $topicId],
        ];

        return ['inline_keyboard' => $rows];
    }

    private static function formatMediaHeader(Topic $topic): string
    {
        $badge = $topic->format === ContentFormat::Reel30s ? '🎬 Reel' : '🖼 Carrusel';
        $themeId = \is_array($topic->visualPlan) && \is_string($topic->visualPlan['theme'] ?? null)
            ? $topic->visualPlan['theme']
            : null;
        $themeSuffix = $themeId !== null && isset(self::VISUAL_THEMES[$themeId])
            ? ' · ' . self::VISUAL_THEMES[$themeId]['label']
            : '';

        return mb_substr(
            \sprintf('%s <b>#%s · %s</b>%s', $badge, self::esc((string) $topic->id()), self::esc($topic->title), self::esc($themeSuffix)),
            0,
            1000,
        );
    }

    private static function formatReviewMessage(Topic $topic, string $cleanCaption): string
    {
        $header = \sprintf(
            "📋 <b>Descripción lista para Instagram (#%s)</b>\n",
            self::esc((string) $topic->id()),
        );
        $footer = mb_strlen($cleanCaption) <= 256
            ? "\n<i>Toca el botón de copiar en la esquina del recuadro o abajo para pegar en @elpinguinoconsombrero.</i>"
            : "\n<i>Toca el botón de copiar en la esquina superior del recuadro para pegar en @elpinguinoconsombrero.</i>";
        $wrapperOverhead = mb_strlen('<pre><code class="language-instagram"></code></pre>');
        $maxBody = max(200, 4096 - mb_strlen($header) - mb_strlen($footer) - $wrapperOverhead - 64);

        return $header
            . '<pre><code class="language-instagram">'
            . self::esc(mb_substr($cleanCaption, 0, $maxBody))
            . '</code></pre>'
            . $footer;
    }

    /**
     * @param list<Topic> $items
     */
    private static function formatTopicList(array $items, string $view): string
    {
        if ($items === []) {
            return \sprintf('📭 No hay contenido en la vista <b>%s</b>.', self::esc($view));
        }

        $lines = [\sprintf('📋 <b>Lista de contenido</b> <i>(%s)</i>', self::esc($view))];
        foreach ($items as $t) {
            $formatIcon = $t->format === ContentFormat::Reel30s ? '🎬' : '🖼';
            $statusLabel = self::statusLabel($t);
            $lines[] = '';
            $lines[] = \sprintf('%s <b>#%s · %s</b>', $formatIcon, self::esc((string) $t->id()), self::esc($t->title));
            $lines[] = \sprintf('<i>%s · %s</i>', self::esc($statusLabel), self::esc(self::categoryLabel($t->effectiveCategory())));
        }

        return implode("\n", $lines);
    }

    private static function categoryLabel(ContentCategory $category): string
    {
        return match ($category) {
            ContentCategory::Tips => 'Tips',
            ContentCategory::Roadmap => 'Roadmap',
            ContentCategory::Noticias => 'Noticias',
            ContentCategory::Devops => 'DevOps',
        };
    }

    private static function statusLabel(Topic $topic): string
    {
        if ($topic->status === TopicStatus::Rendered && $topic->publishApprovedBy !== null) {
            return 'Aprobado para IG';
        }

        return match ($topic->status) {
            TopicStatus::Idea => 'Idea',
            TopicStatus::Prioritized => 'Priorizado',
            TopicStatus::Approved => 'Aprobado',
            TopicStatus::Scripted => 'Con guion',
            TopicStatus::AudioReady => 'Audio listo',
            TopicStatus::Rendered => 'Listo para revisar',
            TopicStatus::Paused => 'Pausado',
            TopicStatus::Published => 'Publicado',
            TopicStatus::Discarded => 'Descartado',
        };
    }

    private static function esc(string $text): string
    {
        return htmlspecialchars($text, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function looksLikeIdeasRequest(string $text): bool
    {
        return preg_match('/\b(ideas?|opciones?|temas?|sugiere|prop[oó]n|recomienda)\b/iu', $text) === 1
            && preg_match('/\b(dame|genera|sugiere|prop[oó]n|quiero|necesito|publicar|contenido|reel|post|carrusel|\d+)\b/iu', $text) === 1;
    }

    /**
     * @return array{0: int, 1: ?string}
     */
    private static function parseIdeasPrompt(string $text): array
    {
        $clean = trim((string) preg_replace('/^\/ideas\b\s*/i', '', $text));
        $count = 3;
        if (preg_match('/\b([1-5])\b/', $clean, $m) === 1) {
            $count = (int) $m[1];
            $clean = trim((string) preg_replace('/\b' . $m[1] . '\b/', '', $clean, 1));
        }

        $focus = trim((string) preg_replace(
            '/^(dame|genera|sugiere|prop[oó]n|quiero)\s+|(opciones?|ideas?|temas?)\s*(de|sobre|para)?\s*|para\s+publicar/iu',
            '',
            $clean,
        ));
        $focus = trim((string) preg_replace('/\s+/', ' ', $focus));

        return [$count, $focus !== '' ? $focus : null];
    }

    private static function helpText(): string
    {
        return implode("\n", [
            '🐧 <b>Estudio creativo · @elpinguinoconsombrero</b>',
            '',
            '🎬 <b>Crear Reel con tu título y guion (1 mensaje):</b>',
            "<code>/reel Título de tu video\nEscribe aquí tu guion completo…</code>",
            '',
            '🖼 <b>Crear Carrusel con tu título y guion (1 mensaje):</b>',
            "<code>/post Título de tu carrusel\nEscribe aquí los puntos o guion…</code>",
            '',
            '<i>(También funciona sin comando escribiendo <code>Título: ...</code> y en la siguiente línea <code>Guion: ...</code>)</i>',
            '',
            '🎨 <code>/estilo</code> — Elegir diseño visual (Fedora, Ubuntu, Mint, Canva…)',
            '✨ <code>/ideas 3 devops</code> — Pedir 3 sugerencias con botones',
            '📝 <code>/tema Título</code> — Guardar una idea rápida',
            '👀 <code>/preview 14</code> — Ver el diseño listo para aprobar',
            '📋 <code>/list ready</code> — Ver contenido disponible',
        ]);
    }

    /**
     * Gestiona `/estilo`, `/estilo <tema>` y `/estilo <id> <tema>`.
     *
     * @return array<string, mixed>
     */
    private function handleThemeCommand(string $chatId, string $text): array
    {
        $rest = trim((string) preg_replace('/^\/(estilo|dise[nñ]o|visual)\b\s*/iu', '', $text));
        if ($rest === '') {
            $current = $this->readChatTheme($chatId);
            $this->client->sendMessage(
                $chatId,
                self::formatThemeCatalogMessage($current),
                self::themePickerKeyboard(null, $current),
            );

            return ['ok' => true, 'action' => 'theme_list', 'current' => $current ?? 'auto'];
        }

        $tokens = preg_split('/\s+/', $rest) ?: [];
        if (\count($tokens) >= 2 && ctype_digit($tokens[0])) {
            $topicId = $tokens[0];
            $normalized = self::normalizeThemeInput($tokens[1]);
            if ($normalized === null || $normalized === 'auto') {
                $this->client->sendMessage(
                    $chatId,
                    "⚠️ Diseño no reconocido.\nUsa <code>/estilo</code> para ver los 7 diseños disponibles.",
                );

                return ['ok' => false, 'action' => 'theme_applied', 'error' => 'Diseño inválido.'];
            }

            $updated = $this->topics->setVisualTheme($topicId, $normalized);
            if ($updated === null) {
                $this->client->sendMessage($chatId, \sprintf('⚠️ No encontré el tema #%s.', self::esc($topicId)));

                return ['ok' => false, 'action' => 'theme_applied', 'error' => 'Tema no encontrado.'];
            }

            $label = self::themeDisplayLabel($normalized);
            $dispatched = null;
            $canRender = \in_array($updated->status, [TopicStatus::Rendered, TopicStatus::AudioReady, TopicStatus::Scripted], true);
            if ($this->config->autoRender && $canRender) {
                $dispatched = $this->dispatcher->dispatch($topicId, $chatId);
                $this->client->sendMessage(
                    $chatId,
                    \sprintf(
                        "🎨 <b>Tema #%s · %s</b>\n<b>%s</b>\n\nGenerando el nuevo diseño visual. Te enviaré el preview aquí en cuanto esté listo.",
                        self::esc($topicId),
                        self::esc($label),
                        self::esc($updated->title),
                    ),
                );
            } else {
                $this->client->sendMessage(
                    $chatId,
                    \sprintf("🎨 <b>Diseño actualizado (#%s)</b>\n%s", self::esc($topicId), self::esc($label)),
                );
            }

            return ['ok' => true, 'action' => 'theme_applied', 'topicId' => $topicId, 'theme' => $normalized, 'dispatched' => $dispatched];
        }

        $normalized = self::normalizeThemeInput($tokens[0] ?? '');
        if ($normalized === null) {
            $current = $this->readChatTheme($chatId);
            $this->client->sendMessage(
                $chatId,
                "⚠️ Diseño no reconocido.\n\n" . self::formatThemeCatalogMessage($current),
                self::themePickerKeyboard(null, $current),
            );

            return ['ok' => false, 'action' => 'theme_set', 'error' => 'Diseño inválido.'];
        }

        $stored = $normalized === 'auto' ? null : $normalized;
        $this->writeChatTheme($chatId, $stored);
        $label = self::themeDisplayLabel($stored);
        $this->client->sendMessage(
            $chatId,
            \sprintf(
                "🎨 <b>Diseño visual activo</b>\n%s\n\nSe aplicará automáticamente a tus próximos carruseles y reels.",
                self::esc($label),
            ),
        );

        return ['ok' => true, 'action' => 'theme_set', 'theme' => $stored ?? 'auto'];
    }

    private static function normalizeThemeInput(string $raw): ?string
    {
        $key = strtolower(trim($raw));
        $key = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], $key);

        return match ($key) {
            'auto', 'automatico', 'random', 'rotar' => 'auto',
            'fedora', 'workstation', 'adwaita' => 'fedora',
            'ubuntu', 'yaru' => 'ubuntu',
            'mint', 'cinnamon', 'linuxmint' => 'mint',
            'pop_os', 'popos', 'pop-os', 'pop!_os', 'pop', 'cosmic' => 'pop_os',
            'omarchy', 'omarchi', 'hyprland', 'arch', 'tokyonight' => 'omarchy',
            'flat', 'canva', 'plano' => 'flat',
            'gnome2005', 'gnome', 'clasico' => 'gnome2005',
            'neon', 'circuito' => 'neon',
            'ide', 'vscode', 'editor' => 'ide',
            default => null,
        };
    }

    private static function themeDisplayLabel(?string $theme): string
    {
        if ($theme === null || !isset(self::VISUAL_THEMES[$theme])) {
            return '🎲 Automático (rotación sin repetir)';
        }
        $meta = self::VISUAL_THEMES[$theme];

        return $meta['icon'] . ' ' . $meta['label'];
    }

    private static function formatThemeCatalogMessage(?string $currentTheme, ?Topic $topic = null): string
    {
        $lines = $topic !== null
            ? [
                \sprintf('🎨 <b>Elige el diseño visual para #%s</b>', self::esc((string) $topic->id())),
                \sprintf('<i>%s</i>', self::esc($topic->title)),
            ]
            : [
                '🎨 <b>Diseños visuales disponibles</b>',
                \sprintf('Activo ahora: <b>%s</b>', self::esc(self::themeDisplayLabel($currentTheme))),
            ];

        $lines[] = '';
        foreach (self::VISUAL_THEMES as $id => $meta) {
            $mark = $currentTheme === $id ? ' ✅' : '';
            $lines[] = \sprintf('%s <b>%s</b>%s', $meta['icon'], self::esc($meta['label']), $mark);
            $lines[] = \sprintf('<i>%s</i> (<code>%s</code>)', self::esc($meta['desc']), self::esc($id));
        }

        if ($topic === null) {
            $autoMark = $currentTheme === null ? ' ✅' : '';
            $lines[] = '';
            $lines[] = \sprintf('🎲 <b>Automático</b>%s — <i>rota entre todos sin repetir</i>', $autoMark);
        }

        $lines[] = '';
        $lines[] = $topic !== null
            ? '👇 <i>Toca un diseño para regenerar este visual:</i>'
            : '👇 <i>Toca un diseño para usarlo en tus próximos carruseles y reels:</i>';

        return implode("\n", $lines);
    }

    /**
     * @return array<string, mixed>
     */
    private static function themePickerKeyboard(?string $topicId, ?string $currentTheme): array
    {
        $rows = [];
        if ($topicId === null) {
            $autoLabel = ($currentTheme === null ? '✅ ' : '') . '🎲 Automático (sin repetir)';
            $rows[] = [
                ['text' => $autoLabel, 'callback_data' => 'set_theme:auto'],
            ];
        }

        $buttons = [];
        foreach (self::VISUAL_THEMES as $id => $meta) {
            $prefix = $currentTheme === $id ? '✅ ' : '';
            $cb = $topicId !== null ? \sprintf('apply_theme:%s:%s', $topicId, $id) : ('set_theme:' . $id);
            $buttons[] = [
                'text' => $prefix . $meta['icon'] . ' ' . $meta['label'],
                'callback_data' => $cb,
            ];
        }

        foreach (array_chunk($buttons, 2) as $pair) {
            $rows[] = $pair;
        }

        return ['inline_keyboard' => $rows];
    }

    private function readChatTheme(string $chatId): ?string
    {
        $state = $this->readState();
        $themes = $state['chatThemes'] ?? null;
        if (!\is_array($themes)) {
            return null;
        }
        $val = $themes[$chatId] ?? null;

        return \is_string($val) && isset(self::VISUAL_THEMES[$val]) ? $val : null;
    }

    private function writeChatTheme(string $chatId, ?string $theme): void
    {
        $state = $this->readState();
        $themes = \is_array($state['chatThemes'] ?? null) ? $state['chatThemes'] : [];
        if ($theme === null) {
            unset($themes[$chatId]);
        } else {
            $themes[$chatId] = $theme;
        }
        $state['chatThemes'] = $themes;
        $this->writeState($state);
    }

    private function readLastUpdateId(): ?int
    {
        $state = $this->readState();
        if (isset($state['lastUpdateId']) && is_numeric($state['lastUpdateId'])) {
            return (int) $state['lastUpdateId'];
        }

        return null;
    }

    private function writeLastUpdateId(int $lastUpdateId): void
    {
        $state = $this->readState();
        $state['lastUpdateId'] = $lastUpdateId;
        $this->writeState($state);
    }

    /**
     * @return array<string, mixed>
     */
    private function readState(): array
    {
        if (!is_file($this->config->statePath)) {
            return [];
        }
        $raw = file_get_contents($this->config->statePath);
        if (!\is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);

        return \is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<string, mixed> $state
     */
    private function writeState(array $state): void
    {
        $dir = \dirname($this->config->statePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $state['updatedAt'] = gmdate('c');
        file_put_contents(
            $this->config->statePath,
            json_encode($state, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
        );
    }

    private function notifyError(?string $chatId, int|string $topicId, string $message): void
    {
        if ($chatId !== null && trim($chatId) !== '') {
            $this->client->sendMessage($chatId, \sprintf("⚠️ <b>Tema #%s</b>\n%s", self::esc((string) $topicId), self::esc($message)));
        }
    }

    /**
     * @param array<string, mixed> $response
     */
    private static function extractMessageId(array $response): ?int
    {
        $result = $response['result'] ?? null;
        if (\is_array($result)) {
            if (isset($result['message_id']) && is_numeric($result['message_id'])) {
                return (int) $result['message_id'];
            }
            $first = $result[0] ?? null;
            if (\is_array($first) && isset($first['message_id']) && is_numeric($first['message_id'])) {
                return (int) $first['message_id'];
            }
        }

        return null;
    }
}
