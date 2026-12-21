<?php

declare(strict_types=1);

namespace App\Plugins\PinguinoContentPlugin\Domain;

enum ContentFormat: string
{
    case PostIg = 'post-ig';
    case Reel30s = 'reel-30s';
}
