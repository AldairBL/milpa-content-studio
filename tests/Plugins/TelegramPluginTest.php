<?php

declare(strict_types=1);

namespace App\Tests\Plugins;

use App\Plugins\PinguinoContentPlugin\Domain\ContentFormat;
use App\Plugins\PinguinoContentPlugin\Domain\Pillar;
use App\Plugins\PinguinoContentPlugin\Domain\Topic;
use App\Plugins\PinguinoContentPlugin\Domain\TopicStatus;
use App\Plugins\PinguinoContentPlugin\Domain\VisualIdentityPlanner;
use App\Plugins\PinguinoContentPlugin\Service\TopicService;
use App\Plugins\TelegramPlugin\Contract\ContentAdvisorInterface;
use App\Plugins\TelegramPlugin\Contract\ProductionDispatcherInterface;
use App\Plugins\TelegramPlugin\Contract\TelegramClientInterface;
use App\Plugins\TelegramPlugin\Controllers\TelegramWebhookController;
use App\Plugins\TelegramPlugin\Operations\TelegramOperations;
use App\Plugins\TelegramPlugin\Service\TelegramBotService;
use App\Plugins\TelegramPlugin\Service\TelegramConfig;
use Milpa\Data\InMemoryRepository;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;

final class TelegramPluginTest extends TestCase
{
    /**
     * @param list<string> $allowedChatIds
     *
     * @return array{
     *     repo: InMemoryRepository<Topic>,
     *     topics: TopicService,
     *     client: FakeTelegramClient,
     *     dispatcher: FakeProductionDispatcher,
     *     advisor: FakeContentAdvisor,
     *     bot: TelegramBotService
     * }
     */
    private function makeFixture(array $allowedChatIds = ['123456'], bool $autoRender = true): array
    {
        /** @var InMemoryRepository<Topic> $repo */
        $repo = new InMemoryRepository(Topic::class);
        $topics = new TopicService($repo, \dirname(__DIR__, 2));
        $client = new FakeTelegramClient();
        $dispatcher = new FakeProductionDispatcher();
        $advisor = new FakeContentAdvisor();
        $config = new TelegramConfig(
            botToken: 'test-bot-token',
            webhookSecret: 'super-secret-token',
            allowedChatIds: $allowedChatIds,
            apiBaseUrl: 'https://api.telegram.org',
            defaultFormat: ContentFormat::Reel30s,
            defaultPillar: Pillar::HacksArquitectura,
            defaultCategory: null,
            autoRender: $autoRender,
            statePath: sys_get_temp_dir() . '/pinguino_tg_state_' . bin2hex(random_bytes(4)) . '.json',
        );

        $bot = new TelegramBotService($topics, $client, $dispatcher, $config, $advisor);

        return [
            'repo' => $repo,
            'topics' => $topics,
            'client' => $client,
            'dispatcher' => $dispatcher,
            'advisor' => $advisor,
            'bot' => $bot,
        ];
    }

    public function testUnauthorizedChatIsRejectedFailClosed(): void
    {
        $f = $this->makeFixture(['123456']);

        $result = $f['bot']->handleUpdate([
            'update_id' => 1,
            'message' => [
                'message_id' => 10,
                'chat' => ['id' => 999999],
                'from' => ['username' => 'intruder'],
                'text' => '/tema Intento no autorizado',
            ],
        ]);

        self::assertFalse($result['ok']);
        self::assertSame('unauthorized_chat', $result['reason']);
        self::assertCount(0, $f['topics']->list());
    }

    public function testUserCanRequestTopicAndSubmitCustomScriptViaTelegram(): void
    {
        $f = $this->makeFixture(['123456'], autoRender: true);

        // 1. Solicitar solo un tema
        $resTema = $f['bot']->handleUpdate([
            'update_id' => 2,
            'message' => [
                'message_id' => 11,
                'chat' => ['id' => 123456],
                'from' => ['username' => 'aldair'],
                'text' => '/tema Docker Compose Watch en local',
            ],
        ]);
        self::assertTrue($resTema['ok']);
        self::assertSame('topic_proposed', $resTema['action']);

        // 2. Enviar tema + guion directo para que Milpa solo genere visual y voz
        $resGuion = $f['bot']->handleUpdate([
            'update_id' => 3,
            'message' => [
                'message_id' => 12,
                'chat' => ['id' => 123456],
                'from' => ['username' => 'aldair'],
                'text' => "/guion reel devops\nHealthchecks en Docker\n---\nSi tu contenedor corre pero no responde, Docker no lo reinicia.\nAgrega HEALTHCHECK en tu Dockerfile para detectar fallos a tiempo.",
            ],
        ]);
        self::assertTrue($resGuion['ok']);
        self::assertSame('script_submitted', $resGuion['action']);

        $topics = $f['topics']->list();
        self::assertCount(2, $topics);

        $scripted = $topics[0];
        self::assertSame(TopicStatus::Scripted, $scripted->status);
        self::assertSame('user', $scripted->scriptSource);
        self::assertSame('telegram:123456:@aldair', $scripted->approvedBy);
        self::assertSame('123456', $scripted->telegramChatId);
        self::assertSame([$scripted->id()], $f['dispatcher']->dispatchedIds);
    }

    public function testSendPreviewAndInlineApprovalCallbacksWorkEndToEnd(): void
    {
        $f = $this->makeFixture(['123456']);

        $tmpVideo = tempnam(sys_get_temp_dir(), 'tg_reel_') . '.mp4';
        $tmpImg1 = tempnam(sys_get_temp_dir(), 'tg_slide1_') . '.png';
        $tmpImg2 = tempnam(sys_get_temp_dir(), 'tg_slide2_') . '.png';
        file_put_contents($tmpVideo, 'fake-mp4-bytes');
        file_put_contents($tmpImg1, 'fake-png-1');
        file_put_contents($tmpImg2, 'fake-png-2');

        try {
            // Reel renderizado
            $reelId = $f['repo']->save(new Topic(
                id: null,
                slug: 'reel-preview-test',
                title: 'Reel Preview Test',
                pillar: Pillar::HacksArquitectura,
                format: ContentFormat::Reel30s,
                status: TopicStatus::Rendered,
                score: 90,
                approvedBy: 'telegram:123456:@aldair',
                igCaption: 'Descripción lista para IG #dev #linux',
                igHashtags: ['#dev', '#linux'],
                videoPath: $tmpVideo,
                createdAt: '2026-12-17T00:00:00+00:00',
                updatedAt: '2026-12-17T00:00:00+00:00',
                telegramChatId: '123456',
            ));

            $sentReel = $f['bot']->sendPreview($reelId);
            self::assertTrue($sentReel['ok']);
            self::assertCount(1, $f['client']->videos);
            self::assertSame($tmpVideo, $f['client']->videos[0]['videoPath']);
            // El mensaje completo con la descripción limpia + botones va en sendMessage (límite 4096, sin truncar a 1024)
            $reelPrompt = $f['client']->messages[\count($f['client']->messages) - 1];
            self::assertNotNull($reelPrompt['replyMarkup']);
            self::assertSame('📋 Copiar descripción IG', $reelPrompt['replyMarkup']['inline_keyboard'][0][0]['text']);

            $reloadedReel = $f['topics']->find($reelId);
            self::assertSame(502, $reloadedReel?->telegramMessageId);

            // Confirmación desde botón inline en Telegram
            $cbApprove = $f['bot']->handleUpdate([
                'update_id' => 4,
                'callback_query' => [
                    'id' => 'cbq-1',
                    'from' => ['id' => 123456, 'username' => 'aldair'],
                    'message' => ['message_id' => 501, 'chat' => ['id' => 123456]],
                    'data' => 'pub_approve:' . $reelId,
                ],
            ]);
            self::assertTrue($cbApprove['ok']);
            self::assertSame('publish_approved', $cbApprove['action']);

            $afterApprove = $f['topics']->find($reelId);
            self::assertSame(TopicStatus::Rendered, $afterApprove?->status);
            self::assertSame('telegram:123456:@aldair', $afterApprove?->publishApprovedBy);
            self::assertNotNull($afterApprove?->publishApprovedAt);

            // Carrusel post-ig renderizado + pausa desde botón inline
            $postId = $f['repo']->save(new Topic(
                id: null,
                slug: 'post-preview-test',
                title: 'Carrusel Preview Test',
                pillar: Pillar::MundoDev,
                format: ContentFormat::PostIg,
                status: TopicStatus::Rendered,
                score: 85,
                approvedBy: 'telegram:123456:@aldair',
                igCaption: 'Carrusel listo #tech',
                igHashtags: ['#tech'],
                imagePaths: [$tmpImg1, $tmpImg2],
                createdAt: '2026-12-17T00:00:00+00:00',
                updatedAt: '2026-12-17T00:00:00+00:00',
                telegramChatId: '123456',
            ));

            $sentPost = $f['bot']->sendPreview($postId);
            self::assertTrue($sentPost['ok']);
            self::assertCount(1, $f['client']->mediaGroups);
            self::assertCount(2, $f['client']->mediaGroups[0]['imagePaths']);
            $shortReviewMsg = $f['client']->messages[\count($f['client']->messages) - 1];
            self::assertSame('Carrusel listo #tech', $shortReviewMsg['replyMarkup']['inline_keyboard'][0][0]['copy_text']['text']);

            $cbPause = $f['bot']->handleUpdate([
                'update_id' => 5,
                'callback_query' => [
                    'id' => 'cbq-2',
                    'from' => ['id' => 123456, 'username' => 'aldair'],
                    'message' => ['message_id' => 502, 'chat' => ['id' => 123456]],
                    'data' => 'pub_pause:' . $postId,
                ],
            ]);
            self::assertTrue($cbPause['ok']);
            self::assertSame(TopicStatus::Paused, $f['topics']->find($postId)?->status);

            // Descripción larga (>1024 chars) con Markdown: no se corta, usa bloque con botón nativo Copiar y sin botón duplicado
            $longMdCaption = "**Webhooks sin verificar:** valida *raw body* y `curl` con tenant_id.\n\n"
                . str_repeat("Detalle técnico importante para producción sin cortes. ", 24)
                . "\n\nGuarda este carrusel completo.";
            $longPostId = $f['repo']->save(new Topic(
                id: null,
                slug: 'post-long-caption-test',
                title: 'Carrusel Descripción Larga',
                pillar: Pillar::HacksArquitectura,
                format: ContentFormat::PostIg,
                status: TopicStatus::Rendered,
                score: 90,
                approvedBy: 'telegram:123456:@aldair',
                igCaption: $longMdCaption,
                igHashtags: ['#seguridad', '#saas'],
                imagePaths: [$tmpImg1, $tmpImg2],
                createdAt: '2026-12-17T00:00:00+00:00',
                updatedAt: '2026-12-17T00:00:00+00:00',
                telegramChatId: '123456',
            ));

            $sentLong = $f['bot']->sendPreview($longPostId);
            self::assertTrue($sentLong['ok']);
            $reviewMsg = $f['client']->messages[\count($f['client']->messages) - 1];
            self::assertStringContainsString('<pre><code class="language-instagram">', $reviewMsg['text']);
            self::assertStringContainsString('</code></pre>', $reviewMsg['text']);
            self::assertStringContainsString('Guarda este carrusel completo.', $reviewMsg['text']);
            self::assertStringContainsString('#seguridad #saas', $reviewMsg['text']);
            self::assertStringNotContainsString('**', $reviewMsg['text']);
            self::assertStringNotContainsString('`curl`', $reviewMsg['text']);
            self::assertStringContainsString('tenant_id', $reviewMsg['text']);
            self::assertSame('pub_approve:' . $longPostId, $reviewMsg['replyMarkup']['inline_keyboard'][0][0]['callback_data']);

            // Compatibilidad hacia atrás para mensajes previos con callback copy_caption:<id>
            $cbCopy = $f['bot']->handleUpdate([
                'update_id' => 6,
                'callback_query' => [
                    'id' => 'cbq-copy-1',
                    'from' => ['id' => 123456, 'username' => 'aldair'],
                    'message' => ['message_id' => 510, 'chat' => ['id' => 123456]],
                    'data' => 'copy_caption:' . $longPostId,
                ],
            ]);
            self::assertTrue($cbCopy['ok']);
            self::assertSame('caption_copied', $cbCopy['action']);
            $copyMsg = $f['client']->messages[\count($f['client']->messages) - 1];
            self::assertStringStartsWith('<pre><code class="language-instagram">', $copyMsg['text']);
            self::assertStringEndsWith('</code></pre>', $copyMsg['text']);
            self::assertStringContainsString('Guarda este carrusel completo.', $copyMsg['text']);
            self::assertStringNotContainsString('**', $copyMsg['text']);
        } finally {
            @unlink($tmpVideo);
            @unlink($tmpImg1);
            @unlink($tmpImg2);
        }
    }

    public function testWebhookControllerEnforcesSecretTokenAndJsonValidation(): void
    {
        $f = $this->makeFixture(['123456']);
        $controller = new TelegramWebhookController($f['bot'], 'super-secret-token');

        // Sin header secreto -> 403 fail-closed
        $forbidden = $controller->handle(new ServerRequest('POST', '/telegram/webhook', [], '{}'));
        self::assertSame(403, $forbidden->getStatusCode());

        // Header incorrecto -> 403
        $wrongSecret = $controller->handle(new ServerRequest(
            'POST',
            '/telegram/webhook',
            ['X-Telegram-Bot-Api-Secret-Token' => 'bad-secret'],
            '{}',
        ));
        self::assertSame(403, $wrongSecret->getStatusCode());

        // JSON inválido -> 400
        $badJson = $controller->handle(new ServerRequest(
            'POST',
            '/telegram/webhook',
            ['X-Telegram-Bot-Api-Secret-Token' => 'super-secret-token'],
            'not-json',
        ));
        self::assertSame(400, $badJson->getStatusCode());

        // Válido -> 200 y crea el tema
        $validBody = json_encode([
            'update_id' => 10,
            'message' => [
                'message_id' => 20,
                'chat' => ['id' => 123456],
                'from' => ['username' => 'aldair'],
                'text' => '/tema Webhook Milpa Telegram',
            ],
        ], JSON_THROW_ON_ERROR);

        $ok = $controller->handle(new ServerRequest(
            'POST',
            '/telegram/webhook',
            ['X-Telegram-Bot-Api-Secret-Token' => 'super-secret-token'],
            $validBody,
        ));
        self::assertSame(200, $ok->getStatusCode());
        self::assertCount(1, $f['topics']->list());
    }

    public function testTelegramOperationsAreFullyClassified(): void
    {
        $f = $this->makeFixture(['123456']);
        $ops = (new TelegramOperations($f['bot']))->operations();
        self::assertCount(4, $ops);

        foreach ($ops as $op) {
            self::assertTrue(
                $op->effects->isFullyClassified(),
                \sprintf('La operación %s debe tener EffectProfile completo.', $op->name),
            );
        }
    }

    public function testNaturalLanguageAndIdeasCommandProposeThreeOptionsAndAllowPickingOne(): void
    {
        $f = $this->makeFixture(['123456'], autoRender: true);

        // Solicitud en lenguaje natural: "dame 3 opciones de temas para publicar"
        $res = $f['bot']->handleUpdate([
            'update_id' => 20,
            'message' => [
                'message_id' => 30,
                'chat' => ['id' => 123456],
                'from' => ['username' => 'aldair'],
                'text' => 'dame 3 opciones de temas de devops para publicar',
            ],
        ]);

        self::assertTrue($res['ok']);
        self::assertSame('ideas_proposed', $res['action']);
        self::assertSame(3, $res['count']);
        self::assertCount(3, $f['topics']->list());

        // El mensaje final enviado a Telegram debe incluir teclado inline con 3 botones idea_pick:<id>
        $lastMessage = $f['client']->messages[\count($f['client']->messages) - 1];
        self::assertNotNull($lastMessage['replyMarkup']);
        self::assertCount(3, $lastMessage['replyMarkup']['inline_keyboard']);

        $pickedId = $f['topics']->list()[0]->id();
        self::assertNotNull($pickedId);

        // El usuario toca el botón de la opción elegida -> aprueba y despacha producción (draft + voz + render)
        $pickRes = $f['bot']->handleUpdate([
            'update_id' => 21,
            'callback_query' => [
                'id' => 'cbq-pick-1',
                'from' => ['id' => 123456, 'username' => 'aldair'],
                'message' => ['message_id' => 502, 'chat' => ['id' => 123456]],
                'data' => 'idea_pick:' . $pickedId,
            ],
        ]);

        self::assertTrue($pickRes['ok']);
        self::assertSame('idea_picked', $pickRes['action']);

        $approvedTopic = $f['topics']->find($pickedId);
        self::assertSame(TopicStatus::Approved, $approvedTopic?->status);
        self::assertSame('telegram:123456:@aldair', $approvedTopic?->approvedBy);
        self::assertSame([(string) $pickedId], array_map('strval', $f['dispatcher']->dispatchedIds));

        // Ningún mensaje al usuario debe exponer detalles internos (ollama, pinguino-ds, telegram:<id>)
        foreach ($f['client']->messages as $msg) {
            self::assertStringNotContainsStringIgnoringCase('ollama', $msg['text']);
            self::assertStringNotContainsStringIgnoringCase('pinguino-ds', $msg['text']);
            self::assertStringNotContainsString('telegram:123456', $msg['text']);
        }
        self::assertStringContainsString('<b>', $lastMessage['text']);
        self::assertStringContainsString('<blockquote>', $lastMessage['text']);
    }

    public function testThemeSelectorCommandAndPerTopicThemeSwitchWorkEndToEnd(): void
    {
        $f = $this->makeFixture(['123456'], autoRender: true);

        // 1) /estilo lista los 7 diseños disponibles + Automático con teclado inline
        $listRes = $f['bot']->handleUpdate([
            'update_id' => 30,
            'message' => [
                'message_id' => 40,
                'chat' => ['id' => 123456],
                'from' => ['username' => 'aldair'],
                'text' => '/estilo',
            ],
        ]);
        self::assertTrue($listRes['ok']);
        self::assertSame('theme_list', $listRes['action']);
        self::assertSame('auto', $listRes['current']);

        $catalogMsg = $f['client']->messages[\count($f['client']->messages) - 1];
        foreach (['Fedora', 'Ubuntu', 'Linux Mint', 'Pop!_OS', 'Omarchy', 'Plano estilo Canva', 'GNOME 2005', 'Neón circuito', 'Editor IDE'] as $name) {
            self::assertStringContainsString($name, $catalogMsg['text']);
        }
        self::assertSame('set_theme:auto', $catalogMsg['replyMarkup']['inline_keyboard'][0][0]['callback_data']);

        // 2) Tocar botón set_theme:fedora guarda preferencia del chat
        $setRes = $f['bot']->handleUpdate([
            'update_id' => 31,
            'callback_query' => [
                'id' => 'cbq-theme-1',
                'from' => ['id' => 123456, 'username' => 'aldair'],
                'message' => ['message_id' => 501, 'chat' => ['id' => 123456]],
                'data' => 'set_theme:fedora',
            ],
        ]);
        self::assertTrue($setRes['ok']);
        self::assertSame('theme_set', $setRes['action']);
        self::assertSame('fedora', $setRes['theme']);

        // 3) Alias por texto: /estilo canva -> flat, /estilo omarchi -> omarchy, /estilo cosmic -> pop_os
        $aliasRes = $f['bot']->handleUpdate([
            'update_id' => 32,
            'message' => [
                'message_id' => 41,
                'chat' => ['id' => 123456],
                'from' => ['username' => 'aldair'],
                'text' => '/estilo canva',
            ],
        ]);
        self::assertTrue($aliasRes['ok']);
        self::assertSame('flat', $aliasRes['theme']);

        $omarchiRes = $f['bot']->handleUpdate([
            'update_id' => 320,
            'message' => [
                'message_id' => 42,
                'chat' => ['id' => 123456],
                'from' => ['username' => 'aldair'],
                'text' => '/estilo omarchi',
            ],
        ]);
        self::assertTrue($omarchiRes['ok']);
        self::assertSame('omarchy', $omarchiRes['theme']);

        $popRes = $f['bot']->handleUpdate([
            'update_id' => 321,
            'message' => [
                'message_id' => 43,
                'chat' => ['id' => 123456],
                'from' => ['username' => 'aldair'],
                'text' => '/estilo pop_os',
            ],
        ]);
        self::assertTrue($popRes['ok']);
        self::assertSame('pop_os', $popRes['theme']);

        // 4) Cambiar diseño de un tema específico ya renderizado -> actualiza visualPlan y despacha re-render
        $topicId = $f['repo']->save(new Topic(
            id: null,
            slug: 'carrusel-cambio-tema',
            title: 'Carrusel con cambio de diseño',
            pillar: Pillar::HacksArquitectura,
            format: ContentFormat::PostIg,
            status: TopicStatus::Rendered,
            score: 90,
            approvedBy: 'telegram:123456:@aldair',
            igCaption: 'Caption limpio',
            igHashtags: ['#linux'],
            createdAt: '2026-12-17T00:00:00+00:00',
            updatedAt: '2026-12-17T00:00:00+00:00',
            telegramChatId: '123456',
        ));

        $pickRes = $f['bot']->handleUpdate([
            'update_id' => 33,
            'callback_query' => [
                'id' => 'cbq-pick-theme',
                'from' => ['id' => 123456, 'username' => 'aldair'],
                'message' => ['message_id' => 505, 'chat' => ['id' => 123456]],
                'data' => 'pick_theme:' . $topicId,
            ],
        ]);
        self::assertTrue($pickRes['ok']);
        self::assertSame('pick_theme', $pickRes['action']);

        $applyRes = $f['bot']->handleUpdate([
            'update_id' => 34,
            'callback_query' => [
                'id' => 'cbq-apply-mint',
                'from' => ['id' => 123456, 'username' => 'aldair'],
                'message' => ['message_id' => 506, 'chat' => ['id' => 123456]],
                'data' => 'apply_theme:' . $topicId . ':mint',
            ],
        ]);
        self::assertTrue($applyRes['ok']);
        self::assertSame('theme_applied', $applyRes['action']);
        self::assertSame('mint', $applyRes['theme']);

        $updated = $f['topics']->find($topicId);
        self::assertNotNull($updated);
        self::assertIsArray($updated->visualPlan);
        self::assertNull(VisualIdentityPlanner::validate($updated->visualPlan));
        self::assertSame('mint', $updated->visualPlan['theme']);
        self::assertSame('cinnamon', $updated->visualPlan['palette']);
        self::assertSame([(string) $topicId], array_map('strval', $f['dispatcher']->dispatchedIds));

        // 5) Aplicar pop_os y omarchy vía callback_query valida paletas cosmic y tokyonight
        $applyPop = $f['bot']->handleUpdate([
            'update_id' => 35,
            'callback_query' => [
                'id' => 'cbq-apply-pop-os',
                'from' => ['id' => 123456, 'username' => 'aldair'],
                'message' => ['message_id' => 507, 'chat' => ['id' => 123456]],
                'data' => 'apply_theme:' . $topicId . ':pop_os',
            ],
        ]);
        self::assertTrue($applyPop['ok']);
        self::assertSame('pop_os', $applyPop['theme']);
        $updatedPop = $f['topics']->find($topicId);
        self::assertNotNull($updatedPop);
        self::assertIsArray($updatedPop->visualPlan);
        self::assertNull(VisualIdentityPlanner::validate($updatedPop->visualPlan));
        self::assertSame('pop_os', $updatedPop->visualPlan['theme']);
        self::assertSame('cosmic', $updatedPop->visualPlan['palette']);

        $applyOmarchy = $f['bot']->handleUpdate([
            'update_id' => 36,
            'callback_query' => [
                'id' => 'cbq-apply-omarchy',
                'from' => ['id' => 123456, 'username' => 'aldair'],
                'message' => ['message_id' => 508, 'chat' => ['id' => 123456]],
                'data' => 'apply_theme:' . $topicId . ':omarchy',
            ],
        ]);
        self::assertTrue($applyOmarchy['ok']);
        self::assertSame('omarchy', $applyOmarchy['theme']);
        $updatedOmarchy = $f['topics']->find($topicId);
        self::assertNotNull($updatedOmarchy);
        self::assertIsArray($updatedOmarchy->visualPlan);
        self::assertNull(VisualIdentityPlanner::validate($updatedOmarchy->visualPlan));
        self::assertSame('omarchy', $updatedOmarchy->visualPlan['theme']);
        self::assertSame('tokyonight', $updatedOmarchy->visualPlan['palette']);
    }

    public function testSimpleSingleMessageTitleAndScriptCommandsWorkForReelPostAndPlainText(): void
    {
        $f = $this->makeFixture(['123456'], autoRender: true);

        // 1) /reel Título + salto de línea + guion (sin --- ni flags)
        $reelRes = $f['bot']->handleUpdate([
            'update_id' => 40,
            'message' => [
                'message_id' => 60,
                'chat' => ['id' => 123456],
                'from' => ['username' => 'aldair'],
                'text' => "/reel Protege tus commits con llave física\n¿Sabías que cualquiera puede firmar commits con tu nombre en Git? Usa una YubiKey.",
            ],
        ]);
        self::assertTrue($reelRes['ok']);
        self::assertSame('script_submitted', $reelRes['action']);
        $reelTopic = $f['topics']->find($reelRes['topicId']);
        self::assertSame(ContentFormat::Reel30s, $reelTopic?->format);
        self::assertSame('Protege tus commits con llave física', $reelTopic?->title);
        self::assertStringContainsString('YubiKey', (string) $reelTopic?->script30s);

        // 2) /post Título + salto de línea + guion -> carrusel
        $postRes = $f['bot']->handleUpdate([
            'update_id' => 41,
            'message' => [
                'message_id' => 61,
                'chat' => ['id' => 123456],
                'from' => ['username' => 'aldair'],
                'text' => "/post 3 pasos para firmar commits\nPaso 1: genera llave.\nPaso 2: configúrala en Git.",
            ],
        ]);
        self::assertTrue($postRes['ok']);
        self::assertSame('script_submitted', $postRes['action']);
        $postTopic = $f['topics']->find($postRes['topicId']);
        self::assertSame(ContentFormat::PostIg, $postTopic?->format);
        self::assertSame('3 pasos para firmar commits', $postTopic?->title);

        // 3) /guion Título directo sin modificadores ni ---
        $guionRes = $f['bot']->handleUpdate([
            'update_id' => 42,
            'message' => [
                'message_id' => 62,
                'chat' => ['id' => 123456],
                'from' => ['username' => 'aldair'],
                'text' => "/guion Docker sin root\nNunca corras contenedores como root en producción.",
            ],
        ]);
        self::assertTrue($guionRes['ok']);
        self::assertSame('script_submitted', $guionRes['action']);
        self::assertSame('Docker sin root', $f['topics']->find($guionRes['topicId'])?->title);

        // 4) Texto plano sin comando con acentos: Título: ... / Guión: ...
        $plainRes = $f['bot']->handleUpdate([
            'update_id' => 43,
            'message' => [
                'message_id' => 63,
                'chat' => ['id' => 123456],
                'from' => ['username' => 'aldair'],
                'text' => "Título: Logs estructurados en JSON\nGuión: Deja de imprimir strings planos y usa JSON en producción.",
            ],
        ]);
        self::assertTrue($plainRes['ok']);
        self::assertSame('script_submitted', $plainRes['action']);
        self::assertSame('Logs estructurados en JSON', $f['topics']->find($plainRes['topicId'])?->title);
    }
}

final class FakeTelegramClient implements TelegramClientInterface
{
    /** @var list<array{chatId: string, text: string, replyMarkup: ?array<string, mixed>}> */
    public array $messages = [];

    /** @var list<array{chatId: string, videoPath: string, caption: string, replyMarkup: ?array<string, mixed>}> */
    public array $videos = [];

    /** @var list<array{chatId: string, imagePaths: list<string>, caption: string}> */
    public array $mediaGroups = [];

    /** @var list<array{id: string, text: string}> */
    public array $callbackAnswers = [];

    private int $nextMessageId = 500;

    public function sendMessage(string $chatId, string $text, ?array $replyMarkup = null): array
    {
        ++$this->nextMessageId;
        $this->messages[] = ['chatId' => $chatId, 'text' => $text, 'replyMarkup' => $replyMarkup];

        return ['ok' => true, 'result' => ['message_id' => $this->nextMessageId]];
    }

    public function sendVideo(string $chatId, string $videoPath, string $caption, ?array $replyMarkup = null): array
    {
        ++$this->nextMessageId;
        $this->videos[] = [
            'chatId' => $chatId,
            'videoPath' => $videoPath,
            'caption' => $caption,
            'replyMarkup' => $replyMarkup,
        ];

        return ['ok' => true, 'result' => ['message_id' => $this->nextMessageId]];
    }

    public function sendMediaGroup(string $chatId, array $imagePaths, string $caption): array
    {
        ++$this->nextMessageId;
        $this->mediaGroups[] = ['chatId' => $chatId, 'imagePaths' => $imagePaths, 'caption' => $caption];

        return ['ok' => true, 'result' => [['message_id' => $this->nextMessageId]]];
    }

    public function answerCallbackQuery(string $callbackQueryId, string $text = ''): array
    {
        $this->callbackAnswers[] = ['id' => $callbackQueryId, 'text' => $text];

        return ['ok' => true];
    }

    public function getUpdates(?int $offset = null, int $timeoutSec = 0): array
    {
        return ['ok' => true, 'result' => []];
    }

    public function setWebhook(string $url, ?string $secretToken = null): array
    {
        return ['ok' => true, 'description' => 'Webhook was set'];
    }
}

final class FakeProductionDispatcher implements ProductionDispatcherInterface
{
    /** @var list<int|string> */
    public array $dispatchedIds = [];

    public function dispatch(int|string $topicId, ?string $chatId = null): array
    {
        $this->dispatchedIds[] = $topicId;

        return ['ok' => true, 'mode' => 'fake', 'topicId' => $topicId];
    }
}

final class FakeContentAdvisor implements ContentAdvisorInterface
{
    public function modelLabel(): string
    {
        return 'ollama:test-model';
    }

    public function proposeIdeas(int $count = 3, ?string $focus = null, array $existingTitles = []): array
    {
        $ideas = [
            [
                'title' => 'Docker Healthchecks en producción',
                'pillar' => 'backend-devops-fullstack',
                'category' => 'devops',
                'format' => 'reel-30s',
                'score' => 92,
                'hook' => 'Tu contenedor corre pero tu API está muerta',
                'summary' => 'Usa HEALTHCHECK para reiniciar contenedores colgados.',
            ],
            [
                'title' => 'Roadmap DevOps 2026 sin humo',
                'pillar' => 'backend-devops-fullstack',
                'category' => 'roadmap',
                'format' => 'post-ig',
                'score' => 88,
                'hook' => 'Aprende en el orden correcto',
                'summary' => 'Linux, redes, Docker, CI/CD y Kubernetes.',
            ],
            [
                'title' => 'Por qué usar Circuit Breakers en APIs',
                'pillar' => 'hacks-arquitectura',
                'category' => 'tips',
                'format' => 'reel-30s',
                'score' => 85,
                'hook' => 'Un microservicio lento tumba todo tu sistema',
                'summary' => 'Corta llamadas fallidas antes de saturar threads.',
            ],
        ];

        return ['ok' => true, 'ideas' => \array_slice($ideas, 0, $count)];
    }

    public function draftTopic(Topic $topic): array
    {
        return [
            'ok' => true,
            'igCaption' => 'Caption generado por Ollama para ' . $topic->title . ' #devops #linux',
            'igHashtags' => ['#devops', '#linux', '#elpinguinoconsombrero'],
            'hook' => 'Gancho generado para ' . $topic->title,
            'script30s' => 'Guion fonético de prueba para dóker y kubernétis.',
            'scenes' => [
                ['type' => 'intro', 'durationSec' => 2.5, 'data' => ['title' => $topic->title, 'hook' => 'Hook', 'category' => 'devops']],
                ['type' => 'tip', 'data' => ['kicker' => 'DEVOPS', 'title' => $topic->title, 'caption' => 'Usa healthchecks']],
                ['type' => 'outro', 'durationSec' => 3.0, 'data' => ['cta' => 'Sígueme en @elpinguinoconsombrero']],
            ],
        ];
    }
}
