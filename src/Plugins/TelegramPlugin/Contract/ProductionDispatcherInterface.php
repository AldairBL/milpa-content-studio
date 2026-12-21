<?php

declare(strict_types=1);

namespace App\Plugins\TelegramPlugin\Contract;

/**
 * Seam de despacho para la producción pesada (síntesis de voz + render en Remotion)
 * y envío automático del preview visual a Telegram.
 */
interface ProductionDispatcherInterface
{
    /**
     * @return array<string, mixed>
     */
    public function dispatch(int|string $topicId, ?string $chatId = null): array;
}
