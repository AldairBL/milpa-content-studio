<?php

declare(strict_types=1);

namespace App\Tests\Plugins;

use App\Plugins\PinguinoContentPlugin\Domain\ContentFormat;
use App\Plugins\PinguinoContentPlugin\Domain\Pillar;
use App\Plugins\PinguinoContentPlugin\Domain\Topic;
use App\Plugins\PinguinoContentPlugin\Domain\TopicStatus;
use App\Plugins\PinguinoContentPlugin\Domain\VisualIdentityPlanner;
use App\Plugins\PinguinoContentPlugin\Operations\ContentOperations;
use App\Plugins\PinguinoContentPlugin\Service\TopicService;
use Milpa\Data\InMemoryRepository;
use Milpa\Data\RepositoryFactory;
use Milpa\StateMachine\TransitionCode;
use PHPUnit\Framework\TestCase;

final class PinguinoContentPluginTest extends TestCase
{
    private function makeService(): TopicService
    {
        /** @var InMemoryRepository<Topic> $repo */
        $repo = new InMemoryRepository(Topic::class);

        return new TopicService($repo, \dirname(__DIR__, 2));
    }

    public function testStateMachineGuardsEnforceHumanApprovalAndOrder(): void
    {
        $service = $this->makeService();
        $topic = $service->propose(
            title: 'Por qué usar máquinas de estados en PHP 8.3',
            pillar: Pillar::HacksArquitectura,
            format: ContentFormat::Reel30s,
            score: 85,
        );
        self::assertNotNull($topic->id());
        self::assertSame(TopicStatus::Idea, $topic->status);

        // No se puede redactar sin aprobación previa
        $refusedDraft = $service->draft(
            id: $topic->id(),
            igCaption: 'Caption de prueba',
            igHashtags: ['#php', '#arquitectura'],
            hook: 'Deja los if/else gigantes',
            script30s: 'Guion de prueba de 30 segundos.',
            scenes: [
                ['title' => 'Escena 1', 'badge' => 'TIP', 'terminalLines' => ['$ php -v']],
                ['title' => 'Escena 2', 'badge' => 'MILPA', 'terminalLines' => ['✓ ok']],
            ],
        );
        self::assertFalse($refusedDraft->ok);

        // No se puede aprobar sin approver
        $refusedApprove = $service->approve($topic->id(), '');
        self::assertFalse($refusedApprove->ok);

        // Aprobación humana válida
        $approved = $service->approve($topic->id(), 'aldair');
        self::assertTrue($approved->ok);
        self::assertSame(TopicStatus::Approved->value, $approved->to);

        // Ahora sí permite redactar
        $drafted = $service->draft(
            id: $topic->id(),
            igCaption: 'Caption listo para @elpinguinoconsombrero',
            igHashtags: ['#php', '#milpa'],
            hook: 'Deja los if/else gigantes',
            script30s: 'Guion de prueba de 30 segundos.',
            scenes: [
                ['title' => 'Escena 1', 'badge' => 'TIP', 'terminalLines' => ['$ php -v']],
                ['title' => 'Escena 2', 'badge' => 'MILPA', 'terminalLines' => ['✓ ok']],
            ],
        );
        self::assertTrue($drafted->ok);
        self::assertSame(TopicStatus::Scripted->value, $drafted->to);

        // Un reel-30s no puede publicarse sin haberse renderizado
        $refusedPublish = $service->publish($topic->id());
        self::assertFalse($refusedPublish->ok);
    }

    public function testFilteredListingAndUniqueSlug(): void
    {
        $service = $this->makeService();
        $a = $service->propose('Docker Multi-stage en 30s', Pillar::BackendDevOpsFullStack, ContentFormat::Reel30s, 60);
        $b = $service->propose('Docker Multi-stage en 30s', Pillar::BackendDevOpsFullStack, ContentFormat::PostIg, 95);

        self::assertNotSame($a->slug, $b->slug);

        $listed = $service->list(pillar: Pillar::BackendDevOpsFullStack);
        self::assertCount(2, $listed);
        self::assertSame(95, $listed[0]->score);
    }

    public function testOperationsAreFullyClassified(): void
    {
        $ops = (new ContentOperations($this->makeService()))->operations();
        self::assertCount(16, $ops);

        foreach ($ops as $op) {
            self::assertTrue(
                $op->effects->isFullyClassified(),
                \sprintf('La operación %s debe tener EffectProfile completo.', $op->name),
            );
        }
    }

    public function testSqliteRepositoryPersistsQueriesAndMigratesFromJson(): void
    {
        $tmpDir = sys_get_temp_dir() . '/pinguino_sqlite_' . bin2hex(random_bytes(4));
        mkdir($tmpDir, 0775, true);
        $dbPath = $tmpDir . '/test.sqlite';
        $jsonPath = $tmpDir . '/topics.json';

        $seed = [
            '1' => [
                'id' => 1,
                'slug' => 'tema-uno',
                'title' => 'Tema Uno',
                'pillar' => 'hacks-arquitectura',
                'category' => 'tips',
                'format' => 'reel-30s',
                'status' => 'rendered',
                'score' => 90,
                'createdAt' => '2026-12-16T00:00:00+00:00',
                'updatedAt' => '2026-12-16T00:00:00+00:00',
            ],
            '2' => [
                'id' => 2,
                'slug' => 'tema-dos',
                'title' => 'Tema Dos',
                'pillar' => 'mundo-dev',
                'category' => 'noticias',
                'format' => 'post-ig',
                'status' => 'idea',
                'score' => 70,
                'createdAt' => '2026-12-16T00:00:00+00:00',
                'updatedAt' => '2026-12-16T00:00:00+00:00',
            ],
        ];
        file_put_contents($jsonPath, json_encode($seed, JSON_THROW_ON_ERROR));

        try {
            /** @var \Milpa\Data\RepositoryInterface<Topic> $repo */
            $repo = RepositoryFactory::fromConfig(['driver' => 'sqlite', 'path' => $dbPath], Topic::class);

            self::assertSame(2, TopicService::migrateFromJsonIfEmpty($repo, $jsonPath));
            // Idempotente: si ya hay filas, no vuelve a importar
            self::assertSame(0, TopicService::migrateFromJsonIfEmpty($repo, $jsonPath));

            $service = new TopicService($repo, \dirname(__DIR__, 2));
            $all = $service->list();
            self::assertCount(2, $all);
            self::assertSame(1, $all[0]->id());

            $approved = $service->approve(2, 'aldair');
            self::assertTrue($approved->ok);

            // Reabrir desde un nuevo SqliteRepository verifica persistencia real en disco
            /** @var \Milpa\Data\RepositoryInterface<Topic> $reopened */
            $reopened = RepositoryFactory::fromConfig(['driver' => 'sqlite', 'path' => $dbPath], Topic::class);
            $found = $reopened->find(2);
            self::assertInstanceOf(Topic::class, $found);
            self::assertSame(TopicStatus::Approved, $found->status);
        } finally {
            @unlink($dbPath);
            @unlink($jsonPath);
            @rmdir($tmpDir);
        }
    }

    public function testPauseResumeAndOperationalListViews(): void
    {
        $service = $this->makeService();

        $pending = $service->propose('Tema pendiente', Pillar::MundoDev, ContentFormat::PostIg, 60);

        $pausedTopic = $service->propose('Tema pausado', Pillar::HacksArquitectura, ContentFormat::PostIg, 75);
        $service->approve($pausedTopic->id(), 'aldair');
        $service->draft($pausedTopic->id(), 'Caption', ['#php'], 'Hook', 'Script', [
            ['kind' => 'cover', 'title' => 'Portada'],
            ['kind' => 'tip', 'title' => 'Tip', 'code' => 'echo 1;'],
        ]);
        $paused = $service->pause($pausedTopic->id(), 'Esperando revisión');
        self::assertTrue($paused->ok);
        self::assertSame(TopicStatus::Paused->value, $paused->to);
        self::assertSame('scripted', $paused->entity?->pausedFrom);

        // Mientras está pausado no se puede publicar
        $refusedWhilePaused = $service->publish($pausedTopic->id());
        self::assertFalse($refusedWhilePaused->ok);

        // Publicado
        $publishedTopic = $service->propose('Tema publicado', Pillar::MundoDev, ContentFormat::PostIg, 80);
        $service->approve($publishedTopic->id(), 'aldair');
        $service->draft($publishedTopic->id(), 'Caption', ['#php'], 'Hook', 'Script', [
            ['kind' => 'cover', 'title' => 'Portada'],
            ['kind' => 'news', 'title' => 'Noticia', 'items' => ['Punto 1']],
        ]);
        $published = $service->publish($publishedTopic->id());
        self::assertTrue($published->ok);

        // Vistas operativas
        self::assertCount(1, $service->list(view: 'pending'));
        self::assertSame($pending->id(), $service->list(view: 'pending')[0]->id());

        self::assertCount(1, $service->list(view: 'paused'));
        self::assertSame($pausedTopic->id(), $service->list(view: 'paused')[0]->id());

        self::assertCount(1, $service->list(view: 'published'));
        self::assertSame($publishedTopic->id(), $service->list(view: 'published')[0]->id());

        self::assertCount(0, $service->list(view: 'ready'));

        // Reanudar restaura exactamente a scripted (vuelve a pending)
        $resumed = $service->resume($pausedTopic->id());
        self::assertTrue($resumed->ok);
        self::assertSame(TopicStatus::Scripted->value, $resumed->to);
        self::assertCount(0, $service->list(view: 'paused'));
        self::assertCount(2, $service->list(view: 'pending'));
    }

    public function testUserScriptSubmissionTelegramTraceabilityAndPublishApproval(): void
    {
        $service = $this->makeService();

        // Fail-closed: no se puede crear desde guion del usuario sin aprobación humana explícita
        $refused = $service->submitUserScript(
            title: 'Cómo usar healthchecks en Docker',
            script: "Si tu contenedor corre pero no responde, Docker no lo reinicia.\nAgrega HEALTHCHECK en tu Dockerfile y evita caídas silenciosas.",
            approvedBy: '',
            pillar: Pillar::BackendDevOpsFullStack,
            format: ContentFormat::Reel30s,
            telegramChatId: '123456789',
        );
        self::assertFalse($refused->ok);

        // Envío válido desde Telegram: transita idea -> approved -> scripted sin saltarse guardas
        $submitted = $service->submitUserScript(
            title: 'Cómo usar healthchecks en Docker',
            script: "Si tu contenedor corre pero no responde, Docker no lo reinicia.\nAgrega HEALTHCHECK en tu Dockerfile para verificar tu endpoint cada 30 segundos.\nAsí el orquestador reinicia el servicio antes de que tus usuarios lo noten.",
            approvedBy: 'telegram:123456789',
            pillar: Pillar::BackendDevOpsFullStack,
            format: ContentFormat::Reel30s,
            telegramChatId: '123456789',
        );
        self::assertTrue($submitted->ok);
        self::assertSame(TopicStatus::Scripted->value, $submitted->to);

        $topic = $submitted->entity;
        self::assertInstanceOf(Topic::class, $topic);
        self::assertSame('user', $topic->scriptSource);
        self::assertSame('telegram:123456789', $topic->approvedBy);
        self::assertSame('123456789', $topic->telegramChatId);
        self::assertNotNull($topic->igCaption);
        self::assertNotEmpty($topic->igHashtags);
        self::assertGreaterThanOrEqual(2, \count($topic->scenes));

        // Fail-closed: no se puede aprobar para publicación si aún no está en estado rendered
        $refusedApprovePub = $service->approvePublish($topic->id(), 'telegram:123456789');
        self::assertFalse($refusedApprovePub->ok);

        // Registrar mensaje de preview de Telegram y simular topic rendered en repositorio SQLite/memoria
        $linked = $service->attachTelegramMessage($topic->id(), '123456789', 9001);
        self::assertInstanceOf(Topic::class, $linked);
        self::assertSame(9001, $linked->telegramMessageId);
    }

    public function testApprovePublishRecordsHumanConfirmationWithoutMarkingPublished(): void
    {
        /** @var InMemoryRepository<Topic> $repo */
        $repo = new InMemoryRepository(Topic::class);
        $rendered = new Topic(
            id: null,
            slug: 'reel-listo-telegram',
            title: 'Reel listo para aprobar en Telegram',
            pillar: Pillar::HacksArquitectura,
            format: ContentFormat::Reel30s,
            status: TopicStatus::Rendered,
            score: 90,
            approvedBy: 'telegram:555',
            igCaption: 'Caption listo para Instagram #dev',
            igHashtags: ['#dev', '#arquitectura'],
            videoPath: '/tmp/fake-reel.mp4',
            createdAt: '2026-12-17T00:00:00+00:00',
            updatedAt: '2026-12-17T00:00:00+00:00',
            telegramChatId: '555',
        );
        $id = $repo->save($rendered);
        $service = new TopicService($repo, \dirname(__DIR__, 2));

        // Sin approvedBy falla cerrado
        $refused = $service->approvePublish($id, '');
        self::assertFalse($refused->ok);

        // Con approvedBy registra aprobación visual SIN marcar published (Slice D diferido)
        $approved = $service->approvePublish($id, 'telegram:555');
        self::assertTrue($approved->ok);
        self::assertInstanceOf(Topic::class, $approved->entity);
        self::assertSame(TopicStatus::Rendered, $approved->entity->status);
        self::assertSame('telegram:555', $approved->entity->publishApprovedBy);
        self::assertNotNull($approved->entity->publishApprovedAt);

        // La vista operativa approved_to_publish devuelve únicamente temas rendered aprobados para publicar
        $queue = $service->list(view: 'approved_to_publish');
        self::assertCount(1, $queue);
        self::assertSame($id, $queue[0]->id());
    }

    public function testScriptSceneBuilderAlwaysEmitsSchemaSafePinguinoDsScenes(): void
    {
        $service = $this->makeService();
        $res = $service->submitUserScript(
            title: 'Healthchecks en Docker para producción',
            script: "Si tu contenedor corre pero tu API se congela, Docker no lo reinicia.\nAgrega HEALTHCHECK en tu Dockerfile para detectar fallos.\nAsí tu servicio se recupera solo.",
            approvedBy: 'telegram:123456789',
            pillar: Pillar::BackendDevOpsFullStack,
            format: ContentFormat::Reel30s,
        );
        self::assertTrue($res->ok);
        $topic = $res->entity;
        self::assertInstanceOf(Topic::class, $topic);
        self::assertNotEmpty($topic->scenes);

        foreach ($topic->scenes as $scene) {
            $type = $scene['type'] ?? null;
            $data = $scene['data'] ?? null;
            self::assertIsString($type);
            self::assertIsArray($data);
            if ($type === 'tip') {
                self::assertIsString($data['code'] ?? null);
                self::assertNotSame('', trim((string) $data['code']));
                self::assertIsString($data['title'] ?? null);
            }
            if ($type === 'terminal') {
                self::assertIsArray($data['lines'] ?? null);
                self::assertNotEmpty($data['lines']);
                foreach ($data['lines'] as $line) {
                    self::assertIsString($line['cmd'] ?? null);
                    self::assertNotSame('', trim((string) $line['cmd']));
                }
            }
            if ($type === 'pipeline') {
                self::assertIsArray($data['steps'] ?? null);
                self::assertNotEmpty($data['steps']);
            }
        }
    }

    public function testScriptSceneBuilderStripsBracketedStageDirectionsAndKeepsFullNarrative(): void
    {
        $service = $this->makeService();
        $script = <<<'SCRIPT'
[GANCHO | 0-3s]
¿Y si alguien pudiera hacerse pasar por ti en GitHub con solo tu computadora?
[DESARROLLO | 3-20s]
Existe una solución: la YubiKey.
Es una llave física de seguridad que te permite firmar tus commits con una clave privada protegida por hardware.
Así, aunque alguien copie tu configuración de Git, no podrá firmar como tú sin tener tu dispositivo.
[CIERRE | 20-30s]
Además, GitHub puede mostrar tus commits como verificados.
Más seguridad, más confianza y mejores prácticas como desarrollador.
¿Ya conocías esta tecnología? 🔐
SCRIPT;

        $res = $service->submitUserScript(
            title: '¿Sabías que puedes proteger tus commits con una llave física?',
            script: $script,
            approvedBy: 'telegram:999000111',
            pillar: Pillar::HacksArquitectura,
            format: ContentFormat::Reel30s,
        );
        self::assertTrue($res->ok);
        $topic = $res->entity;
        self::assertInstanceOf(Topic::class, $topic);

        self::assertStringNotContainsString('[GANCHO', (string) $topic->hook);
        self::assertStringNotContainsString('[GANCHO', (string) $topic->script30s);
        self::assertStringNotContainsString('[DESARROLLO', (string) $topic->script30s);
        self::assertStringNotContainsString('[CIERRE', (string) $topic->script30s);
        self::assertStringNotContainsString('[GANCHO', (string) $topic->igCaption);
        self::assertStringContainsString('YubiKey', (string) $topic->script30s);
        self::assertStringContainsString('verificados', (string) $topic->script30s);

        $serializedScenes = json_encode($topic->scenes, \JSON_UNESCAPED_UNICODE) ?: '';
        self::assertStringNotContainsString('[GANCHO', $serializedScenes);
        self::assertStringNotContainsString('[DESARROLLO', $serializedScenes);
        self::assertStringNotContainsString('[CIERRE', $serializedScenes);
        self::assertStringContainsString('YubiKey', $serializedScenes);
        self::assertStringContainsString('verificados', $serializedScenes);
    }

    public function testVisualIdentityPlanPersistenceReproducibilityAndWindowExclusion(): void
    {
        $tmpDir = sys_get_temp_dir() . '/pinguino_vp_' . bin2hex(random_bytes(4));
        mkdir($tmpDir, 0775, true);
        $dbPath = $tmpDir . '/test.sqlite';

        try {
            /** @var \Milpa\Data\RepositoryInterface<Topic> $repo */
            $repo = RepositoryFactory::fromConfig(['driver' => 'sqlite', 'path' => $dbPath], Topic::class);
            $service = new TopicService($repo, \dirname(__DIR__, 2));

            $ensure = new \ReflectionMethod(TopicService::class, 'ensureVisualPlan');

            // 7 asignaciones consecutivas dentro del mismo segundo
            /** @var list<Topic> $assigned */
            $assigned = [];
            $seenSignatures = [];
            for ($i = 1; $i <= 7; ++$i) {
                $topic = $service->propose('Tema Identidad ' . $i, Pillar::BackendDevOpsFullStack, ContentFormat::Reel30s, 80);
                self::assertNull($topic->visualPlan);

                /** @var Topic $withPlan */
                $withPlan = $ensure->invoke($service, $topic);
                self::assertIsArray($withPlan->visualPlan);
                self::assertNull(VisualIdentityPlanner::validate($withPlan->visualPlan));

                $sig = $withPlan->visualPlan['signature'];
                self::assertArrayNotHasKey($sig, $seenSignatures, 'Ninguna pieza debe repetir huella global.');
                $seenSignatures[$sig] = true;

                // No repetir pareja theme:palette en las últimas 5 asignaciones
                $pair = $withPlan->visualPlan['theme'] . ':' . $withPlan->visualPlan['palette'];
                for ($j = max(0, \count($assigned) - VisualIdentityPlanner::PAIR_WINDOW); $j < \count($assigned); ++$j) {
                    $prev = $assigned[$j]->visualPlan;
                    \assert(\is_array($prev));
                    self::assertNotSame($prev['theme'] . ':' . $prev['palette'], $pair);
                }

                $assigned[] = $withPlan;
            }

            // Reproducibilidad y persistencia real en SQLite
            /** @var \Milpa\Data\RepositoryInterface<Topic> $reopened */
            $reopened = RepositoryFactory::fromConfig(['driver' => 'sqlite', 'path' => $dbPath], Topic::class);
            $reloaded = $reopened->find($assigned[0]->id());
            self::assertInstanceOf(Topic::class, $reloaded);
            self::assertSame($assigned[0]->visualPlan, $reloaded->visualPlan);

            /** @var Topic $rechecked */
            $rechecked = $ensure->invoke(new TopicService($reopened, \dirname(__DIR__, 2)), $reloaded);
            self::assertSame($assigned[0]->visualPlan, $rechecked->visualPlan);
        } finally {
            @unlink($dbPath);
            @rmdir($tmpDir);
        }
    }

    public function testRenderFailsClosedOnInvalidOrCorruptVisualPlan(): void
    {
        /** @var InMemoryRepository<Topic> $repo */
        $repo = new InMemoryRepository(Topic::class);
        $service = new TopicService($repo, \dirname(__DIR__, 2));

        $cases = [
            'empty' => [],
            'unknown_theme' => [
                'theme' => 'no-existe',
                'palette' => 'sombrero',
                'pattern' => 'grid',
                'composition' => 'card',
                'motion' => 'snap',
                'signature' => 'no-existe:sombrero:grid:card:snap',
            ],
            'unknown_palette' => [
                'theme' => 'flat',
                'palette' => 'fantasma',
                'pattern' => 'grid',
                'composition' => 'card',
                'motion' => 'snap',
                'signature' => 'flat:fantasma:grid:card:snap',
            ],
            'tampered_signature' => [
                'theme' => 'flat',
                'palette' => 'sombrero',
                'pattern' => 'grid',
                'composition' => 'card',
                'motion' => 'snap',
                'signature' => 'ide:aurora:orbit:split:build',
            ],
        ];

        foreach ($cases as $label => $badPlan) {
            $postId = $repo->save(Topic::fromArray([
                'slug' => 'bad-post-' . $label,
                'title' => 'Bad Post ' . $label,
                'pillar' => 'hacks-arquitectura',
                'format' => 'post-ig',
                'status' => 'scripted',
                'scenes' => [
                    ['kind' => 'cover', 'title' => 'Portada'],
                    ['kind' => 'tip', 'title' => 'Tip', 'code' => 'echo 1;'],
                ],
                'visualPlan' => $badPlan,
            ]));
            $postRes = $service->renderPost($postId);
            self::assertFalse($postRes->ok, "renderPost debía fallar cerrado para caso {$label}");
            self::assertSame(TransitionCode::GuardRefused, $postRes->code);

            $reelId = $repo->save(Topic::fromArray([
                'slug' => 'bad-reel-' . $label,
                'title' => 'Bad Reel ' . $label,
                'pillar' => 'hacks-arquitectura',
                'format' => 'reel-30s',
                'status' => 'audio_ready',
                'audioPath' => 'audio/fake.mp3',
                'audioDurationSec' => 15.0,
                'scenes' => [
                    ['type' => 'intro', 'data' => ['title' => 'Intro']],
                    ['type' => 'outro', 'data' => ['cta' => 'Fin']],
                ],
                'visualPlan' => $badPlan,
            ]));
            $reelRes = $service->renderVideo($reelId);
            self::assertFalse($reelRes->ok, "renderVideo debía fallar cerrado para caso {$label}");
            self::assertSame(TransitionCode::GuardRefused, $reelRes->code);
        }

        // Un visualPlan con valores no string en SQLite tampoco debe silenciarse
        $nonString = Topic::fromArray([
            'slug' => 'bad-nonstring',
            'title' => 'Bad NonString',
            'pillar' => 'mundo-dev',
            'format' => 'post-ig',
            'status' => 'scripted',
            'scenes' => [['kind' => 'cover', 'title' => 'A'], ['kind' => 'list', 'title' => 'B', 'items' => ['1']]],
            'visualPlan' => ['theme' => 123, 'palette' => ['x']],
        ]);
        $nsId = $repo->save($nonString);
        $nsRes = $service->renderPost($nsId);
        self::assertFalse($nsRes->ok);
        self::assertSame(TransitionCode::GuardRefused, $nsRes->code);
    }

    public function testConcurrentVisualPlanAssignmentProducesNoDuplicatePair(): void
    {
        $appRoot = \dirname(__DIR__, 2);
        $tmpDir = sys_get_temp_dir() . '/pinguino_conc_' . bin2hex(random_bytes(4));
        mkdir($tmpDir, 0775, true);
        $dbPath = $tmpDir . '/conc.sqlite';
        $workerFile = $tmpDir . '/worker.php';

        try {
            // Buscar dos slugs distintos cuya asignación inicial sin historial comparta pareja theme:palette
            $byPair = [];
            $slugs = null;
            for ($k = 1; $k <= 100; ++$k) {
                $slug = 'concurrent-topic-' . $k;
                $cand = VisualIdentityPlanner::assign($slug, []);
                $pair = $cand['theme'] . ':' . $cand['palette'];
                if (isset($byPair[$pair])) {
                    $slugs = [$byPair[$pair], $slug];
                    break;
                }
                $byPair[$pair] = $slug;
            }
            self::assertNotNull($slugs);

            /** @var \Milpa\Data\RepositoryInterface<Topic> $repo */
            $repo = RepositoryFactory::fromConfig(['driver' => 'sqlite', 'path' => $dbPath], Topic::class);
            $svc = new TopicService($repo, $appRoot);
            $t1 = $svc->propose($slugs[0], Pillar::HacksArquitectura, ContentFormat::PostIg, 80);
            $t2 = $svc->propose($slugs[1], Pillar::HacksArquitectura, ContentFormat::PostIg, 80);

            file_put_contents($workerFile, <<<'PHP'
<?php
require $argv[1] . '/vendor/autoload.php';
$repo = Milpa\Data\RepositoryFactory::fromConfig(['driver' => 'sqlite', 'path' => $argv[2]], App\Plugins\PinguinoContentPlugin\Domain\Topic::class);
$svc = new App\Plugins\PinguinoContentPlugin\Service\TopicService($repo, $argv[1]);
$t = $repo->find((int) $argv[3]);
$ref = new ReflectionMethod(App\Plugins\PinguinoContentPlugin\Service\TopicService::class, 'ensureVisualPlan');
$target = (float) $argv[4];
while (microtime(true) < $target) { usleep(1000); }
$ref->invoke($svc, $t);
PHP);

            $barrier = \sprintf('%.6f', microtime(true) + 0.25);
            $p1 = proc_open([\PHP_BINARY, $workerFile, $appRoot, $dbPath, (string) $t1->id(), $barrier], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes1);
            $p2 = proc_open([\PHP_BINARY, $workerFile, $appRoot, $dbPath, (string) $t2->id(), $barrier], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes2);
            self::assertIsResource($p1);
            self::assertIsResource($p2);
            stream_get_contents($pipes1[1]);
            stream_get_contents($pipes1[2]);
            stream_get_contents($pipes2[1]);
            stream_get_contents($pipes2[2]);
            self::assertSame(0, proc_close($p1));
            self::assertSame(0, proc_close($p2));

            /** @var \Milpa\Data\RepositoryInterface<Topic> $reopened */
            $reopened = RepositoryFactory::fromConfig(['driver' => 'sqlite', 'path' => $dbPath], Topic::class);
            $f1 = $reopened->find($t1->id());
            $f2 = $reopened->find($t2->id());
            self::assertInstanceOf(Topic::class, $f1);
            self::assertInstanceOf(Topic::class, $f2);
            self::assertIsArray($f1->visualPlan);
            self::assertIsArray($f2->visualPlan);

            $pair1 = $f1->visualPlan['theme'] . ':' . $f1->visualPlan['palette'];
            $pair2 = $f2->visualPlan['theme'] . ':' . $f2->visualPlan['palette'];
            self::assertNotSame($pair1, $pair2, 'Dos renders simultáneos no deben recibir la misma pareja theme:palette.');
            self::assertNotSame($f1->visualPlan['signature'], $f2->visualPlan['signature']);
        } finally {
            @unlink($workerFile);
            @unlink($dbPath);
            @rmdir($tmpDir);
        }
    }

    public function testMineProjectExtractsDecisionsRedactsSecretsAndListsExistingTopics(): void
    {
        $service = $this->makeService();
        $service->propose('Tema previo en pinguino', Pillar::MundoDev, ContentFormat::Reel30s, 70);

        $tmpDir = sys_get_temp_dir() . '/pinguino_ext_proj_' . bin2hex(random_bytes(4));
        mkdir($tmpDir . '/docs/adr', 0775, true);
        mkdir($tmpDir . '/docs/sdd', 0775, true);
        try {
            file_put_contents($tmpDir . '/composer.json', json_encode([
                'name' => 'acme/billing-saas',
                'require' => ['php' => '>=8.3', 'stripe/stripe-php' => '^15.0'],
            ], \JSON_THROW_ON_ERROR));
            file_put_contents($tmpDir . '/.env', "STRIPE_SECRET=sk_live_should_never_appear_1234567890\n");
            file_put_contents(
                $tmpDir . '/docs/adr/ADR-001-row-level-security.md',
                "# ADR-001: Multi-tenant con Row Level Security en PostgreSQL\n\nElegimos RLS en lugar de filtrar tenant_id en cada query.\nAPI_KEY=super_secret_token_9876543210\n",
            );
            file_put_contents(
                $tmpDir . '/docs/sdd/SDD-001-webhooks-idempotentes.md',
                "# SDD-001: Webhooks idempotentes para cobros\n\nEvitar doble cargo con llaves de idempotencia.\n",
            );

            $ops = (new ContentOperations($service))->operations();
            $mineOp = null;
            foreach ($ops as $op) {
                if ($op->name === 'topics:mine-project') {
                    $mineOp = $op;
                    break;
                }
            }
            self::assertNotNull($mineOp);
            self::assertTrue($mineOp->effects->isFullyClassified());

            /** @var callable(array<string, mixed>): array<string, mixed> $handler */
            $handler = $mineOp->handler;
            $result = $handler(['project_path' => $tmpDir, 'focus' => 'tenant webhooks']);

            self::assertTrue($result['ok']);
            self::assertSame('acme/billing-saas', $result['projectName']);
            self::assertContains('PHP', $result['stack']['languages']);
            self::assertContains('stripe/stripe-php', $result['stack']['topDependencies']);
            self::assertSame(2, $result['artifactsCount']);

            $jsonDump = json_encode($result, \JSON_THROW_ON_ERROR);
            self::assertStringNotContainsString('sk_live_should_never_appear', $jsonDump);
            self::assertStringNotContainsString('super_secret_token_9876543210', $jsonDump);
            self::assertStringContainsString('[REDACTED]', $jsonDump);
            self::assertCount(1, $result['existingTopics']);
            self::assertSame('topics:capture-from-project', $result['editorialGuidance']['nextOperation']);
        } finally {
            @unlink($tmpDir . '/docs/adr/ADR-001-row-level-security.md');
            @unlink($tmpDir . '/docs/sdd/SDD-001-webhooks-idempotentes.md');
            @unlink($tmpDir . '/composer.json');
            @unlink($tmpDir . '/.env');
            @rmdir($tmpDir . '/docs/adr');
            @rmdir($tmpDir . '/docs/sdd');
            @rmdir($tmpDir . '/docs');
            @rmdir($tmpDir);
        }
    }

    public function testCaptureFromProjectPersistsIdeaWithScriptProvenanceAndFilter(): void
    {
        $tmpDir = sys_get_temp_dir() . '/pinguino_capture_' . bin2hex(random_bytes(4));
        mkdir($tmpDir, 0775, true);
        $dbPath = $tmpDir . '/capture.sqlite';

        try {
            /** @var \Milpa\Data\RepositoryInterface<Topic> $repo */
            $repo = RepositoryFactory::fromConfig(['driver' => 'sqlite', 'path' => $dbPath], Topic::class);
            $service = new TopicService($repo, \dirname(__DIR__, 2));

            $ops = [];
            foreach ((new ContentOperations($service))->operations() as $op) {
                $ops[$op->name] = $op;
            }

            /** @var callable(array<string, mixed>): array<string, mixed> $captureHandler */
            $captureHandler = $ops['topics:capture-from-project']->handler;

            // Fail-closed cuando falta source_reason
            $invalid = $captureHandler([
                'title' => 'RLS en Postgres para SaaS multi-tenant',
                'idea_summary' => 'Cómo aislar clientes en la base de datos sin depender de WHERE tenant_id.',
                'script_30s' => 'Si olvidas un where tenant id en tu SaaS, filtras datos de otro cliente.',
                'source_project' => 'billing-saas',
                'source_reason' => '',
            ]);
            self::assertFalse($invalid['ok']);

            // Captura válida -> siempre entra en estado idea sin auto-aprobar
            $created = $captureHandler([
                'title' => 'Multi-tenant seguro con Row Level Security en Postgres',
                'idea_summary' => 'Explicar por qué mover el aislamiento de tenant a políticas RLS evita fugas IDOR.',
                'script_30s' => 'Un solo query sin filtro tenant id puede filtrar facturas en tu sas. Con row level security en póstgres, la base de datos blinda cada fila por ti.',
                'source_project' => 'billing-saas',
                'source_reason' => 'En ADR-001 del SaaS de facturación migramos a RLS tras detectar riesgo de queries sin filtro de tenant.',
                'source_ref' => 'docs/adr/ADR-001-row-level-security.md',
                'hook' => 'Un WHERE olvidado puede tirar todo tu SaaS',
                'pillar' => 'hacks-arquitectura',
                'category' => 'tips',
                'format' => 'reel-30s',
                'score' => 92,
            ]);

            self::assertTrue($created['ok']);
            $topicData = $created['topic'];
            self::assertSame(TopicStatus::Idea->value, $topicData['status']);
            self::assertNull($topicData['approvedBy']);
            self::assertSame('mcp-project', $topicData['scriptSource']);
            self::assertSame('billing-saas', $topicData['sourceProject']);
            self::assertSame('docs/adr/ADR-001-row-level-security.md', $topicData['sourceRef']);
            self::assertStringContainsString('RLS', $topicData['ideaSummary']);
            self::assertStringContainsString('ADR-001', $topicData['sourceReason']);
            self::assertStringContainsString('row level security', $topicData['script30s']);

            // Otro tema sin proyecto para comprobar filtro en topics:list
            $service->propose('Otro tema general', Pillar::MundoDev, ContentFormat::PostIg, 60);

            /** @var callable(array<string, mixed>): array<string, mixed> $listHandler */
            $listHandler = $ops['topics:list']->handler;
            $filtered = $listHandler(['source_project' => 'BILLING-SAAS']);
            self::assertTrue($filtered['ok']);
            self::assertSame(1, $filtered['count']);
            self::assertSame('billing-saas', $filtered['topics'][0]['sourceProject']);

            // Sigue exigiendo aprobación humana antes de pasar a scripted
            $refusedDraft = $service->draft(
                id: $topicData['id'],
                igCaption: 'Caption sin aprobar',
                igHashtags: ['#postgres'],
                hook: 'Hook',
                script30s: $topicData['script30s'],
                scenes: [
                    ['type' => 'intro', 'data' => ['headline' => 'RLS']],
                    ['type' => 'tip', 'data' => ['title' => 'SQL', 'code' => 'CREATE POLICY ...']],
                ],
            );
            self::assertFalse($refusedDraft->ok);
        } finally {
            @unlink($dbPath);
            @rmdir($tmpDir);
        }
    }
}
