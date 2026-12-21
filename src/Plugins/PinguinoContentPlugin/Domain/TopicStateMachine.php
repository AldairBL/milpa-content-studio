<?php

declare(strict_types=1);

namespace App\Plugins\PinguinoContentPlugin\Domain;

use Milpa\Data\EntityInterface;
use Milpa\StateMachine\StateMachine;

/**
 * Máquina de estados declarativa con guardas estrictas para el flujo editorial.
 *
 * idea -> prioritized -> approved (humano) -> scripted -> audio_ready -> rendered -> published
 *                                                                                 \-> discarded
 */
final class TopicStateMachine
{
    public static function create(): StateMachine
    {
        return StateMachine::define()
            ->state(TopicStatus::Idea)
            ->state(TopicStatus::Prioritized)
            ->state(TopicStatus::Approved)
            ->state(TopicStatus::Scripted)
            ->state(TopicStatus::AudioReady)
            ->state(TopicStatus::Rendered)
            ->state(TopicStatus::Paused)
            ->terminal(TopicStatus::Published)
            ->terminal(TopicStatus::Discarded)
            ->transition(
                name: 'prioritize',
                from: [TopicStatus::Idea, TopicStatus::Prioritized],
                to: TopicStatus::Prioritized,
                guard: static function (?EntityInterface $entity, array $context): ?string {
                    $score = $context['score'] ?? null;
                    if (!\is_int($score) || $score < 1 || $score > 100) {
                        return 'El score de prioridad debe estar entre 1 y 100.';
                    }

                    return null;
                },
            )
            ->transition(
                name: 'approve',
                from: [TopicStatus::Idea, TopicStatus::Prioritized],
                to: TopicStatus::Approved,
                guard: static function (?EntityInterface $entity, array $context): ?string {
                    $approver = $context['approvedBy'] ?? null;
                    if (!\is_string($approver) || trim($approver) === '') {
                        return 'Se requiere aprobación humana explícita (approvedBy).';
                    }

                    return null;
                },
            )
            ->transition(
                name: 'draft',
                from: [
                    TopicStatus::Approved,
                    TopicStatus::Scripted,
                    TopicStatus::AudioReady,
                    TopicStatus::Rendered,
                ],
                to: TopicStatus::Scripted,
                guard: static function (?EntityInterface $entity, array $context): ?string {
                    if (!$entity instanceof Topic) {
                        return 'Entidad inválida.';
                    }
                    $caption = $context['igCaption'] ?? $entity->igCaption;
                    if (!\is_string($caption) || trim($caption) === '') {
                        return 'El borrador requiere igCaption.';
                    }
                    if ($entity->format === ContentFormat::Reel30s) {
                        $script = $context['script30s'] ?? $entity->script30s;
                        $scenes = $context['scenes'] ?? $entity->scenes;
                        if (!\is_string($script) || trim($script) === '') {
                            return 'Un Reel de 30s requiere script30s.';
                        }
                        if (!\is_array($scenes) || \count($scenes) < 2) {
                            return 'Un Reel de 30s requiere al menos 2 escenas para Remotion.';
                        }
                    }

                    return null;
                },
            )
            ->transition(
                name: 'generate_voice',
                from: [TopicStatus::Scripted, TopicStatus::AudioReady],
                to: TopicStatus::AudioReady,
                guard: static function (?EntityInterface $entity, array $context): ?string {
                    if (!$entity instanceof Topic) {
                        return 'Entidad inválida.';
                    }
                    if ($entity->format !== ContentFormat::Reel30s) {
                        return 'Solo los temas con formato reel-30s generan voz.';
                    }
                    $audioPath = $context['audioPath'] ?? null;
                    $duration = $context['audioDurationSec'] ?? null;
                    if (!\is_string($audioPath) || trim($audioPath) === '' || !\is_numeric($duration) || (float) $duration <= 0.0) {
                        return 'Se requiere un archivo de audio válido y duración mayor a 0s.';
                    }

                    return null;
                },
            )
            ->transition(
                name: 'render_video',
                from: [TopicStatus::AudioReady, TopicStatus::Rendered],
                to: TopicStatus::Rendered,
                guard: static function (?EntityInterface $entity, array $context): ?string {
                    if (!$entity instanceof Topic) {
                        return 'Entidad inválida.';
                    }
                    $videoPath = $context['videoPath'] ?? null;
                    if (!\is_string($videoPath) || trim($videoPath) === '') {
                        return 'Se requiere la ruta del video renderizado.';
                    }

                    return null;
                },
            )
            ->transition(
                name: 'render_post',
                from: [TopicStatus::Scripted, TopicStatus::Rendered],
                to: TopicStatus::Rendered,
                guard: static function (?EntityInterface $entity, array $context): ?string {
                    if (!$entity instanceof Topic) {
                        return 'Entidad inválida.';
                    }
                    if ($entity->format !== ContentFormat::PostIg) {
                        return 'Solo los temas con formato post-ig usan render_post.';
                    }
                    $images = $context['imagePaths'] ?? null;
                    if (!\is_array($images) || $images === []) {
                        return 'Se requiere al menos una imagen renderizada.';
                    }

                    return null;
                },
            )
            ->transition(
                name: 'publish',
                from: [TopicStatus::Scripted, TopicStatus::Rendered],
                to: TopicStatus::Published,
                guard: static function (?EntityInterface $entity, array $context): ?string {
                    if (!$entity instanceof Topic) {
                        return 'Entidad inválida.';
                    }
                    if ($entity->format === ContentFormat::Reel30s && $entity->status !== TopicStatus::Rendered) {
                        return 'Un Reel de 30s debe estar en estado rendered antes de publicarse.';
                    }

                    return null;
                },
            )
            ->transition(
                name: 'pause',
                from: [
                    TopicStatus::Idea,
                    TopicStatus::Prioritized,
                    TopicStatus::Approved,
                    TopicStatus::Scripted,
                    TopicStatus::AudioReady,
                    TopicStatus::Rendered,
                ],
                to: TopicStatus::Paused,
            )
            ->transition(
                name: 'resume',
                from: [TopicStatus::Paused],
                to: TopicStatus::Idea,
                guard: static function (?EntityInterface $entity, array $context): ?string {
                    if (!$entity instanceof Topic) {
                        return 'Entidad inválida.';
                    }
                    if ($entity->pausedFrom === null || TopicStatus::tryFrom($entity->pausedFrom) === null) {
                        return 'El tema pausado no tiene un estado previo válido para reanudar.';
                    }

                    return null;
                },
            )
            ->transition(
                name: 'discard',
                from: [
                    TopicStatus::Idea,
                    TopicStatus::Prioritized,
                    TopicStatus::Approved,
                    TopicStatus::Scripted,
                    TopicStatus::AudioReady,
                    TopicStatus::Rendered,
                    TopicStatus::Paused,
                ],
                to: TopicStatus::Discarded,
            );
    }
}
