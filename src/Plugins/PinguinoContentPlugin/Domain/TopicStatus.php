<?php

declare(strict_types=1);

namespace App\Plugins\PinguinoContentPlugin\Domain;

enum TopicStatus: string
{
    case Idea = 'idea';
    case Prioritized = 'prioritized';
    case Approved = 'approved';
    case Scripted = 'scripted';
    case AudioReady = 'audio_ready';
    case Rendered = 'rendered';
    case Paused = 'paused';
    case Published = 'published';
    case Discarded = 'discarded';
}
