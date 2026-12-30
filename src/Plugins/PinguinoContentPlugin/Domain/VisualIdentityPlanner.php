<?php

declare(strict_types=1);

namespace App\Plugins\PinguinoContentPlugin\Domain;

/**
 * Asigna y valida una identidad visual reproducible:
 * - Evita repetir cualquier huella (`signature`) ya usada en el historial.
 * - Evita repetir la pareja `theme:palette` dentro de las últimas cinco asignaciones.
 */
final class VisualIdentityPlanner
{
    public const THEMES = ['flat', 'ide', 'neon', 'gnome2005', 'fedora', 'ubuntu', 'mint', 'pop_os', 'omarchy'];
    public const PALETTES = ['sombrero', 'aurora', 'terminal', 'solar', 'fedora', 'yaru', 'cinnamon', 'cosmic', 'tokyonight'];
    public const PATTERNS = ['grid', 'orbit', 'blueprint'];
    public const COMPOSITIONS = ['poster', 'card', 'split'];
    public const MOTIONS = ['snap', 'flow', 'build'];
    public const PAIR_WINDOW = 5;

    /** @var array<string, string> */
    public const THEME_DEFAULT_PALETTE = [
        'fedora' => 'fedora',
        'ubuntu' => 'yaru',
        'mint' => 'cinnamon',
        'pop_os' => 'cosmic',
        'omarchy' => 'tokyonight',
        'flat' => 'sombrero',
        'gnome2005' => 'sombrero',
        'neon' => 'aurora',
        'ide' => 'terminal',
    ];

    /**
     * Asigna un plan visual válido fijando explícitamente el tema elegido por el usuario,
     * manteniendo una paleta coherente y evitando repetir huellas recientes cuando es posible.
     *
     * @param list<array<string, mixed>> $historyPlans newest first
     *
     * @return array<string, string>
     */
    public static function assignForTheme(string $theme, string $seed, array $historyPlans, ?string $palette = null): array
    {
        if (!\in_array($theme, self::THEMES, true)) {
            throw new \InvalidArgumentException(\sprintf(
                'Tema visual inválido "%s" (permitidos: %s).',
                $theme,
                implode(', ', self::THEMES),
            ));
        }

        $chosenPalette = $palette ?? self::THEME_DEFAULT_PALETTE[$theme];
        if (!\in_array($chosenPalette, self::PALETTES, true)) {
            throw new \InvalidArgumentException(\sprintf(
                'Paleta visual inválida "%s" (permitidas: %s).',
                $chosenPalette,
                implode(', ', self::PALETTES),
            ));
        }

        $blockedSignatures = [];
        foreach ($historyPlans as $plan) {
            $sig = self::signature($plan);
            if ($sig !== '::::') {
                $blockedSignatures[$sig] = true;
            }
        }

        $candidates = [];
        foreach (self::PATTERNS as $pattern) {
            foreach (self::COMPOSITIONS as $composition) {
                foreach (self::MOTIONS as $motion) {
                    $candidates[] = [
                        'theme' => $theme,
                        'palette' => $chosenPalette,
                        'pattern' => $pattern,
                        'composition' => $composition,
                        'motion' => $motion,
                    ];
                }
            }
        }

        $count = \count($candidates);
        $start = (int) (hexdec(substr(hash('sha256', $seed . ':' . $theme), 0, 7)) % $count);
        $assignedAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.uP');

        for ($offset = 0; $offset < $count; ++$offset) {
            $candidate = $candidates[($start + $offset) % $count];
            $sig = self::signature($candidate);
            if (!isset($blockedSignatures[$sig])) {
                return [...$candidate, 'signature' => $sig, 'assignedAt' => $assignedAt];
            }
        }

        // Si las 27 variaciones con la paleta base ya fueron usadas, elegir el primer candidato determinista válido.
        $fallback = $candidates[$start];

        return [...$fallback, 'signature' => self::signature($fallback), 'assignedAt' => $assignedAt];
    }

    /**
     * @param list<array<string, mixed>> $historyPlans newest first
     *
     * @return array<string, string>
     */
    public static function assign(string $seed, array $historyPlans): array
    {
        $candidates = [];
        foreach (self::THEMES as $theme) {
            foreach (self::PALETTES as $palette) {
                foreach (self::PATTERNS as $pattern) {
                    foreach (self::COMPOSITIONS as $composition) {
                        foreach (self::MOTIONS as $motion) {
                            $candidates[] = [
                                'theme' => $theme,
                                'palette' => $palette,
                                'pattern' => $pattern,
                                'composition' => $composition,
                                'motion' => $motion,
                            ];
                        }
                    }
                }
            }
        }

        $blockedSignatures = [];
        foreach ($historyPlans as $plan) {
            $sig = self::signature($plan);
            if ($sig !== '::::') {
                $blockedSignatures[$sig] = true;
            }
        }

        $recent = \array_slice($historyPlans, 0, self::PAIR_WINDOW);
        $blockedPairs = [];
        foreach ($recent as $plan) {
            $pair = self::stringField($plan, 'theme') . ':' . self::stringField($plan, 'palette');
            if ($pair !== ':') {
                $blockedPairs[$pair] = true;
            }
        }

        $count = \count($candidates);
        $start = (int) (hexdec(substr(hash('sha256', $seed), 0, 7)) % $count);
        $assignedAt = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.uP');

        for ($offset = 0; $offset < $count; ++$offset) {
            $candidate = $candidates[($start + $offset) % $count];
            $sig = self::signature($candidate);
            $pair = $candidate['theme'] . ':' . $candidate['palette'];
            if (!isset($blockedSignatures[$sig]) && !isset($blockedPairs[$pair])) {
                return [...$candidate, 'signature' => $sig, 'assignedAt' => $assignedAt];
            }
        }

        throw new \LogicException('No existe una identidad visual disponible sin colisión en el historial.');
    }

    /**
     * Valida en modo fail-closed un `visualPlan` persistido.
     * Devuelve `null` si es válido o un mensaje de error si es inválido/incompleto.
     *
     * @param array<string, mixed> $plan
     */
    public static function validate(array $plan): ?string
    {
        if ($plan === []) {
            return 'El visualPlan está vacío.';
        }

        $theme = $plan['theme'] ?? null;
        if (!\is_string($theme) || !\in_array($theme, self::THEMES, true)) {
            return \sprintf('visualPlan.theme inválido (valores permitidos: %s).', implode(', ', self::THEMES));
        }

        $palette = $plan['palette'] ?? null;
        if (!\is_string($palette) || !\in_array($palette, self::PALETTES, true)) {
            return \sprintf('visualPlan.palette inválido (valores permitidos: %s).', implode(', ', self::PALETTES));
        }

        $pattern = $plan['pattern'] ?? null;
        if (!\is_string($pattern) || !\in_array($pattern, self::PATTERNS, true)) {
            return \sprintf('visualPlan.pattern inválido (valores permitidos: %s).', implode(', ', self::PATTERNS));
        }

        $composition = $plan['composition'] ?? null;
        if (!\is_string($composition) || !\in_array($composition, self::COMPOSITIONS, true)) {
            return \sprintf('visualPlan.composition inválido (valores permitidos: %s).', implode(', ', self::COMPOSITIONS));
        }

        $motion = $plan['motion'] ?? null;
        if (!\is_string($motion) || !\in_array($motion, self::MOTIONS, true)) {
            return \sprintf('visualPlan.motion inválido (valores permitidos: %s).', implode(', ', self::MOTIONS));
        }

        $expectedSignature = self::signature($plan);
        $signature = $plan['signature'] ?? null;
        if (!\is_string($signature) || $signature !== $expectedSignature) {
            return 'visualPlan.signature ausente o inconsistente con los campos del plan.';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $plan
     */
    public static function signature(array $plan): string
    {
        return implode(':', [
            self::stringField($plan, 'theme'),
            self::stringField($plan, 'palette'),
            self::stringField($plan, 'pattern'),
            self::stringField($plan, 'composition'),
            self::stringField($plan, 'motion'),
        ]);
    }

    /**
     * @param array<string, mixed> $plan
     */
    private static function stringField(array $plan, string $key): string
    {
        $value = $plan[$key] ?? '';

        return \is_string($value) ? $value : '';
    }
}
