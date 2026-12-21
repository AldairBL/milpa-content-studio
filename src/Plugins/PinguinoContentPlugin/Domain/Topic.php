<?php

declare(strict_types=1);

namespace App\Plugins\PinguinoContentPlugin\Domain;

use Milpa\Data\EntityInterface;

/**
 * Entidad inmutable que representa un tema de contenido para @elpinguinoconsombrero.
 */
final readonly class Topic implements EntityInterface
{
    /**
     * @param list<string>               $igHashtags
     * @param list<array<string, mixed>> $scenes
     * @param list<string>               $imagePaths
     */
    public function __construct(
        public int|string|null $id,
        public string $slug,
        public string $title,
        public Pillar $pillar,
        public ContentFormat $format,
        public TopicStatus $status = TopicStatus::Idea,
        public int $score = 50,
        public ?string $sourceUrl = null,
        public ?string $approvedBy = null,
        public ?string $igCaption = null,
        public array $igHashtags = [],
        public ?string $hook = null,
        public ?string $script30s = null,
        public array $scenes = [],
        public ?string $audioPath = null,
        public ?float $audioDurationSec = null,
        public ?string $videoPath = null,
        public array $imagePaths = [],
        public ?string $discardReason = null,
        public string $createdAt = '',
        public string $updatedAt = '',
        public ?ContentCategory $category = null,
        public ?string $pausedFrom = null,
        public ?string $pauseReason = null,
        public ?string $scriptSource = null,
        public ?string $telegramChatId = null,
        public ?int $telegramMessageId = null,
        public ?string $publishApprovedBy = null,
        public ?string $publishApprovedAt = null,
        /** @var array<string, string>|null */
        public ?array $visualPlan = null,
        public ?string $ideaSummary = null,
        public ?string $sourceProject = null,
        public ?string $sourceReason = null,
        public ?string $sourceRef = null,
    ) {
    }

    public function effectiveCategory(): ContentCategory
    {
        return $this->category ?? ContentCategory::defaultFromPillar($this->pillar);
    }

    public function id(): int|string|null
    {
        return $this->id;
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function cloneWith(array $overrides): self
    {
        /** @var TopicStatus $status */
        $status = $overrides['status'] ?? $this->status;
        /** @var int $score */
        $score = $overrides['score'] ?? $this->score;
        /** @var ?string $approvedBy */
        $approvedBy = \array_key_exists('approvedBy', $overrides) ? $overrides['approvedBy'] : $this->approvedBy;
        /** @var ?string $igCaption */
        $igCaption = \array_key_exists('igCaption', $overrides) ? $overrides['igCaption'] : $this->igCaption;
        /** @var list<string> $igHashtags */
        $igHashtags = \array_key_exists('igHashtags', $overrides) ? $overrides['igHashtags'] : $this->igHashtags;
        /** @var ?string $hook */
        $hook = \array_key_exists('hook', $overrides) ? $overrides['hook'] : $this->hook;
        /** @var ?string $script30s */
        $script30s = \array_key_exists('script30s', $overrides) ? $overrides['script30s'] : $this->script30s;
        /** @var list<array<string, mixed>> $scenes */
        $scenes = \array_key_exists('scenes', $overrides) ? $overrides['scenes'] : $this->scenes;
        /** @var ?string $audioPath */
        $audioPath = \array_key_exists('audioPath', $overrides) ? $overrides['audioPath'] : $this->audioPath;
        /** @var ?float $audioDurationSec */
        $audioDurationSec = \array_key_exists('audioDurationSec', $overrides) ? $overrides['audioDurationSec'] : $this->audioDurationSec;
        /** @var ?string $videoPath */
        $videoPath = \array_key_exists('videoPath', $overrides) ? $overrides['videoPath'] : $this->videoPath;
        /** @var list<string> $imagePaths */
        $imagePaths = \array_key_exists('imagePaths', $overrides) ? $overrides['imagePaths'] : $this->imagePaths;
        /** @var ?string $discardReason */
        $discardReason = \array_key_exists('discardReason', $overrides) ? $overrides['discardReason'] : $this->discardReason;
        /** @var ?string $pausedFrom */
        $pausedFrom = \array_key_exists('pausedFrom', $overrides) ? $overrides['pausedFrom'] : $this->pausedFrom;
        /** @var ?string $pauseReason */
        $pauseReason = \array_key_exists('pauseReason', $overrides) ? $overrides['pauseReason'] : $this->pauseReason;
        /** @var ?string $scriptSource */
        $scriptSource = \array_key_exists('scriptSource', $overrides) ? $overrides['scriptSource'] : $this->scriptSource;
        /** @var ?string $telegramChatId */
        $telegramChatId = \array_key_exists('telegramChatId', $overrides) ? $overrides['telegramChatId'] : $this->telegramChatId;
        /** @var ?int $telegramMessageId */
        $telegramMessageId = \array_key_exists('telegramMessageId', $overrides) ? $overrides['telegramMessageId'] : $this->telegramMessageId;
        /** @var ?string $publishApprovedBy */
        $publishApprovedBy = \array_key_exists('publishApprovedBy', $overrides) ? $overrides['publishApprovedBy'] : $this->publishApprovedBy;
        /** @var ?string $publishApprovedAt */
        $publishApprovedAt = \array_key_exists('publishApprovedAt', $overrides) ? $overrides['publishApprovedAt'] : $this->publishApprovedAt;
        /** @var array<string, string>|null $visualPlan */
        $visualPlan = \array_key_exists('visualPlan', $overrides) ? $overrides['visualPlan'] : $this->visualPlan;
        /** @var ?string $ideaSummary */
        $ideaSummary = \array_key_exists('ideaSummary', $overrides) ? $overrides['ideaSummary'] : $this->ideaSummary;
        /** @var ?string $sourceProject */
        $sourceProject = \array_key_exists('sourceProject', $overrides) ? $overrides['sourceProject'] : $this->sourceProject;
        /** @var ?string $sourceReason */
        $sourceReason = \array_key_exists('sourceReason', $overrides) ? $overrides['sourceReason'] : $this->sourceReason;
        /** @var ?string $sourceRef */
        $sourceRef = \array_key_exists('sourceRef', $overrides) ? $overrides['sourceRef'] : $this->sourceRef;

        return new self(
            id: $this->id,
            slug: $this->slug,
            title: $this->title,
            pillar: $this->pillar,
            format: $this->format,
            status: $status,
            score: $score,
            sourceUrl: $this->sourceUrl,
            approvedBy: $approvedBy,
            igCaption: $igCaption,
            igHashtags: $igHashtags,
            hook: $hook,
            script30s: $script30s,
            scenes: $scenes,
            audioPath: $audioPath,
            audioDurationSec: $audioDurationSec,
            videoPath: $videoPath,
            imagePaths: $imagePaths,
            discardReason: $discardReason,
            createdAt: $this->createdAt,
            updatedAt: gmdate('c'),
            category: $this->category,
            pausedFrom: $pausedFrom,
            pauseReason: $pauseReason,
            scriptSource: $scriptSource,
            telegramChatId: $telegramChatId,
            telegramMessageId: $telegramMessageId,
            publishApprovedBy: $publishApprovedBy,
            publishApprovedAt: $publishApprovedAt,
            visualPlan: $visualPlan,
            ideaSummary: $ideaSummary,
            sourceProject: $sourceProject,
            sourceReason: $sourceReason,
            sourceRef: $sourceRef,
        );
    }

    public function withStatus(TopicStatus $status): self
    {
        return $this->cloneWith(['status' => $status]);
    }

    public function withScore(int $score): self
    {
        return $this->cloneWith(['score' => $score]);
    }

    public function withApprovedBy(string $approvedBy): self
    {
        return $this->cloneWith(['approvedBy' => $approvedBy]);
    }

    /**
     * @param list<string>               $igHashtags
     * @param list<array<string, mixed>> $scenes
     */
    public function withDraft(
        string $igCaption,
        array $igHashtags,
        string $hook,
        string $script30s,
        array $scenes,
    ): self {
        return $this->cloneWith([
            'igCaption' => $igCaption,
            'igHashtags' => $igHashtags,
            'hook' => $hook,
            'script30s' => $script30s,
            'scenes' => $scenes,
            'publishApprovedBy' => null,
            'publishApprovedAt' => null,
        ]);
    }

    public function withAudio(string $audioPath, float $durationSec): self
    {
        return $this->cloneWith([
            'audioPath' => $audioPath,
            'audioDurationSec' => $durationSec,
        ]);
    }

    public function withVideo(string $videoPath): self
    {
        return $this->cloneWith([
            'videoPath' => $videoPath,
            'publishApprovedBy' => null,
            'publishApprovedAt' => null,
        ]);
    }

    /**
     * @param list<string> $imagePaths
     */
    public function withImages(array $imagePaths): self
    {
        return $this->cloneWith([
            'imagePaths' => $imagePaths,
            'publishApprovedBy' => null,
            'publishApprovedAt' => null,
        ]);
    }

    public function withDiscardReason(string $reason): self
    {
        return $this->cloneWith(['discardReason' => $reason]);
    }

    public function withPaused(string $fromStatus, string $reason): self
    {
        return $this->cloneWith([
            'status' => TopicStatus::Paused,
            'pausedFrom' => $fromStatus,
            'pauseReason' => $reason,
        ]);
    }

    public function withResumed(): self
    {
        $restored = $this->pausedFrom !== null ? (TopicStatus::tryFrom($this->pausedFrom) ?? TopicStatus::Idea) : TopicStatus::Idea;

        return $this->cloneWith([
            'status' => $restored,
            'pausedFrom' => null,
            'pauseReason' => null,
        ]);
    }

    public function withScriptSource(string $source): self
    {
        return $this->cloneWith(['scriptSource' => $source]);
    }

    public function withTelegramContext(string $chatId, ?int $messageId = null): self
    {
        return $this->cloneWith([
            'telegramChatId' => $chatId,
            'telegramMessageId' => $messageId ?? $this->telegramMessageId,
        ]);
    }

    public function withPublishApproval(string $approvedBy, ?string $approvedAt = null): self
    {
        return $this->cloneWith([
            'publishApprovedBy' => $approvedBy,
            'publishApprovedAt' => $approvedAt ?? gmdate('c'),
        ]);
    }

    /** @param array<string, string> $visualPlan */
    public function withVisualPlan(array $visualPlan): self
    {
        return $this->cloneWith(['visualPlan' => $visualPlan]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'pillar' => $this->pillar->value,
            'category' => $this->effectiveCategory()->value,
            'visualSupport' => $this->effectiveCategory()->visualSummary(),
            'format' => $this->format->value,
            'status' => $this->status->value,
            'score' => $this->score,
            'sourceUrl' => $this->sourceUrl,
            'approvedBy' => $this->approvedBy,
            'igCaption' => $this->igCaption,
            'igHashtags' => $this->igHashtags,
            'hook' => $this->hook,
            'script30s' => $this->script30s,
            'scenes' => $this->scenes,
            'audioPath' => $this->audioPath,
            'audioDurationSec' => $this->audioDurationSec,
            'videoPath' => $this->videoPath,
            'imagePaths' => $this->imagePaths,
            'discardReason' => $this->discardReason,
            'pausedFrom' => $this->pausedFrom,
            'pauseReason' => $this->pauseReason,
            'scriptSource' => $this->scriptSource,
            'telegramChatId' => $this->telegramChatId,
            'telegramMessageId' => $this->telegramMessageId,
            'publishApprovedBy' => $this->publishApprovedBy,
            'publishApprovedAt' => $this->publishApprovedAt,
            'visualPlan' => $this->visualPlan,
            'ideaSummary' => $this->ideaSummary,
            'sourceProject' => $this->sourceProject,
            'sourceReason' => $this->sourceReason,
            'sourceRef' => $this->sourceRef,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): static
    {
        $id = $row['id'] ?? null;
        \assert($id === null || \is_int($id) || \is_string($id));

        /** @var list<string> $hashtags */
        $hashtags = \is_array($row['igHashtags'] ?? null) ? array_values(array_map('strval', $row['igHashtags'])) : [];

        /** @var list<array<string, mixed>> $scenes */
        $scenes = \is_array($row['scenes'] ?? null) ? array_values($row['scenes']) : [];

        /** @var list<string> $imagePaths */
        $imagePaths = \is_array($row['imagePaths'] ?? null) ? array_values(array_map('strval', $row['imagePaths'])) : [];

        $pillar = Pillar::from((string) ($row['pillar'] ?? Pillar::MundoDev->value));
        $category = isset($row['category'])
            ? (ContentCategory::tryFrom((string) $row['category']) ?? ContentCategory::defaultFromPillar($pillar))
            : ContentCategory::defaultFromPillar($pillar);

        return new self(
            id: $id,
            slug: (string) ($row['slug'] ?? ''),
            title: (string) ($row['title'] ?? ''),
            pillar: $pillar,
            format: ContentFormat::from((string) ($row['format'] ?? ContentFormat::Reel30s->value)),
            status: TopicStatus::from((string) ($row['status'] ?? TopicStatus::Idea->value)),
            score: (int) ($row['score'] ?? 50),
            sourceUrl: isset($row['sourceUrl']) ? (string) $row['sourceUrl'] : null,
            approvedBy: isset($row['approvedBy']) ? (string) $row['approvedBy'] : null,
            igCaption: isset($row['igCaption']) ? (string) $row['igCaption'] : null,
            igHashtags: $hashtags,
            hook: isset($row['hook']) ? (string) $row['hook'] : null,
            script30s: isset($row['script30s']) ? (string) $row['script30s'] : null,
            scenes: $scenes,
            audioPath: isset($row['audioPath']) ? (string) $row['audioPath'] : null,
            audioDurationSec: isset($row['audioDurationSec']) ? (float) $row['audioDurationSec'] : null,
            videoPath: isset($row['videoPath']) ? (string) $row['videoPath'] : null,
            imagePaths: $imagePaths,
            discardReason: isset($row['discardReason']) ? (string) $row['discardReason'] : null,
            createdAt: (string) ($row['createdAt'] ?? ''),
            updatedAt: (string) ($row['updatedAt'] ?? ''),
            category: $category,
            pausedFrom: isset($row['pausedFrom']) ? (string) $row['pausedFrom'] : null,
            pauseReason: isset($row['pauseReason']) ? (string) $row['pauseReason'] : null,
            scriptSource: isset($row['scriptSource']) ? (string) $row['scriptSource'] : null,
            telegramChatId: isset($row['telegramChatId']) ? (string) $row['telegramChatId'] : null,
            telegramMessageId: isset($row['telegramMessageId']) && is_numeric($row['telegramMessageId']) ? (int) $row['telegramMessageId'] : null,
            publishApprovedBy: isset($row['publishApprovedBy']) ? (string) $row['publishApprovedBy'] : null,
            publishApprovedAt: isset($row['publishApprovedAt']) ? (string) $row['publishApprovedAt'] : null,
            visualPlan: self::parseVisualPlan($row['visualPlan'] ?? null),
            ideaSummary: isset($row['ideaSummary']) ? (string) $row['ideaSummary'] : null,
            sourceProject: isset($row['sourceProject']) ? (string) $row['sourceProject'] : null,
            sourceReason: isset($row['sourceReason']) ? (string) $row['sourceReason'] : null,
            sourceRef: isset($row['sourceRef']) ? (string) $row['sourceRef'] : null,
        );
    }

    /**
     * Conserva `null` cuando el campo está ausente (temas legacy) y preserva cualquier estructura
     * presente (incluyendo arrays vacíos o valores corruptos) para que la validación fail-closed
     * en `TopicService` los rechace explícitamente en lugar de ignorarlos en silencio.
     *
     * @return array<string, string>|null
     */
    private static function parseVisualPlan(mixed $raw): ?array
    {
        if ($raw === null) {
            return null;
        }
        if (!\is_array($raw)) {
            return ['_invalid' => 'non_array'];
        }
        if ($raw === []) {
            return [];
        }

        $parsed = [];
        foreach ($raw as $key => $value) {
            if (!\is_string($key)) {
                $parsed['_invalid'] = 'non_string_key';
                continue;
            }
            $parsed[$key] = \is_string($value) ? $value : '__invalid_type__';
        }

        return $parsed;
    }
}
