<?php

declare(strict_types=1);

namespace App\Plugins\PinguinoContentPlugin\Domain;

/**
 * Construye de forma determinista el borrador visual (`scenes`, `hook`, `igCaption`, `igHashtags`)
 * compatible con `pinguino-ds` cuando el usuario aporta directamente tema + guion.
 */
final class ScriptSceneBuilder
{
    /**
     * @param list<string> $igHashtags
     *
     * @return array{
     *     igCaption: string,
     *     igHashtags: list<string>,
     *     hook: string,
     *     script30s: string,
     *     scenes: list<array<string, mixed>>
     * }
     */
    public static function build(
        string $title,
        string $script,
        Pillar $pillar,
        ContentCategory $category,
        ContentFormat $format,
        ?string $igCaption = null,
        array $igHashtags = [],
        ?string $hook = null,
    ): array {
        $cleanTitle = trim($title);
        $cleanScript = self::sanitizeUserScript($script);
        if ($cleanScript === '') {
            $cleanScript = trim($script);
        }
        $chunks = self::splitIntoChunks($cleanScript);

        $resolvedHook = $hook !== null && trim($hook) !== ''
            ? trim($hook)
            : self::truncate($chunks[0] ?? $cleanTitle, 120);

        $resolvedHashtags = $igHashtags !== []
            ? array_values(array_map(static fn (string $tag): string => str_starts_with(trim($tag), '#') ? trim($tag) : '#' . trim($tag), array_filter($igHashtags, static fn (string $t): bool => trim($t) !== '')))
            : self::defaultHashtags($pillar, $category);

        $resolvedCaption = $igCaption !== null && trim($igCaption) !== ''
            ? trim($igCaption)
            : self::buildCaption($cleanTitle, $cleanScript, $resolvedHashtags);

        $scenes = $format === ContentFormat::Reel30s
            ? self::buildReelScenes($cleanTitle, $resolvedHook, $chunks, $pillar, $category)
            : self::buildPostScenes($cleanTitle, $resolvedHook, $chunks, $pillar, $category);

        return [
            'igCaption' => $resolvedCaption,
            'igHashtags' => $resolvedHashtags,
            'hook' => $resolvedHook,
            'script30s' => $cleanScript,
            'scenes' => $scenes,
        ];
    }

    /**
     * Elimina marcas de estructura escénica (ej. `[GANCHO | 0-3s]`, `[DESARROLLO | 3-20s]`,
     * `[CIERRE | 20-30s]`, `GANCHO:`, `CIERRE:`) para que no se narren ni aparezcan en pantalla.
     */
    private static function sanitizeUserScript(string $script): string
    {
        $rawLines = preg_split('/\R/', trim($script)) ?: [];
        $kept = [];

        foreach ($rawLines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                continue;
            }
            // Línea que es exclusivamente una etiqueta entre corchetes, ej. [GANCHO | 0-3s]
            if (preg_match('/^\[[^\]]{1,60}\]$/u', $line) === 1) {
                continue;
            }
            // Prefijos entre corchetes o etiquetas de sección al inicio de la línea
            $line = (string) preg_replace('/^\[[^\]]{1,60}\]\s*/u', '', $line);
            $line = (string) preg_replace(
                '/^(?:gancho|hook|intro|desarrollo|cuerpo|cierre|outro|cta)\s*(?:\([^)]*\))?\s*[:|-]\s*/iu',
                '',
                $line,
            );
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $kept[] = $line;
        }

        return implode("\n", $kept);
    }

    /**
     * @return list<string>
     */
    private static function splitIntoChunks(string $script): array
    {
        $rawLines = preg_split('/\R+/', $script) ?: [];
        $lines = array_values(array_filter(array_map('trim', $rawLines), static fn (string $l): bool => $l !== ''));

        if (\count($lines) >= 2) {
            if (\count($lines) <= 4) {
                return $lines;
            }

            // Agrupa guiones largos en 3 bloques equilibrados para no recortar la segunda mitad
            $groupSize = (int) ceil(\count($lines) / 3);
            $grouped = [];
            foreach (array_chunk($lines, $groupSize) as $group) {
                $grouped[] = implode(' ', $group);
            }

            return $grouped;
        }

        $sentences = preg_split('/(?<=[.!?])\s+/u', $script) ?: [];
        $sentences = array_values(array_filter(array_map('trim', $sentences), static fn (string $s): bool => $s !== ''));

        if ($sentences !== []) {
            return $sentences;
        }

        return [$script];
    }

    /**
     * @param list<string> $chunks
     *
     * @return list<array<string, mixed>>
     */
    private static function buildReelScenes(
        string $title,
        string $hook,
        array $chunks,
        Pillar $pillar,
        ContentCategory $category,
    ): array {
        $scenes = [
            [
                'type' => 'intro',
                'durationSec' => 2.5,
                'data' => [
                    'title' => $title,
                    'hook' => $hook,
                    'category' => $category->value,
                ],
            ],
        ];

        $kicker = strtoupper($category->value);

        if ($category === ContentCategory::Noticias) {
            $scenes[] = [
                'type' => 'news',
                'layout' => 'browser',
                'data' => [
                    'tag' => $kicker,
                    'headline' => $title,
                    'bullets' => \array_slice(array_map(static fn (string $c): string => self::truncate($c, 110), $chunks), 0, 4),
                    'source' => 'elpinguinoconsombrero.dev',
                ],
            ];
        } elseif ($category === ContentCategory::Roadmap) {
            $steps = [];
            foreach (\array_slice($chunks, 0, 4) as $idx => $chunk) {
                $steps[] = [
                    'label' => self::truncate($chunk, 75),
                    'status' => $idx === 0 ? 'done' : ($idx === 1 ? 'active' : 'next'),
                ];
            }
            $scenes[] = [
                'type' => 'pipeline',
                'data' => [
                    'kicker' => $pillar->label(),
                    'title' => $title,
                    'steps' => $steps,
                ],
            ];
        } else {
            $commandLines = array_values(array_filter(
                $chunks,
                static fn (string $c): bool => str_starts_with($c, '$') || str_starts_with($c, 'docker ') || str_starts_with($c, 'kubectl ') || str_starts_with($c, 'php ') || str_starts_with($c, 'git '),
            ));

            if ($commandLines !== []) {
                $scenes[] = [
                    'type' => 'terminal',
                    'data' => [
                        'kicker' => $kicker,
                        'title' => $title,
                        'lines' => array_map(
                            static fn (string $cmd): array => ['cmd' => ltrim($cmd, '$ '), 'out' => []],
                            \array_slice($commandLines, 0, 4),
                        ),
                    ],
                ];
            }

            $tipChunks = \array_slice($chunks, 0, 3);
            foreach ($tipChunks as $idx => $chunk) {
                $scenes[] = [
                    'type' => 'tip',
                    'data' => [
                        'kicker' => \sprintf('%s · %d/%d', $kicker, $idx + 1, \count($tipChunks)),
                        'title' => $idx === 0 ? $title : self::truncate($chunk, 56),
                        'filename' => 'notas.md',
                        'code' => self::truncate($chunk, 180),
                        'caption' => self::truncate($chunk, 140),
                    ],
                ];
            }
        }

        $scenes[] = [
            'type' => 'outro',
            'durationSec' => 3.0,
            'data' => [
                'cta' => 'Sígueme en @elpinguinoconsombrero',
            ],
        ];

        return $scenes;
    }

    /**
     * @param list<string> $chunks
     *
     * @return list<array<string, mixed>>
     */
    private static function buildPostScenes(
        string $title,
        string $hook,
        array $chunks,
        Pillar $pillar,
        ContentCategory $category,
    ): array {
        $kicker = $pillar->label();
        $slides = [
            [
                'kind' => 'cover',
                'kicker' => $kicker,
                'title' => $title,
                'subtitle' => $hook,
            ],
        ];

        $items = array_map(static fn (string $c): string => self::truncate($c, 130), \array_slice($chunks, 0, 5));

        if ($category === ContentCategory::Roadmap) {
            $slides[] = [
                'kind' => 'pipeline',
                'kicker' => 'ROADMAP',
                'title' => 'Paso a paso',
                'items' => $items,
            ];
        } elseif ($category === ContentCategory::Noticias) {
            $slides[] = [
                'kind' => 'news',
                'kicker' => 'NOTICIAS DEV',
                'title' => $title,
                'items' => $items,
                'source' => 'elpinguinoconsombrero.dev',
            ];
        } else {
            $slides[] = [
                'kind' => 'list',
                'kicker' => strtoupper($category->value),
                'title' => 'Puntos clave',
                'items' => $items,
            ];
        }

        return $slides;
    }

    /**
     * @param list<string> $hashtags
     */
    private static function buildCaption(string $title, string $script, array $hashtags): string
    {
        $summary = self::truncate($script, 320);
        $tagLine = implode(' ', $hashtags);

        return trim(\sprintf(
            "%s\n\n%s\n\nGuarda este contenido y sígueme en @elpinguinoconsombrero para más tips de ingeniería y Linux.\n\n%s",
            $title,
            $summary,
            $tagLine,
        ));
    }

    /**
     * @return list<string>
     */
    private static function defaultHashtags(Pillar $pillar, ContentCategory $category): array
    {
        $base = ['#programacion', '#desarrollodesoftware', '#dev', '#coding', '#linux'];

        $extra = match ($category) {
            ContentCategory::Devops => ['#devops', '#docker', '#kubernetes'],
            ContentCategory::Roadmap => ['#roadmap', '#arquitecturadesoftware', '#backend'],
            ContentCategory::Noticias => ['#technews', '#tecnologia', '#noticiasdev'],
            ContentCategory::Tips => match ($pillar) {
                Pillar::HacksArquitectura => ['#arquitecturadesoftware', '#cleancode', '#backend'],
                Pillar::BackendDevOpsFullStack => ['#backend', '#fullstack', '#devops'],
                Pillar::MundoDev => ['#mundodev', '#tecnologia', '#softwareengineer'],
            },
        };

        return array_values(array_unique([...$base, ...$extra]));
    }

    private static function truncate(string $text, int $maxLength): string
    {
        $normalized = trim((string) preg_replace('/\s+/', ' ', $text));
        if (mb_strlen($normalized) <= $maxLength) {
            return $normalized;
        }

        return rtrim(mb_substr($normalized, 0, $maxLength - 1)) . '…';
    }
}
