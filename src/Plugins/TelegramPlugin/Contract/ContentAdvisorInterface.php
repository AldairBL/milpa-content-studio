<?php

declare(strict_types=1);

namespace App\Plugins\TelegramPlugin\Contract;

use App\Plugins\PinguinoContentPlugin\Domain\Topic;

/**
 * Puerto para asesoría editorial con IA (propuesta de ideas y redacción de guion/escenas).
 */
interface ContentAdvisorInterface
{
    public function modelLabel(): string;

    /**
     * @param list<string> $existingTitles
     *
     * @return array{
     *     ok: bool,
     *     ideas?: list<array{
     *         title: string,
     *         pillar: string,
     *         category: string,
     *         format: string,
     *         score: int,
     *         hook: string,
     *         summary: string
     *     }>,
     *     error?: string
     * }
     */
    public function proposeIdeas(int $count = 3, ?string $focus = null, array $existingTitles = []): array;

    /**
     * @return array{
     *     ok: bool,
     *     igCaption?: string,
     *     igHashtags?: list<string>,
     *     hook?: string,
     *     script30s?: string,
     *     scenes?: list<array<string, mixed>>,
     *     error?: string
     * }
     */
    public function draftTopic(Topic $topic): array;
}
