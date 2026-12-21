<?php

declare(strict_types=1);

namespace App\Plugins\PinguinoContentPlugin\Service;

use App\Plugins\PinguinoContentPlugin\Domain\ContentCategory;
use App\Plugins\PinguinoContentPlugin\Domain\ContentFormat;
use App\Plugins\PinguinoContentPlugin\Domain\InstagramCaptionFormatter;
use App\Plugins\PinguinoContentPlugin\Domain\Pillar;
use App\Plugins\PinguinoContentPlugin\Domain\ProjectInsightMiner;
use App\Plugins\PinguinoContentPlugin\Domain\ScriptSceneBuilder;
use App\Plugins\PinguinoContentPlugin\Domain\Topic;
use App\Plugins\PinguinoContentPlugin\Domain\TopicStateMachine;
use App\Plugins\PinguinoContentPlugin\Domain\TopicStatus;
use App\Plugins\PinguinoContentPlugin\Domain\VisualIdentityPlanner;
use Milpa\Data\RepositoryInterface;
use Milpa\FilteredQueries\EntityQuery;
use Milpa\FilteredQueries\SortDirection;
use Milpa\FilteredQueries\UniqueIndex;
use Milpa\StateMachine\StateRunner;
use Milpa\StateMachine\TransitionCode;
use Milpa\StateMachine\TransitionResult;
use Symfony\Component\Process\Process;

final readonly class TopicService
{
    /** @var StateRunner<Topic> */
    private StateRunner $runner;

    /**
     * @param RepositoryInterface<Topic> $repository
     */
    public function __construct(
        private RepositoryInterface $repository,
        private string $appRoot,
    ) {
        $this->runner = new StateRunner(
            machine: TopicStateMachine::create(),
            repository: $this->repository,
            stateOf: static fn (Topic $topic): TopicStatus => $topic->status,
            withState: static fn (Topic $topic, string $next): Topic => $topic->withStatus(TopicStatus::from($next)),
        );
    }

    public function propose(
        string $title,
        Pillar $pillar,
        ContentFormat $format,
        int $score = 50,
        ?string $sourceUrl = null,
        ?ContentCategory $category = null,
        ?string $telegramChatId = null,
        ?string $scriptSource = null,
    ): Topic {
        $slug = self::slugify($title);
        if (UniqueIndex::onField($this->repository, 'slug')->exists($slug)) {
            $slug .= '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        }

        $now = gmdate('c');
        $topic = new Topic(
            id: null,
            slug: $slug,
            title: trim($title),
            pillar: $pillar,
            format: $format,
            status: TopicStatus::Idea,
            score: max(1, min(100, $score)),
            sourceUrl: $sourceUrl !== null && trim($sourceUrl) !== '' ? trim($sourceUrl) : null,
            createdAt: $now,
            updatedAt: $now,
            category: $category ?? ContentCategory::defaultFromPillar($pillar),
            scriptSource: $scriptSource !== null && trim($scriptSource) !== '' ? trim($scriptSource) : null,
            telegramChatId: $telegramChatId !== null && trim($telegramChatId) !== '' ? trim($telegramChatId) : null,
        );

        return $this->saveAndReload($topic);
    }

    /**
     * @return list<Topic>
     */
    public function list(
        ?TopicStatus $status = null,
        ?Pillar $pillar = null,
        ?ContentFormat $format = null,
        int $limit = 20,
        ?string $view = null,
        ?string $sourceProject = null,
    ): array {
        $query = EntityQuery::of($this->repository);
        if ($status !== null) {
            $query = $query->whereEq('status', $status->value);
        } elseif ($view !== null && $view !== 'all') {
            $statuses = self::statusesForView($view);
            if ($statuses !== []) {
                $query = $query->whereIn('status', $statuses);
            }
        }
        if ($pillar !== null) {
            $query = $query->whereEq('pillar', $pillar->value);
        }
        if ($format !== null) {
            $query = $query->whereEq('format', $format->value);
        }
        if ($sourceProject !== null && trim($sourceProject) !== '') {
            $needle = mb_strtolower(trim($sourceProject));
            $query = $query->where(
                static fn (Topic $t): bool => $t->sourceProject !== null
                    && mb_strtolower(trim($t->sourceProject)) === $needle,
            );
        }
        if ($status === null && $view === 'approved_to_publish') {
            $query = $query->where(
                static fn (Topic $t): bool => $t->status === TopicStatus::Rendered
                    && $t->publishApprovedBy !== null
                    && trim($t->publishApprovedBy) !== '',
            );
        }

        /** @var list<Topic> $items */
        $items = $query
            ->orderBy('score', SortDirection::Desc)
            ->orderBy('id', SortDirection::Desc)
            ->limit(max(1, min(100, $limit)))
            ->get();

        return $items;
    }

    /**
     * Inspecciona un proyecto local externo en modo solo lectura para extraer decisiones técnicas,
     * ADRs, SDDs, documentación, stack y commits recientes junto con el contexto editorial actual.
     *
     * @return array<string, mixed>
     */
    public function mineProject(
        string $projectPath,
        ?string $projectName = null,
        int $maxCommits = 20,
        ?string $focus = null,
    ): array {
        $mined = ProjectInsightMiner::mine($projectPath, $projectName, $maxCommits, $focus);
        if (!($mined['ok'] ?? false)) {
            return $mined;
        }

        $existing = [];
        foreach (\array_slice(array_reverse($this->repository->all()), 0, 40) as $topic) {
            $existing[] = [
                'id' => $topic->id(),
                'title' => $topic->title,
                'slug' => $topic->slug,
                'status' => $topic->status->value,
                'format' => $topic->format->value,
                'sourceProject' => $topic->sourceProject,
            ];
        }

        $mined['existingTopics'] = $existing;
        $mined['editorialGuidance'] = [
            'nextOperation' => 'topics:capture-from-project',
            'savedStatus' => TopicStatus::Idea->value,
            'pillars' => array_map(static fn (Pillar $p): string => $p->value, Pillar::cases()),
            'categories' => array_map(static fn (ContentCategory $c): string => $c->value, ContentCategory::cases()),
            'formats' => array_map(static fn (ContentFormat $f): string => $f->value, ContentFormat::cases()),
            'rules' => [
                'Guarda siempre en estado idea (pendiente de aprobación humana).',
                'Evita duplicar títulos presentes en existingTopics.',
                'Incluye siempre title, idea_summary (qué se va a abordar), script_30s (guion borrador con tecnicismos en inglés fonetizados al español para edge-tts si es reel-30s), source_project y source_reason (qué decisión o aprendizaje originó la idea y por qué importa).',
            ],
        ];

        return $mined;
    }

    /**
     * Registra una idea capturada desde un proyecto externo SIEMPRE en estado `idea`
     * (pendiente de aprobación humana), guardando título, ángulo/idea, guion borrador,
     * proyecto de origen y el porqué técnico.
     *
     * @return array{ok: true, topic: Topic}|array{ok: false, error: string}
     */
    public function captureFromProject(
        string $title,
        string $ideaSummary,
        string $script30s,
        string $sourceProject,
        string $sourceReason,
        Pillar $pillar = Pillar::HacksArquitectura,
        ContentFormat $format = ContentFormat::Reel30s,
        ?ContentCategory $category = null,
        int $score = 75,
        ?string $hook = null,
        ?string $sourceRef = null,
        ?string $sourceUrl = null,
    ): array {
        $cleanTitle = trim($title);
        $cleanIdea = trim($ideaSummary);
        $cleanScript = trim($script30s);
        $cleanProject = trim($sourceProject);
        $cleanReason = trim($sourceReason);

        if ($cleanTitle === '') {
            return ['ok' => false, 'error' => 'title es obligatorio.'];
        }
        if ($cleanIdea === '') {
            return ['ok' => false, 'error' => 'idea_summary (la idea del tema a abordar) es obligatoria.'];
        }
        if ($cleanScript === '') {
            return ['ok' => false, 'error' => 'script_30s (el guion borrador) es obligatorio.'];
        }
        if ($cleanProject === '') {
            return ['ok' => false, 'error' => 'source_project (el proyecto del que se obtuvo la idea) es obligatorio.'];
        }
        if ($cleanReason === '') {
            return ['ok' => false, 'error' => 'source_reason (por qué se obtuvo/eligió la idea) es obligatorio.'];
        }

        $slug = self::slugify($cleanTitle);
        if (UniqueIndex::onField($this->repository, 'slug')->exists($slug)) {
            $slug .= '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        }

        $now = gmdate('c');
        $topic = new Topic(
            id: null,
            slug: $slug,
            title: $cleanTitle,
            pillar: $pillar,
            format: $format,
            status: TopicStatus::Idea,
            score: max(1, min(100, $score)),
            sourceUrl: $sourceUrl !== null && trim($sourceUrl) !== '' ? trim($sourceUrl) : null,
            hook: $hook !== null && trim($hook) !== '' ? trim($hook) : null,
            script30s: $cleanScript,
            createdAt: $now,
            updatedAt: $now,
            category: $category ?? ContentCategory::defaultFromPillar($pillar),
            scriptSource: 'mcp-project',
            ideaSummary: $cleanIdea,
            sourceProject: $cleanProject,
            sourceReason: $cleanReason,
            sourceRef: $sourceRef !== null && trim($sourceRef) !== '' ? trim($sourceRef) : null,
        );

        return [
            'ok' => true,
            'topic' => $this->saveAndReload($topic),
        ];
    }

    /**
     * @return list<string>
     */
    private static function statusesForView(string $view): array
    {
        return match ($view) {
            'published' => [TopicStatus::Published->value],
            'ready', 'approved_to_publish' => [TopicStatus::Rendered->value],
            'paused' => [TopicStatus::Paused->value],
            'pending' => [
                TopicStatus::Idea->value,
                TopicStatus::Prioritized->value,
                TopicStatus::Approved->value,
                TopicStatus::Scripted->value,
                TopicStatus::AudioReady->value,
            ],
            default => [],
        };
    }

    public function find(int|string $id): ?Topic
    {
        return $this->repository->find($id);
    }

    /**
     * @return TransitionResult<Topic>
     */
    public function prioritize(int|string $id, int $score): TransitionResult
    {
        $result = $this->runner->apply($id, 'prioritize', ['score' => $score]);
        if ($result->ok && $result->entity instanceof Topic) {
            $updated = $this->saveAndReload($result->entity->withScore($score));

            return self::appliedResult($result, $updated);
        }

        return $result;
    }

    /**
     * @return TransitionResult<Topic>
     */
    public function approve(int|string $id, string $approvedBy): TransitionResult
    {
        $result = $this->runner->apply($id, 'approve', ['approvedBy' => $approvedBy]);
        if ($result->ok && $result->entity instanceof Topic) {
            $updated = $this->saveAndReload($result->entity->withApprovedBy(trim($approvedBy)));

            return self::appliedResult($result, $updated);
        }

        return $result;
    }

    /**
     * @param list<string>                                                                                                                             $igHashtags
     * @param list<array<string, mixed>> $scenes
     *
     * @return TransitionResult<Topic>
     */
    public function draft(
        int|string $id,
        string $igCaption,
        array $igHashtags,
        string $hook,
        string $script30s,
        array $scenes,
    ): TransitionResult {
        $cleanCaption = InstagramCaptionFormatter::clean($igCaption, $igHashtags);
        $result = $this->runner->apply($id, 'draft', [
            'igCaption' => $cleanCaption,
            'script30s' => $script30s,
            'scenes' => $scenes,
        ]);

        if ($result->ok && $result->entity instanceof Topic) {
            $updated = $this->saveAndReload(
                $result->entity->withDraft($cleanCaption, $igHashtags, $hook, $script30s, $scenes),
            );

            return self::appliedResult($result, $updated);
        }

        return $result;
    }

    /**
     * @return TransitionResult<Topic>
     */
    public function generateVoice(int|string $id, string $voice = 'es-MX-JorgeNeural', string $rate = '+5%'): TransitionResult
    {
        $topic = $this->repository->find($id);
        if ($topic === null) {
            return TransitionResult::refused(TransitionCode::NotFound, 'generate_voice', 'Tema no encontrado.');
        }
        if ($topic->status !== TopicStatus::Scripted && $topic->status !== TopicStatus::AudioReady) {
            return TransitionResult::refused(
                TransitionCode::InvalidState,
                'generate_voice',
                \sprintf('El tema debe estar en estado scripted (actual: %s).', $topic->status->value),
            );
        }
        if ($topic->script30s === null || trim($topic->script30s) === '') {
            return TransitionResult::refused(TransitionCode::GuardRefused, 'generate_voice', 'El tema no tiene script30s.');
        }

        $audioDir = $this->appRoot . '/pinguino-ds/public/audio';
        if (!is_dir($audioDir)) {
            mkdir($audioDir, 0775, true);
        }

        $relAudio = 'audio/' . $topic->slug . '.mp3';
        $absAudio = $this->appRoot . '/pinguino-ds/public/' . $relAudio;
        $absSubs = $this->appRoot . '/pinguino-ds/public/audio/' . $topic->slug . '.vtt';

        $process = new Process([
            'python3',
            $this->appRoot . '/scripts/generate_voice.py',
            '--text',
            $topic->script30s,
            '--out',
            $absAudio,
            '--subs',
            $absSubs,
            '--voice',
            $voice,
            '--rate',
            $rate,
        ], $this->appRoot);
        $process->setTimeout(120);
        $process->run();

        if (!$process->isSuccessful()) {
            return TransitionResult::refused(
                TransitionCode::GuardRefused,
                'generate_voice',
                'Error en edge-tts: ' . trim($process->getErrorOutput() ?: $process->getOutput()),
            );
        }

        $meta = json_decode(trim($process->getOutput()), true);
        $duration = \is_array($meta) && isset($meta['duration_sec']) ? (float) $meta['duration_sec'] : 30.0;

        $result = $this->runner->apply($id, 'generate_voice', [
            'audioPath' => $relAudio,
            'audioDurationSec' => $duration,
        ]);

        if ($result->ok && $result->entity instanceof Topic) {
            $updated = $this->saveAndReload($result->entity->withAudio($relAudio, $duration));

            return self::appliedResult($result, $updated);
        }

        return $result;
    }

    /**
     * @return TransitionResult<Topic>
     */
    public function renderVideo(int|string $id): TransitionResult
    {
        $topic = $this->repository->find($id);
        if ($topic === null) {
            return TransitionResult::refused(TransitionCode::NotFound, 'render_video', 'Tema no encontrado.');
        }
        if ($topic->status !== TopicStatus::AudioReady && $topic->status !== TopicStatus::Rendered) {
            return TransitionResult::refused(
                TransitionCode::InvalidState,
                'render_video',
                \sprintf('El tema debe estar en estado audio_ready (actual: %s).', $topic->status->value),
            );
        }

        try {
            $topic = $this->ensureVisualPlan($topic);
        } catch (\InvalidArgumentException $e) {
            return TransitionResult::refused(TransitionCode::GuardRefused, 'render_video', 'Plan visual inválido: ' . $e->getMessage());
        }

        $propsDir = $this->appRoot . '/storage/remotion-props';
        $outDir = $this->appRoot . '/storage/renders';
        if (!is_dir($propsDir)) {
            mkdir($propsDir, 0775, true);
        }
        if (!is_dir($outDir)) {
            mkdir($outDir, 0775, true);
        }

        $durationSec = max(10.0, min(45.0, $topic->audioDurationSec ?? 30.0));

        $props = [
            'spec' => [
                'theme' => $topic->visualPlan['theme'] ?? 'gnome2005',
                'seed' => $topic->slug,
                'visualPlan' => $topic->visualPlan,
                'clock' => self::formatGnomeClock(),
                'audioFile' => $topic->audioPath ?? ('audio/' . $topic->slug . '.mp3'),
                'audioDurationSec' => $durationSec,
                'scenes' => self::buildReelScenes($topic, $this->appRoot),
            ],
        ];

        $propsPath = $propsDir . '/' . $topic->slug . '.json';
        file_put_contents($propsPath, json_encode($props, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        $videoPath = $outDir . '/' . $topic->slug . '.mp4';
        $remotionDir = $this->appRoot . '/pinguino-ds';

        $process = new Process([
            'npx',
            'remotion',
            'render',
            'src/index.ts',
            'Reel',
            $videoPath,
            '--props=' . $propsPath,
        ], $remotionDir);
        $process->setTimeout(300);
        $process->run();

        if (!$process->isSuccessful()) {
            return TransitionResult::refused(
                TransitionCode::GuardRefused,
                'render_video',
                'Error en Remotion: ' . trim($process->getErrorOutput() ?: $process->getOutput()),
            );
        }

        $result = $this->runner->apply($id, 'render_video', ['videoPath' => $videoPath]);
        if ($result->ok && $result->entity instanceof Topic) {
            $updated = $this->saveAndReload($result->entity->withVideo($videoPath));

            return self::appliedResult($result, $updated);
        }

        return $result;
    }

    /**
     * @return TransitionResult<Topic>
     */
    public function renderPost(int|string $id): TransitionResult
    {
        $topic = $this->repository->find($id);
        if ($topic === null) {
            return TransitionResult::refused(TransitionCode::NotFound, 'render_post', 'Tema no encontrado.');
        }
        if ($topic->format !== ContentFormat::PostIg) {
            return TransitionResult::refused(TransitionCode::GuardRefused, 'render_post', 'Solo los temas con formato post-ig generan imágenes de carrusel.');
        }
        if ($topic->status !== TopicStatus::Scripted && $topic->status !== TopicStatus::Rendered) {
            return TransitionResult::refused(
                TransitionCode::InvalidState,
                'render_post',
                \sprintf('El tema debe estar en estado scripted o rendered (actual: %s).', $topic->status->value),
            );
        }
        if ($topic->scenes === []) {
            return TransitionResult::refused(TransitionCode::GuardRefused, 'render_post', 'El tema no tiene escenas para renderizar.');
        }

        try {
            $topic = $this->ensureVisualPlan($topic);
        } catch (\InvalidArgumentException $e) {
            return TransitionResult::refused(TransitionCode::GuardRefused, 'render_post', 'Plan visual inválido: ' . $e->getMessage());
        }

        $propsDir = $this->appRoot . '/storage/remotion-props';
        $outDir = $this->appRoot . '/storage/renders/' . $topic->slug;
        if (!is_dir($propsDir)) {
            mkdir($propsDir, 0775, true);
        }
        if (!is_dir($outDir)) {
            mkdir($outDir, 0775, true);
        }

        $remotionDir = $this->appRoot . '/pinguino-ds';
        $total = \count($topic->scenes);
        $imagePaths = [];

        foreach ($topic->scenes as $idx => $scene) {
            $slideNumber = $idx + 1;
            $props = [
                'spec' => self::buildPostSpec($topic, $scene, $idx, $total),
            ];

            $propsPath = \sprintf('%s/%s-slide-%d.json', $propsDir, $topic->slug, $slideNumber);
            file_put_contents($propsPath, json_encode($props, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

            $imagePath = \sprintf('%s/slide-%d.png', $outDir, $slideNumber);
            $process = new Process([
                'npx',
                'remotion',
                'still',
                'src/index.ts',
                'Post',
                $imagePath,
                '--props=' . $propsPath,
            ], $remotionDir);
            $process->setTimeout(180);
            $process->run();

            if (!$process->isSuccessful()) {
                return TransitionResult::refused(
                    TransitionCode::GuardRefused,
                    'render_post',
                    'Error en Remotion Still: ' . trim($process->getErrorOutput() ?: $process->getOutput()),
                );
            }

            $imagePaths[] = $imagePath;
        }

        $result = $this->runner->apply($id, 'render_post', ['imagePaths' => $imagePaths]);
        if ($result->ok && $result->entity instanceof Topic) {
            $updated = $this->saveAndReload($result->entity->withImages($imagePaths));

            return self::appliedResult($result, $updated);
        }

        return $result;
    }

    /**
     * @return TransitionResult<Topic>
     */
    public function pause(int|string $id, string $reason = 'Pausado manualmente'): TransitionResult
    {
        $topic = $this->repository->find($id);
        if ($topic === null) {
            return TransitionResult::refused(TransitionCode::NotFound, 'pause', 'Tema no encontrado.');
        }

        $previousStatus = $topic->status->value;
        $result = $this->runner->apply($id, 'pause');
        if ($result->ok && $result->entity instanceof Topic) {
            $updated = $this->saveAndReload($result->entity->withPaused($previousStatus, trim($reason) !== '' ? trim($reason) : 'Pausado manualmente'));

            return self::appliedResult($result, $updated);
        }

        return $result;
    }

    /**
     * @return TransitionResult<Topic>
     */
    public function resume(int|string $id): TransitionResult
    {
        $result = $this->runner->apply($id, 'resume');
        if ($result->ok && $result->entity instanceof Topic) {
            $restored = $result->entity->withResumed();
            $updated = $this->saveAndReload($restored);

            return TransitionResult::applied(
                entity: $updated,
                transition: $result->transition,
                from: (string) $result->from,
                to: $updated->status->value,
            );
        }

        return $result;
    }

    /**
     * Crea, aprueba y redacta un tema a partir de un título y guion provistos directamente por el usuario,
     * respetando íntegramente las guardas de TopicStateMachine (idea -> approved -> scripted).
     *
     * @param list<string> $igHashtags
     *
     * @return TransitionResult<Topic>
     */
    public function submitUserScript(
        string $title,
        string $script,
        string $approvedBy,
        Pillar $pillar = Pillar::HacksArquitectura,
        ContentFormat $format = ContentFormat::Reel30s,
        ?ContentCategory $category = null,
        ?string $igCaption = null,
        array $igHashtags = [],
        ?string $hook = null,
        ?string $telegramChatId = null,
        int $score = 80,
    ): TransitionResult {
        if (trim($title) === '') {
            return TransitionResult::refused(TransitionCode::GuardRefused, 'draft', 'El título es obligatorio.');
        }
        if (trim($script) === '') {
            return TransitionResult::refused(TransitionCode::GuardRefused, 'draft', 'El guion del usuario es obligatorio.');
        }
        if (trim($approvedBy) === '') {
            return TransitionResult::refused(TransitionCode::GuardRefused, 'approve', 'Se requiere aprobación humana explícita (approvedBy).');
        }

        $resolvedCategory = $category ?? ContentCategory::defaultFromPillar($pillar);
        $topic = $this->propose(
            title: $title,
            pillar: $pillar,
            format: $format,
            score: $score,
            category: $resolvedCategory,
            telegramChatId: $telegramChatId,
            scriptSource: 'user',
        );

        $topicId = $topic->id();
        \assert($topicId !== null);

        $approved = $this->approve($topicId, $approvedBy);
        if (!$approved->ok) {
            return $approved;
        }

        $built = ScriptSceneBuilder::build(
            title: $title,
            script: $script,
            pillar: $pillar,
            category: $resolvedCategory,
            format: $format,
            igCaption: $igCaption,
            igHashtags: $igHashtags,
            hook: $hook,
        );

        return $this->draft(
            id: $topicId,
            igCaption: $built['igCaption'],
            igHashtags: $built['igHashtags'],
            hook: $built['hook'],
            script30s: $built['script30s'],
            scenes: $built['scenes'],
        );
    }

    public function attachTelegramMessage(int|string $id, string $chatId, ?int $messageId = null): ?Topic
    {
        $topic = $this->repository->find($id);
        if ($topic === null) {
            return null;
        }

        return $this->saveAndReload($topic->withTelegramContext(trim($chatId), $messageId));
    }

    /**
     * Registra la confirmación humana sobre el contenido visual + copy ya renderizados (sin marcar published).
     *
     * @return TransitionResult<Topic>
     */
    public function approvePublish(int|string $id, string $approvedBy): TransitionResult
    {
        $topic = $this->repository->find($id);
        if ($topic === null) {
            return TransitionResult::refused(TransitionCode::NotFound, 'approve_publish', 'Tema no encontrado.');
        }
        if (trim($approvedBy) === '') {
            return TransitionResult::refused(TransitionCode::GuardRefused, 'approve_publish', 'Se requiere aprobación humana explícita (approvedBy).');
        }
        if ($topic->status !== TopicStatus::Rendered) {
            return TransitionResult::refused(
                TransitionCode::InvalidState,
                'approve_publish',
                \sprintf('Solo se puede aprobar para publicación un tema en estado rendered (actual: %s).', $topic->status->value),
            );
        }

        $updated = $this->saveAndReload($topic->withPublishApproval(trim($approvedBy)));

        return TransitionResult::applied(
            entity: $updated,
            transition: 'approve_publish',
            from: $topic->status->value,
            to: $updated->status->value,
        );
    }

    /**
     * @return TransitionResult<Topic>
     */
    public function publish(int|string $id): TransitionResult
    {
        return $this->runner->apply($id, 'publish');
    }

    /**
     * @return TransitionResult<Topic>
     */
    public function discard(int|string $id, string $reason): TransitionResult
    {
        $result = $this->runner->apply($id, 'discard');
        if ($result->ok && $result->entity instanceof Topic) {
            $updated = $this->saveAndReload($result->entity->withDiscardReason($reason));

            return self::appliedResult($result, $updated);
        }

        return $result;
    }

    /**
     * @param TransitionResult<Topic> $result
     *
     * @return TransitionResult<Topic>
     */
    private static function appliedResult(TransitionResult $result, Topic $updated): TransitionResult
    {
        return TransitionResult::applied(
            entity: $updated,
            transition: $result->transition,
            from: (string) $result->from,
            to: (string) $result->to,
        );
    }

    private function saveAndReload(Topic $topic): Topic
    {
        $id = $this->repository->save($topic);
        $saved = $this->repository->find($id);
        \assert($saved instanceof Topic);

        return $saved;
    }

    /**
     * Fija explícitamente el tema visual de un tema (carrusel o reel), generando un `visualPlan` válido y persistido.
     */
    public function setVisualTheme(int|string $id, string $theme, ?string $palette = null): ?Topic
    {
        if (!\in_array($theme, VisualIdentityPlanner::THEMES, true)) {
            throw new \InvalidArgumentException(\sprintf(
                'Tema visual inválido "%s" (permitidos: %s).',
                $theme,
                implode(', ', VisualIdentityPlanner::THEMES),
            ));
        }

        $existing = $this->repository->find($id);
        if ($existing === null) {
            return null;
        }

        $lockDir = $this->appRoot . '/var';
        if (!is_dir($lockDir)) {
            mkdir($lockDir, 0775, true);
        }
        $lockFile = $lockDir . '/.visual-plan.lock';
        $handle = fopen($lockFile, 'c+');
        if ($handle === false) {
            throw new \RuntimeException('No se pudo abrir el archivo de bloqueo para asignar visualPlan.');
        }

        try {
            if (!flock($handle, \LOCK_EX)) {
                throw new \RuntimeException('No se pudo adquirir bloqueo exclusivo para asignar visualPlan.');
            }

            $topic = $this->repository->find($id);
            if ($topic === null) {
                return null;
            }

            $historyPlans = $this->collectVisualHistoryPlans($topic->id());
            $plan = VisualIdentityPlanner::assignForTheme($theme, $topic->slug, $historyPlans, $palette);

            return $this->saveAndReload($topic->withVisualPlan($plan));
        } finally {
            flock($handle, \LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * Indica si un tema ya renderizado debe volver a renderizarse porque su `visualPlan` cambió o faltan archivos.
     */
    public function needsVisualRerender(Topic $topic): bool
    {
        if ($topic->status !== TopicStatus::Rendered) {
            return false;
        }

        if ($topic->format === ContentFormat::Reel30s) {
            if ($topic->videoPath === null || !is_file($topic->videoPath)) {
                return true;
            }
            $propsPath = $this->appRoot . '/storage/remotion-props/' . $topic->slug . '.json';
        } else {
            if ($topic->imagePaths === []) {
                return true;
            }
            foreach ($topic->imagePaths as $img) {
                if (!is_file($img)) {
                    return true;
                }
            }
            $propsPath = $this->appRoot . '/storage/remotion-props/' . $topic->slug . '-slide-1.json';
        }

        $expectedSig = $topic->visualPlan['signature'] ?? null;
        if (!\is_string($expectedSig) || $expectedSig === '' || !is_file($propsPath)) {
            return true;
        }

        $raw = file_get_contents($propsPath);
        if (!\is_string($raw)) {
            return true;
        }
        $decoded = json_decode($raw, true);
        if (!\is_array($decoded) || !\is_array($decoded['spec'] ?? null) || !\is_array($decoded['spec']['visualPlan'] ?? null)) {
            return true;
        }

        return ($decoded['spec']['visualPlan']['signature'] ?? null) !== $expectedSig;
    }

    private function ensureVisualPlan(Topic $topic): Topic
    {
        if ($topic->visualPlan !== null) {
            $error = VisualIdentityPlanner::validate($topic->visualPlan);
            if ($error !== null) {
                throw new \InvalidArgumentException($error);
            }

            return $topic;
        }

        $lockDir = $this->appRoot . '/var';
        if (!is_dir($lockDir)) {
            mkdir($lockDir, 0775, true);
        }
        $lockFile = $lockDir . '/.visual-plan.lock';
        $handle = fopen($lockFile, 'c+');
        if ($handle === false) {
            throw new \RuntimeException('No se pudo abrir el archivo de bloqueo para asignar visualPlan.');
        }

        try {
            if (!flock($handle, \LOCK_EX)) {
                throw new \RuntimeException('No se pudo adquirir bloqueo exclusivo para asignar visualPlan.');
            }

            $topicId = $topic->id();
            if ($topicId !== null) {
                $reloaded = $this->repository->find($topicId);
                if ($reloaded instanceof Topic && $reloaded->visualPlan !== null) {
                    $error = VisualIdentityPlanner::validate($reloaded->visualPlan);
                    if ($error !== null) {
                        throw new \InvalidArgumentException($error);
                    }

                    return $reloaded;
                }
                if ($reloaded instanceof Topic) {
                    $topic = $reloaded;
                }
            }

            $historyPlans = $this->collectVisualHistoryPlans($topic->id());

            return $this->saveAndReload($topic->withVisualPlan(VisualIdentityPlanner::assign($topic->slug, $historyPlans)));
        } finally {
            flock($handle, \LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function collectVisualHistoryPlans(int|string|null $excludeId): array
    {
        $history = array_values(array_filter(
            $this->repository->all(),
            static fn (Topic $candidate): bool => $candidate->status !== TopicStatus::Discarded
                && $candidate->visualPlan !== null
                && VisualIdentityPlanner::validate($candidate->visualPlan) === null
                && $candidate->id() !== $excludeId,
        ));

        usort($history, static function (Topic $a, Topic $b): int {
            $cmp = strcmp(
                $b->visualPlan['assignedAt'] ?? '',
                $a->visualPlan['assignedAt'] ?? '',
            );
            if ($cmp !== 0) {
                return $cmp;
            }

            return (int) $b->id() <=> (int) $a->id();
        });

        return array_map(
            static fn (Topic $item): array => $item->visualPlan ?? [],
            $history,
        );
    }

    /**
     * Convierte las escenas del tema al esquema nativo de pinguino-ds (`ReelSpec.scenes`),
     * preservando compatibilidad con escenas heredadas.
     *
     * @return list<array<string, mixed>>
     */
    private static function buildReelScenes(Topic $topic, string $appRoot = ''): array
    {
        $category = $topic->effectiveCategory();
        $coverImage = self::findCoverImage($topic->slug, $appRoot);
        $introData = array_filter([
            'title' => $topic->title,
            'hook' => $topic->hook ?? $topic->title,
            'category' => $category->value,
            'coverImage' => $coverImage,
        ], static fn (mixed $v): bool => $v !== null);

        $first = $topic->scenes[0] ?? null;
        if (\is_array($first) && \in_array($first['type'] ?? null, ['intro', 'tip', 'news', 'terminal', 'pipeline', 'outro'], true)) {
            return array_map(static function (array $scene) use ($topic, $category, $introData): array {
                $type = \is_string($scene['type'] ?? null) ? $scene['type'] : 'tip';
                $rawData = $scene['data'] ?? [];
                $data = \is_array($rawData)
                    ? $rawData
                    : (\is_string($rawData) && trim($rawData) !== '' ? ['text' => trim($rawData)] : []);

                if ($type === 'intro') {
                    $scene['data'] = [...$introData, ...$data];
                } elseif ($type === 'outro') {
                    $scene['data'] = [
                        'cta' => \is_string($data['cta'] ?? null) && trim($data['cta']) !== ''
                            ? $data['cta']
                            : (\is_string($data['text'] ?? null) ? $data['text'] : 'Sígueme en @elpinguinoconsombrero'),
                    ];
                } elseif ($type === 'tip') {
                    $fallbackText = \is_string($data['caption'] ?? null) && trim($data['caption']) !== ''
                        ? $data['caption']
                        : (\is_string($data['text'] ?? null) ? $data['text'] : $topic->title);
                    $scene['data'] = [
                        'kicker' => \is_string($data['kicker'] ?? null) ? $data['kicker'] : strtoupper($category->value),
                        'title' => \is_string($data['title'] ?? null) && trim($data['title']) !== '' ? $data['title'] : $topic->title,
                        'filename' => \is_string($data['filename'] ?? null) && trim($data['filename']) !== '' ? $data['filename'] : 'guia.md',
                        'code' => \is_string($data['code'] ?? null) && trim($data['code']) !== '' ? $data['code'] : $fallbackText,
                        'caption' => \is_string($data['caption'] ?? null) ? $data['caption'] : null,
                    ];
                } elseif ($type === 'terminal') {
                    $lines = [];
                    if (\is_array($data['lines'] ?? null)) {
                        foreach ($data['lines'] as $row) {
                            if (\is_array($row) && \is_string($row['cmd'] ?? null) && trim($row['cmd']) !== '') {
                                $lines[] = [
                                    'cmd' => trim($row['cmd']),
                                    'out' => \is_array($row['out'] ?? null) ? array_values(array_map('strval', $row['out'])) : [],
                                ];
                            } elseif (\is_string($row) && trim($row) !== '') {
                                $lines[] = ['cmd' => trim($row), 'out' => []];
                            }
                        }
                    }
                    if ($lines === []) {
                        $cmdText = \is_string($data['text'] ?? null) && trim($data['text']) !== ''
                            ? $data['text']
                            : $topic->title;
                        $lines[] = ['cmd' => $cmdText, 'out' => ['✓ ok']];
                    }
                    $scene['data'] = [
                        'kicker' => \is_string($data['kicker'] ?? null) ? $data['kicker'] : strtoupper($category->value),
                        'title' => \is_string($data['title'] ?? null) ? $data['title'] : $topic->title,
                        'lines' => $lines,
                    ];
                } elseif ($type === 'pipeline') {
                    $steps = [];
                    if (\is_array($data['steps'] ?? null)) {
                        foreach ($data['steps'] as $idx => $step) {
                            if (\is_array($step) && \is_string($step['label'] ?? null) && trim($step['label']) !== '') {
                                $steps[] = $step;
                            } elseif (\is_string($step) && trim($step) !== '') {
                                $steps[] = ['label' => trim($step), 'status' => $idx === 0 ? 'done' : 'active'];
                            }
                        }
                    }
                    if ($steps === []) {
                        $steps[] = ['label' => \is_string($data['text'] ?? null) ? $data['text'] : $topic->title, 'status' => 'active'];
                    }
                    $scene['data'] = [
                        'kicker' => \is_string($data['kicker'] ?? null) ? $data['kicker'] : strtoupper($category->value),
                        'title' => \is_string($data['title'] ?? null) && trim($data['title']) !== '' ? $data['title'] : $topic->title,
                        'steps' => $steps,
                        'caption' => \is_string($data['caption'] ?? null) ? $data['caption'] : null,
                    ];
                } elseif ($type === 'news') {
                    if ($category === ContentCategory::Noticias && !isset($scene['layout'])) {
                        $scene['layout'] = 'browser';
                    }
                    $bullets = \is_array($data['bullets'] ?? null) ? array_values(array_map('strval', $data['bullets'])) : [];
                    if ($bullets === [] && \is_string($data['text'] ?? null) && trim($data['text']) !== '') {
                        $bullets[] = trim($data['text']);
                    }
                    $scene['data'] = [
                        'tag' => \is_string($data['tag'] ?? null) ? $data['tag'] : 'TECH',
                        'headline' => \is_string($data['headline'] ?? null) && trim($data['headline']) !== '' ? $data['headline'] : $topic->title,
                        'bullets' => $bullets,
                        'source' => \is_string($data['source'] ?? null) ? $data['source'] : 'noticias.dev',
                        'url' => \is_string($data['url'] ?? null) ? $data['url'] : $topic->sourceUrl,
                    ];
                }

                return $scene;
            }, $topic->scenes);
        }

        $scenes = [
            ['type' => 'intro', 'durationSec' => 2.5, 'data' => $introData],
        ];

        foreach ($topic->scenes as $scene) {
            $kicker = \is_string($scene['badge'] ?? null) ? $scene['badge'] : $topic->pillar->label();
            $title = \is_string($scene['title'] ?? null) ? $scene['title'] : $topic->title;
            $highlight = \is_string($scene['highlight'] ?? null) ? $scene['highlight'] : '';
            $lines = $scene['terminalLines'] ?? [];

            if ($category === ContentCategory::Roadmap) {
                $steps = [];
                if (\is_array($lines)) {
                    foreach ($lines as $idx => $line) {
                        if (\is_string($line) && trim($line) !== '') {
                            $steps[] = [
                                'label' => $line,
                                'status' => $idx === 0 ? 'done' : ($idx === 1 ? 'active' : 'next'),
                            ];
                        }
                    }
                }
                if ($steps === []) {
                    $steps = [
                        ['label' => $title, 'detail' => $highlight !== '' ? $highlight : null, 'status' => 'active'],
                    ];
                }
                $scenes[] = [
                    'type' => 'pipeline',
                    'data' => [
                        'kicker' => $kicker,
                        'title' => $title,
                        'steps' => $steps,
                        'caption' => $highlight !== '' ? $highlight : null,
                    ],
                ];
                continue;
            }

            if ($category === ContentCategory::Noticias) {
                $bullets = [];
                if ($highlight !== '') {
                    $bullets[] = $highlight;
                }
                if (\is_array($lines)) {
                    foreach ($lines as $line) {
                        if (\is_string($line) && trim($line) !== '') {
                            $bullets[] = $line;
                        }
                    }
                }
                $scenes[] = [
                    'type' => 'news',
                    'layout' => 'browser',
                    'data' => [
                        'tag' => $kicker,
                        'headline' => $title,
                        'bullets' => \array_slice($bullets, 0, 4),
                        'source' => $topic->sourceUrl ?? 'noticias.dev',
                        'url' => $topic->sourceUrl,
                    ],
                ];
                continue;
            }

            if (\is_array($lines) && $lines !== []) {
                $mappedLines = [];
                foreach ($lines as $line) {
                    if (\is_string($line) && trim($line) !== '') {
                        $mappedLines[] = ['cmd' => $line, 'out' => []];
                    }
                }
                if ($mappedLines !== []) {
                    $scenes[] = [
                        'type' => 'terminal',
                        'data' => [
                            'kicker' => $kicker,
                            'title' => $title,
                            'lines' => $mappedLines,
                        ],
                    ];
                    continue;
                }
            }

            $scenes[] = [
                'type' => 'tip',
                'data' => [
                    'kicker' => $kicker,
                    'title' => $title,
                    'caption' => $highlight,
                ],
            ];
        }

        $scenes[] = [
            'type' => 'outro',
            'durationSec' => 3.0,
            'data' => ['cta' => 'Sígueme para más tips de código'],
        ];

        return $scenes;
    }

    /**
     * Convierte una escena del tema al esquema nativo `PostSpec` de pinguino-ds.
     *
     * @param array<string, mixed> $scene
     *
     * @return array<string, mixed>
     */
    private static function buildPostSpec(Topic $topic, array $scene, int $index, int $total): array
    {
        $category = $topic->effectiveCategory();
        $page = \sprintf('%d/%d', $index + 1, $total);
        if (\in_array($scene['kind'] ?? null, ['cover', 'tip', 'news', 'list', 'pipeline'], true)) {
            return [
                ...$scene,
                'theme' => $topic->visualPlan['theme'] ?? 'auto',
                'seed' => $topic->slug,
                'visualPlan' => $topic->visualPlan,
                'page' => $page,
            ];
        }

        $kicker = \is_string($scene['badge'] ?? null) ? $scene['badge'] : $topic->pillar->label();
        $title = \is_string($scene['title'] ?? null) ? $scene['title'] : $topic->title;
        $highlight = \is_string($scene['highlight'] ?? null) ? $scene['highlight'] : ($topic->hook ?? '');
        $lines = $scene['terminalLines'] ?? [];

        if ($index === 0) {
            return [
                'kind' => 'cover',
                'theme' => $topic->visualPlan['theme'] ?? 'auto',
                'seed' => $topic->slug,
                'visualPlan' => $topic->visualPlan,
                'kicker' => $kicker,
                'title' => $title,
                'subtitle' => $highlight,
                'page' => $page,
            ];
        }

        if ($category === ContentCategory::Roadmap) {
            $items = \is_array($lines)
                ? array_values(array_filter($lines, static fn (mixed $l): bool => \is_string($l) && trim($l) !== ''))
                : [];

            return [
                'kind' => 'pipeline',
                'theme' => $topic->visualPlan['theme'] ?? 'auto',
                'seed' => $topic->slug,
                'visualPlan' => $topic->visualPlan,
                'kicker' => $kicker,
                'title' => $title,
                'items' => $items !== [] ? $items : [$highlight !== '' ? $highlight : $title],
                'page' => $page,
            ];
        }

        if ($category === ContentCategory::Noticias) {
            $items = array_values(array_filter([
                $highlight !== '' ? $highlight : null,
                \is_string($scene['metricValue'] ?? null) ? $scene['metricValue'] : null,
            ], static fn (mixed $v): bool => $v !== null));

            return [
                'kind' => 'news',
                'theme' => $topic->visualPlan['theme'] ?? 'auto',
                'seed' => $topic->slug,
                'visualPlan' => $topic->visualPlan,
                'kicker' => $kicker,
                'title' => $title,
                'items' => $items,
                'source' => $topic->sourceUrl ?? 'noticias.dev',
                'url' => $topic->sourceUrl,
                'page' => $page,
            ];
        }

        if (\is_array($lines) && $lines !== []) {
            $codeLines = array_values(array_filter($lines, static fn (mixed $l): bool => \is_string($l) && trim($l) !== ''));
            if ($codeLines !== []) {
                return [
                    'kind' => 'tip',
                    'theme' => $topic->visualPlan['theme'] ?? 'auto',
                    'seed' => $topic->slug,
                    'visualPlan' => $topic->visualPlan,
                    'kicker' => $kicker,
                    'title' => $title,
                    'subtitle' => $highlight,
                    'filename' => \is_string($scene['metricLabel'] ?? null) ? $scene['metricLabel'] : 'terminal.sh',
                    'code' => implode("\n", $codeLines),
                    'page' => $page,
                ];
            }
        }

        $items = array_values(array_filter([
            $highlight !== '' ? $highlight : null,
            \is_string($scene['metricValue'] ?? null) ? $scene['metricValue'] : null,
        ], static fn (mixed $v): bool => $v !== null));

        return [
            'kind' => 'news',
            'theme' => $topic->visualPlan['theme'] ?? 'auto',
            'seed' => $topic->slug,
            'visualPlan' => $topic->visualPlan,
            'kicker' => $kicker,
            'title' => $title,
            'items' => $items,
            'page' => $page,
        ];
    }

    /**
     * Migra registros desde un topics.json heredado solo si el repositorio actual está vacío.
     *
     * @param RepositoryInterface<Topic> $repository
     */
    public static function migrateFromJsonIfEmpty(RepositoryInterface $repository, string $jsonPath): int
    {
        if (!is_file($jsonPath) || $repository->all() !== []) {
            return 0;
        }

        $raw = file_get_contents($jsonPath);
        if (!\is_string($raw) || trim($raw) === '') {
            return 0;
        }

        $decoded = json_decode($raw, true);
        if (!\is_array($decoded)) {
            return 0;
        }

        $imported = 0;
        foreach ($decoded as $row) {
            if (\is_array($row)) {
                /** @var array<string, mixed> $row */
                $repository->save(Topic::fromArray($row));
                ++$imported;
            }
        }

        return $imported;
    }

    private static function findCoverImage(string $slug, string $appRoot): ?string
    {
        if ($appRoot === '') {
            return null;
        }
        foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
            $rel = 'covers/' . $slug . '.' . $ext;
            if (is_file($appRoot . '/pinguino-ds/public/' . $rel)) {
                return $rel;
            }
        }

        return null;
    }

    private static function formatGnomeClock(): string
    {
        $tzName = getenv('TZ');
        $tz = new \DateTimeZone(\is_string($tzName) && $tzName !== '' ? $tzName : 'America/Mexico_City');
        $now = new \DateTimeImmutable('now', $tz);
        $months = [
            1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
            5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
        ];
        $month = $months[(int) $now->format('n')];

        return $now->format('j') . ' ' . $month . ', ' . $now->format('H:i');
    }

    private static function slugify(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        return $slug !== '' ? substr($slug, 0, 48) : 'topic-' . bin2hex(random_bytes(3));
    }
}
