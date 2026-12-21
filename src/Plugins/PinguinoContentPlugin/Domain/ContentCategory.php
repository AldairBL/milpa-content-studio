<?php

declare(strict_types=1);

namespace App\Plugins\PinguinoContentPlugin\Domain;

/**
 * Categoría visual del contenido en pinguino-ds.
 *
 * Determina el apoyo visual obligatorio en Reels e imágenes:
 * - tips     -> terminal
 * - roadmap  -> pipeline
 * - noticias -> navegador (browser)
 * - devops   -> terminal
 */
enum ContentCategory: string
{
    case Tips = 'tips';
    case Roadmap = 'roadmap';
    case Noticias = 'noticias';
    case Devops = 'devops';

    public static function defaultFromPillar(Pillar $pillar): self
    {
        return match ($pillar) {
            Pillar::BackendDevOpsFullStack => self::Devops,
            Pillar::HacksArquitectura => self::Tips,
            Pillar::MundoDev => self::Noticias,
        };
    }

    public function reelSceneType(): string
    {
        return match ($this) {
            self::Tips, self::Devops => 'terminal',
            self::Roadmap => 'pipeline',
            self::Noticias => 'news',
        };
    }

    public function reelLayout(): ?string
    {
        return match ($this) {
            self::Noticias => 'browser',
            default => null,
        };
    }

    public function postKind(): string
    {
        return match ($this) {
            self::Tips, self::Devops => 'tip',
            self::Roadmap => 'pipeline',
            self::Noticias => 'news',
        };
    }

    public function visualSummary(): string
    {
        return match ($this) {
            self::Tips => 'Terminal (pinguino-ds: terminal / tip)',
            self::Roadmap => 'Pipeline visual (pinguino-ds: pipeline)',
            self::Noticias => 'Navegador con ventana de noticia (pinguino-ds: news/browser)',
            self::Devops => 'Terminal (pinguino-ds: terminal / tip)',
        };
    }
}
