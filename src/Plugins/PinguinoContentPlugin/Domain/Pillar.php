<?php

declare(strict_types=1);

namespace App\Plugins\PinguinoContentPlugin\Domain;

/**
 * Pilares de contenido de @elpinguinoconsombrero.
 */
enum Pillar: string
{
    case MundoDev = 'mundo-dev';
    case HacksArquitectura = 'hacks-arquitectura';
    case BackendDevOpsFullStack = 'backend-devops-fullstack';

    public function label(): string
    {
        return match ($this) {
            self::MundoDev => 'Mundo Dev: Tips, Noticias y Roadmap',
            self::HacksArquitectura => 'Hacks de programación y arquitectura',
            self::BackendDevOpsFullStack => 'Backend • DevOps • Full Stack',
        };
    }
}
