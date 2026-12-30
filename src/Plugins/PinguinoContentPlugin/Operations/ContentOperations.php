<?php

declare(strict_types=1);

namespace App\Plugins\PinguinoContentPlugin\Operations;

use App\Plugins\PinguinoContentPlugin\Domain\ContentCategory;
use App\Plugins\PinguinoContentPlugin\Domain\ContentFormat;
use App\Plugins\PinguinoContentPlugin\Domain\Pillar;
use App\Plugins\PinguinoContentPlugin\Domain\Topic;
use App\Plugins\PinguinoContentPlugin\Domain\TopicStatus;
use App\Plugins\PinguinoContentPlugin\Service\TopicService;
use Milpa\Command\CommandProvider;
use Milpa\Command\Effect\Authority;
use Milpa\Command\Effect\EffectProfile;
use Milpa\Command\Effect\Externality;
use Milpa\Command\Effect\Mutation;
use Milpa\Command\Effect\Reversibility;
use Milpa\Command\Effect\Subject;
use Milpa\Command\Operation;
use Milpa\StateMachine\TransitionResult;

/**
 * Operaciones Command-as-atom de @elpinguinoconsombrero.
 *
 * Se proyectan automáticamente a CLI (`php bin/coa`) y MCP (`php bin/coa mcp`).
 */
final readonly class ContentOperations implements CommandProvider
{
    public function __construct(private TopicService $topics)
    {
    }

    /**
     * @return list<Operation>
     */
    public function operations(): array
    {
        $localMutation = new EffectProfile(
            mutation: Mutation::Persistent,
            externality: Externality::None,
            reversibility: Reversibility::Compensatable,
            authority: Authority::WriteAsUser,
            subject: Subject::Data,
        );

        $humanGateMutation = new EffectProfile(
            mutation: Mutation::Persistent,
            externality: Externality::None,
            reversibility: Reversibility::Compensatable,
            authority: Authority::Privileged,
            subject: Subject::Data,
        );

        $networkProcessMutation = new EffectProfile(
            mutation: Mutation::Persistent,
            externality: Externality::ThirdParty,
            reversibility: Reversibility::Compensatable,
            authority: Authority::WriteAsUser,
            subject: Subject::Data,
        );

        return [
            new Operation(
                name: 'topics:list',
                effects: EffectProfile::readOnly(),
                description: 'Lista temas de @elpinguinoconsombrero ordenados por prioridad (score).',
                handler: function (array $input): array {
                    $status = isset($input['status']) && \is_string($input['status']) && $input['status'] !== ''
                        ? TopicStatus::from($input['status'])
                        : null;
                    $pillar = isset($input['pillar']) && \is_string($input['pillar']) && $input['pillar'] !== ''
                        ? Pillar::from($input['pillar'])
                        : null;
                    $format = isset($input['format']) && \is_string($input['format']) && $input['format'] !== ''
                        ? ContentFormat::from($input['format'])
                        : null;
                    $limit = isset($input['limit']) && is_numeric($input['limit']) ? (int) $input['limit'] : 20;
                    $view = isset($input['view']) && \is_string($input['view']) ? $input['view'] : null;
                    $sourceProject = isset($input['source_project']) && \is_string($input['source_project']) && trim($input['source_project']) !== ''
                        ? trim($input['source_project'])
                        : null;

                    $items = $this->topics->list($status, $pillar, $format, $limit, $view, $sourceProject);

                    return [
                        'ok' => true,
                        'count' => \count($items),
                        'view' => $view ?? ($status !== null ? $status->value : 'all'),
                        'sourceProject' => $sourceProject,
                        'topics' => array_map(static fn (Topic $t): array => $t->toArray(), $items),
                    ];
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'view' => [
                            'type' => 'string',
                            'enum' => ['all', 'published', 'pending', 'ready', 'approved_to_publish', 'paused'],
                            'description' => 'Vista operativa: published (publicado), pending (idea..audio_ready), ready (renderizado), approved_to_publish (visual aprobado para publicar), paused (pausado), all',
                        ],
                        'status' => ['type' => 'string', 'description' => 'Filtrar por estado exacto (idea, prioritized, approved, scripted, audio_ready, rendered, paused, published, discarded)'],
                        'pillar' => ['type' => 'string', 'description' => 'mundo-dev | hacks-arquitectura | backend-devops-fullstack'],
                        'format' => ['type' => 'string', 'description' => 'post-ig | reel-30s'],
                        'source_project' => ['type' => 'string', 'description' => 'Filtrar por nombre del proyecto origen (ej. mi-saas)'],
                        'limit' => ['type' => 'integer', 'description' => 'Máximo de resultados (1-100)'],
                    ],
                    'required' => [],
                ],
            ),

            new Operation(
                name: 'topics:mine-project',
                effects: EffectProfile::readOnly(),
                description: 'Inspecciona un proyecto externo local (ADRs, SDDs, docs, stack y commits recientes) en modo solo lectura para detectar decisiones técnicas y temas de interés convertibles en Reels o carruseles, devolviendo además los temas existentes para evitar duplicados.',
                handler: function (array $input): array {
                    $projectPath = trim((string) ($input['project_path'] ?? ''));
                    $projectName = isset($input['project_name']) && \is_string($input['project_name']) ? $input['project_name'] : null;
                    $maxCommits = isset($input['max_commits']) && is_numeric($input['max_commits']) ? (int) $input['max_commits'] : 20;
                    $focus = isset($input['focus']) && \is_string($input['focus']) ? $input['focus'] : null;

                    return $this->topics->mineProject($projectPath, $projectName, $maxCommits, $focus);
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'project_path' => ['type' => 'string', 'description' => 'Ruta absoluta en disco al proyecto externo que se desea analizar'],
                        'project_name' => ['type' => 'string', 'description' => 'Nombre legible del proyecto (opcional; se detecta automáticamente desde composer.json/package.json o carpeta)'],
                        'max_commits' => ['type' => 'integer', 'description' => 'Cantidad máxima de commits recientes a inspeccionar (1-50, default 20)'],
                        'focus' => ['type' => 'string', 'description' => 'Palabras clave opcionales para enfocar la minería (ej. "auth billing queues")'],
                    ],
                    'required' => ['project_path'],
                ],
            ),

            new Operation(
                name: 'topics:capture-from-project',
                effects: $localMutation,
                description: 'Guarda en estado idea (pendiente de aprobación humana) una propuesta de Reel o carrusel obtenida de otro proyecto, registrando título, idea a abordar, guion borrador, proyecto de origen y el porqué técnico.',
                handler: function (array $input): array {
                    $title = (string) ($input['title'] ?? '');
                    $ideaSummary = (string) ($input['idea_summary'] ?? '');
                    $script30s = (string) ($input['script_30s'] ?? $input['script'] ?? '');
                    $sourceProject = (string) ($input['source_project'] ?? '');
                    $sourceReason = (string) ($input['source_reason'] ?? '');

                    $rawPillar = (string) ($input['pillar'] ?? Pillar::HacksArquitectura->value);
                    $pillar = Pillar::tryFrom($rawPillar);
                    if ($pillar === null) {
                        return ['ok' => false, 'error' => \sprintf('pillar inválido "%s".', $rawPillar)];
                    }

                    $rawFormat = (string) ($input['format'] ?? ContentFormat::Reel30s->value);
                    $format = ContentFormat::tryFrom($rawFormat);
                    if ($format === null) {
                        return ['ok' => false, 'error' => \sprintf('format inválido "%s".', $rawFormat)];
                    }

                    $category = isset($input['category']) && \is_string($input['category']) && trim($input['category']) !== ''
                        ? ContentCategory::tryFrom(trim($input['category']))
                        : null;
                    $score = isset($input['score']) && is_numeric($input['score']) ? (int) $input['score'] : 75;
                    $hook = isset($input['hook']) && \is_string($input['hook']) ? $input['hook'] : null;
                    $sourceRef = isset($input['source_ref']) && \is_string($input['source_ref']) ? $input['source_ref'] : null;
                    $sourceUrl = isset($input['source_url']) && \is_string($input['source_url']) ? $input['source_url'] : null;

                    $result = $this->topics->captureFromProject(
                        title: $title,
                        ideaSummary: $ideaSummary,
                        script30s: $script30s,
                        sourceProject: $sourceProject,
                        sourceReason: $sourceReason,
                        pillar: $pillar,
                        format: $format,
                        category: $category,
                        score: $score,
                        hook: $hook,
                        sourceRef: $sourceRef,
                        sourceUrl: $sourceUrl,
                    );

                    if (!$result['ok']) {
                        return $result;
                    }

                    return ['ok' => true, 'topic' => $result['topic']->toArray()];
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Título del Reel o carrusel'],
                        'idea_summary' => ['type' => 'string', 'description' => 'La idea concreta y ángulo técnico del tema a abordar'],
                        'script_30s' => ['type' => 'string', 'description' => 'Guion borrador para el Reel (~75-85 palabras, con tecnicismos en inglés fonetizados al español) o estructura de puntos para carrusel'],
                        'source_project' => ['type' => 'string', 'description' => 'Nombre del proyecto del cual se obtuvo la idea (ej. mi-saas)'],
                        'source_reason' => ['type' => 'string', 'description' => 'Por qué se eligió esta idea: qué decisión técnica, bug, tradeoff o aprendizaje la originó y por qué interesa a la audiencia'],
                        'source_ref' => ['type' => 'string', 'description' => 'Referencia opcional dentro del proyecto (ej. docs/adr/ADR-004.md o commit a1b2c3d)'],
                        'hook' => ['type' => 'string', 'description' => 'Gancho inicial opcional (primeros 3 segundos o portada)'],
                        'pillar' => ['type' => 'string', 'description' => 'mundo-dev | hacks-arquitectura | backend-devops-fullstack (default: hacks-arquitectura)'],
                        'category' => ['type' => 'string', 'description' => 'tips | roadmap | noticias | devops'],
                        'format' => ['type' => 'string', 'description' => 'reel-30s | post-ig (default: reel-30s)'],
                        'score' => ['type' => 'integer', 'description' => 'Prioridad inicial 1-100 (default: 75)'],
                        'source_url' => ['type' => 'string', 'description' => 'URL de referencia opcional (PR, issue, doc)'],
                    ],
                    'required' => ['title', 'idea_summary', 'script_30s', 'source_project', 'source_reason'],
                ],
            ),

            new Operation(
                name: 'topics:propose',
                effects: $localMutation,
                description: 'Propone un nuevo tema de contenido para @elpinguinoconsombrero en estado idea.',
                handler: function (array $input): array {
                    $title = trim((string) ($input['title'] ?? ''));
                    if ($title === '') {
                        return ['ok' => false, 'error' => 'El título es obligatorio.'];
                    }

                    $pillar = Pillar::from((string) ($input['pillar'] ?? Pillar::MundoDev->value));
                    $format = ContentFormat::from((string) ($input['format'] ?? ContentFormat::Reel30s->value));
                    $score = isset($input['score']) && is_numeric($input['score']) ? (int) $input['score'] : 50;
                    $sourceUrl = isset($input['source_url']) && \is_string($input['source_url']) ? $input['source_url'] : null;
                    $category = isset($input['category']) && \is_string($input['category'])
                        ? ContentCategory::tryFrom($input['category'])
                        : null;

                    $topic = $this->topics->propose($title, $pillar, $format, $score, $sourceUrl, $category);

                    return ['ok' => true, 'topic' => $topic->toArray()];
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Título del tema o noticia'],
                        'pillar' => ['type' => 'string', 'description' => 'mundo-dev | hacks-arquitectura | backend-devops-fullstack'],
                        'category' => ['type' => 'string', 'description' => 'tips | roadmap | noticias | devops (define el apoyo visual en pinguino-ds: tips=terminal, roadmap=pipeline, noticias=navegador, devops=terminal)'],
                        'format' => ['type' => 'string', 'description' => 'post-ig | reel-30s'],
                        'score' => ['type' => 'integer', 'description' => 'Prioridad inicial 1-100'],
                        'source_url' => ['type' => 'string', 'description' => 'URL de referencia opcional'],
                    ],
                    'required' => ['title'],
                ],
            ),

            new Operation(
                name: 'topics:prioritize',
                effects: $localMutation,
                description: 'Actualiza el score de prioridad (1-100) de un tema en idea o prioritized.',
                handler: function (array $input): array {
                    $id = (string) ($input['id'] ?? '');
                    $score = (int) ($input['score'] ?? 0);

                    return self::formatTransition($this->topics->prioritize($id, $score));
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'string', 'description' => 'ID del tema'],
                        'score' => ['type' => 'integer', 'description' => 'Nuevo score (1-100)'],
                    ],
                    'required' => ['id', 'score'],
                ],
            ),

            new Operation(
                name: 'topics:approve',
                effects: $humanGateMutation,
                description: 'Aprueba un tema para producción (requiere aprobación humana explícita).',
                handler: function (array $input): array {
                    $id = (string) ($input['id'] ?? '');
                    $approvedBy = trim((string) ($input['approved_by'] ?? ''));

                    return self::formatTransition($this->topics->approve($id, $approvedBy));
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'string', 'description' => 'ID del tema'],
                        'approved_by' => ['type' => 'string', 'description' => 'Quién autoriza (ej. aldair)'],
                    ],
                    'required' => ['id', 'approved_by'],
                ],
            ),

            new Operation(
                name: 'topics:discard',
                effects: $humanGateMutation,
                description: 'Descarta un tema con motivo explícito (estado terminal).',
                handler: function (array $input): array {
                    $id = (string) ($input['id'] ?? '');
                    $reason = trim((string) ($input['reason'] ?? 'Descartado por criterio editorial'));

                    return self::formatTransition($this->topics->discard($id, $reason));
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'string', 'description' => 'ID del tema'],
                        'reason' => ['type' => 'string', 'description' => 'Motivo del descarte'],
                    ],
                    'required' => ['id'],
                ],
            ),

            new Operation(
                name: 'content:draft',
                effects: $localMutation,
                description: 'Guarda el copy, guion y escenas semánticas. El núcleo editorial asigna una identidad visual reproducible al renderizar; MCP no necesita elegir una plantilla.',
                handler: function (array $input): array {
                    $id = (string) ($input['id'] ?? '');
                    $igCaption = (string) ($input['ig_caption'] ?? '');
                    $hook = (string) ($input['hook'] ?? '');
                    $script30s = (string) ($input['script_30s'] ?? '');

                    $rawHashtags = $input['ig_hashtags'] ?? [];
                    $hashtags = \is_array($rawHashtags)
                        ? array_values(array_map('strval', $rawHashtags))
                        : array_values(array_filter(array_map('trim', explode(',', (string) $rawHashtags))));

                    $rawScenes = $input['scenes'] ?? [];
                    if (\is_string($rawScenes)) {
                        $decoded = json_decode($rawScenes, true);
                        $rawScenes = \is_array($decoded) ? $decoded : [];
                    }
                    /** @var list<array<string, mixed>> $scenes */
                    $scenes = \is_array($rawScenes) ? array_values($rawScenes) : [];

                    return self::formatTransition(
                        $this->topics->draft($id, $igCaption, $hashtags, $hook, $script30s, $scenes),
                    );
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'string', 'description' => 'ID del tema aprobado'],
                        'ig_caption' => ['type' => 'string', 'description' => 'Descripción en texto plano lista para Instagram que COMPLEMENTE el video sin copiar ni repetir el guion narrado (apertura breve + checklist o valor adicional + pregunta para comentarios + CTA + hashtags populares). NO uses sintaxis Markdown (**negritas**, *cursivas*, `backticks`, ###) porque Instagram muestra los símbolos literalmente.'],
                        'ig_hashtags' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Lista de hashtags de mayor popularidad y alcance para el tema'],
                        'hook' => ['type' => 'string', 'description' => 'Gancho inicial (primeros 3 segundos)'],
                        'script_30s' => ['type' => 'string', 'description' => 'Guion narrado (~75-85 palabras para 30s). OBLIGATORIO: escribe TODOS los términos y tecnicismos en inglés con transcripción fonética al español (ej. Kubernetes -> kubernétis, Docker -> dóker, graceful shutdown -> gréisful shátdaun, SIGTERM -> sigtérm, pod -> pód, deploy -> diplói, request -> ricuest, JSON -> yéison) para que edge-tts los pronuncie bien. En ig_caption, hook y scenes conserva el inglés original.'],
                        'scenes' => [
                            'type' => 'array',
                            'description' => 'Escenas para pinguino-ds (mínimo 2), respetando la categoría del tema: tips/devops -> terminal (Reel) / tip (Post); roadmap -> pipeline (Reel y Post); noticias -> news con layout browser (Reel) / news (Post).',
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'type' => ['type' => 'string', 'description' => 'Reel (pinguino-ds): intro | tip | news | terminal | pipeline | outro'],
                                    'kind' => ['type' => 'string', 'description' => 'Post IG (pinguino-ds): cover | tip | news | list | pipeline'],
                                    'layout' => ['type' => 'string'],
                                    'durationSec' => ['type' => 'number'],
                                    'data' => ['type' => 'object'],
                                    'kicker' => ['type' => 'string'],
                                    'title' => ['type' => 'string'],
                                    'subtitle' => ['type' => 'string'],
                                    'code' => ['type' => 'string'],
                                    'filename' => ['type' => 'string'],
                                    'items' => ['type' => 'array', 'items' => ['type' => 'string']],
                                    'steps' => ['type' => 'array', 'items' => ['type' => 'object']],
                                    'source' => ['type' => 'string'],
                                    'url' => ['type' => 'string'],
                                ],
                            ],
                        ],
                    ],
                    'required' => ['id', 'ig_caption', 'hook', 'script_30s', 'scenes'],
                ],
            ),

            new Operation(
                name: 'reel:voice',
                effects: $networkProcessMutation,
                description: 'Genera el audio MP3 y subtítulos VTT del guion usando Python edge-tts.',
                handler: function (array $input): array {
                    $id = (string) ($input['id'] ?? '');
                    $voice = trim((string) ($input['voice'] ?? 'es-MX-JorgeNeural'));
                    $rate = trim((string) ($input['rate'] ?? '+5%'));

                    return self::formatTransition($this->topics->generateVoice($id, $voice, $rate));
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'string', 'description' => 'ID del tema en estado scripted'],
                        'voice' => ['type' => 'string', 'description' => 'Voz edge-tts (default: es-MX-JorgeNeural)'],
                        'rate' => ['type' => 'string', 'description' => 'Velocidad de voz (default: +5%)'],
                    ],
                    'required' => ['id'],
                ],
            ),

            new Operation(
                name: 'reel:render',
                effects: $localMutation,
                description: 'Renderiza el Reel 9:16 (1080x1920) en Remotion con el plan visual persistido del tema.',
                handler: function (array $input): array {
                    $id = (string) ($input['id'] ?? '');

                    return self::formatTransition($this->topics->renderVideo($id));
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'string', 'description' => 'ID del tema en estado audio_ready'],
                    ],
                    'required' => ['id'],
                ],
            ),

            new Operation(
                name: 'post:render',
                effects: $localMutation,
                description: 'Renderiza las imágenes 4:5 (1080x1350) del carrusel IG en Remotion con el plan visual persistido del tema.',
                handler: function (array $input): array {
                    $id = (string) ($input['id'] ?? '');

                    return self::formatTransition($this->topics->renderPost($id));
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'string', 'description' => 'ID del tema post-ig en estado scripted o rendered'],
                    ],
                    'required' => ['id'],
                ],
            ),

            new Operation(
                name: 'topics:pause',
                effects: $localMutation,
                description: 'Pausa un tema no terminal conservando su estado previo para poder reanudarlo después.',
                handler: function (array $input): array {
                    $id = trim((string) ($input['id'] ?? ''));
                    if ($id === '') {
                        return ['ok' => false, 'error' => 'id es obligatorio.'];
                    }
                    $reason = trim((string) ($input['reason'] ?? 'Pausado manualmente'));

                    return self::formatTransition($this->topics->pause($id, $reason));
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'string', 'description' => 'ID del tema'],
                        'reason' => ['type' => 'string', 'description' => 'Motivo de la pausa (opcional)'],
                    ],
                    'required' => ['id'],
                ],
            ),

            new Operation(
                name: 'topics:resume',
                effects: $localMutation,
                description: 'Reanuda un tema pausado devolviéndolo al estado exacto que tenía antes de pausarse.',
                handler: function (array $input): array {
                    $id = trim((string) ($input['id'] ?? ''));
                    if ($id === '') {
                        return ['ok' => false, 'error' => 'id es obligatorio.'];
                    }

                    return self::formatTransition($this->topics->resume($id));
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'string', 'description' => 'ID del tema pausado'],
                    ],
                    'required' => ['id'],
                ],
            ),

            new Operation(
                name: 'content:from-script',
                effects: $humanGateMutation,
                description: 'Crea, aprueba y estructura escenas automáticamente a partir de un tema y guion provistos por el usuario.',
                handler: function (array $input): array {
                    $title = trim((string) ($input['title'] ?? ''));
                    $script = trim((string) ($input['script'] ?? ''));
                    $approvedBy = trim((string) ($input['approved_by'] ?? ''));
                    $pillar = Pillar::from((string) ($input['pillar'] ?? Pillar::HacksArquitectura->value));
                    $format = ContentFormat::from((string) ($input['format'] ?? ContentFormat::Reel30s->value));
                    $category = isset($input['category']) && \is_string($input['category'])
                        ? ContentCategory::tryFrom($input['category'])
                        : null;
                    $igCaption = isset($input['ig_caption']) && \is_string($input['ig_caption']) ? $input['ig_caption'] : null;
                    $hook = isset($input['hook']) && \is_string($input['hook']) ? $input['hook'] : null;
                    $telegramChatId = isset($input['telegram_chat_id']) && \is_string($input['telegram_chat_id']) ? $input['telegram_chat_id'] : null;
                    $rawHashtags = $input['ig_hashtags'] ?? [];
                    $hashtags = \is_array($rawHashtags)
                        ? array_values(array_map('strval', $rawHashtags))
                        : array_values(array_filter(array_map('trim', explode(',', (string) $rawHashtags))));

                    return self::formatTransition(
                        $this->topics->submitUserScript(
                            title: $title,
                            script: $script,
                            approvedBy: $approvedBy,
                            pillar: $pillar,
                            format: $format,
                            category: $category,
                            igCaption: $igCaption,
                            igHashtags: $hashtags,
                            hook: $hook,
                            telegramChatId: $telegramChatId,
                        ),
                    );
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Título del tema'],
                        'script' => ['type' => 'string', 'description' => 'Guion escrito por el usuario'],
                        'approved_by' => ['type' => 'string', 'description' => 'Identidad humana que solicita/aprueba (ej. aldair o telegram:12345)'],
                        'pillar' => ['type' => 'string', 'description' => 'mundo-dev | hacks-arquitectura | backend-devops-fullstack'],
                        'category' => ['type' => 'string', 'description' => 'tips | roadmap | noticias | devops'],
                        'format' => ['type' => 'string', 'description' => 'reel-30s | post-ig'],
                        'ig_caption' => ['type' => 'string', 'description' => 'Descripción opcional para Instagram (se autogenera si se omite)'],
                        'ig_hashtags' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Hashtags opcionales'],
                        'hook' => ['type' => 'string', 'description' => 'Gancho opcional'],
                        'telegram_chat_id' => ['type' => 'string', 'description' => 'Chat ID de Telegram asociado (opcional)'],
                    ],
                    'required' => ['title', 'script', 'approved_by'],
                ],
            ),

            new Operation(
                name: 'topics:approve-publish',
                effects: $humanGateMutation,
                description: 'Registra la confirmación humana sobre el visual renderizado y su descripción, dejándolo listo para publicar sin marcarlo published.',
                handler: function (array $input): array {
                    $id = (string) ($input['id'] ?? '');
                    $approvedBy = trim((string) ($input['approved_by'] ?? ''));

                    return self::formatTransition($this->topics->approvePublish($id, $approvedBy));
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'string', 'description' => 'ID del tema en estado rendered'],
                        'approved_by' => ['type' => 'string', 'description' => 'Quién confirma la publicación (ej. telegram:12345)'],
                    ],
                    'required' => ['id', 'approved_by'],
                ],
            ),

            new Operation(
                name: 'topics:publish',
                effects: $humanGateMutation,
                description: 'Marca un tema como publicado (estado terminal).',
                handler: function (array $input): array {
                    $id = (string) ($input['id'] ?? '');

                    return self::formatTransition($this->topics->publish($id));
                },
                inputSchema: [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'string', 'description' => 'ID del tema'],
                    ],
                    'required' => ['id'],
                ],
            ),
        ];
    }

    /**
     * @param TransitionResult<Topic> $result
     *
     * @return array<string, mixed>
     */
    private static function formatTransition(TransitionResult $result): array
    {
        if (!$result->ok) {
            return [
                'ok' => false,
                'code' => $result->code->value,
                'transition' => $result->transition,
                'error' => $result->error,
            ];
        }

        return [
            'ok' => true,
            'transition' => $result->transition,
            'from' => $result->from,
            'to' => $result->to,
            'topic' => $result->entity?->toArray(),
        ];
    }
}
