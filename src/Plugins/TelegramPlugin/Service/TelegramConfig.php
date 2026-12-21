<?php

declare(strict_types=1);

namespace App\Plugins\TelegramPlugin\Service;

use App\Plugins\PinguinoContentPlugin\Domain\ContentCategory;
use App\Plugins\PinguinoContentPlugin\Domain\ContentFormat;
use App\Plugins\PinguinoContentPlugin\Domain\Pillar;
use Milpa\Runtime\Config;

/**
 * Configuración tipada del TelegramPlugin leída desde `config/app.php` + `.milpa/secrets.json` (`provider:declare`).
 */
final readonly class TelegramConfig
{
    /**
     * @param list<string> $allowedChatIds
     */
    public function __construct(
        public string $botToken,
        public string $webhookSecret,
        public array $allowedChatIds,
        public string $apiBaseUrl,
        public ContentFormat $defaultFormat,
        public Pillar $defaultPillar,
        public ?ContentCategory $defaultCategory,
        public bool $autoRender,
        public string $statePath,
    ) {
    }

    public static function fromMilpaConfig(?Config $config, string $appRoot): self
    {
        $rawToken = $config?->get('telegram.botToken', '');
        $rawSecret = $config?->get('telegram.webhookSecret', '');
        $rawAllowed = $config?->get('telegram.allowedChatIds', []);
        if (($rawAllowed === [] || $rawAllowed === '' || $rawAllowed === null)) {
            $envAllowed = getenv('TELEGRAM_ALLOWED_CHAT_IDS');
            if (\is_string($envAllowed) && trim($envAllowed) !== '') {
                $rawAllowed = $envAllowed;
            }
        }
        $rawBaseUrl = $config?->get('telegram.apiBaseUrl', 'https://api.telegram.org');
        $rawFormat = $config?->get('telegram.defaultFormat', ContentFormat::Reel30s->value);
        $rawPillar = $config?->get('telegram.defaultPillar', Pillar::HacksArquitectura->value);
        $rawCategory = $config?->get('telegram.defaultCategory', null);
        $rawAutoRender = $config?->get('telegram.autoRender', true);
        $rawStatePath = $config?->get('telegram.statePath', $appRoot . '/var/telegram-state.json');

        $allowed = [];
        if (\is_array($rawAllowed)) {
            foreach ($rawAllowed as $id) {
                $str = trim((string) $id);
                if ($str !== '') {
                    $allowed[] = $str;
                }
            }
        } elseif (\is_string($rawAllowed) && trim($rawAllowed) !== '') {
            foreach (explode(',', $rawAllowed) as $id) {
                $str = trim($id);
                if ($str !== '') {
                    $allowed[] = $str;
                }
            }
        }

        $format = \is_string($rawFormat)
            ? (ContentFormat::tryFrom($rawFormat) ?? ContentFormat::Reel30s)
            : ContentFormat::Reel30s;
        $pillar = \is_string($rawPillar)
            ? (Pillar::tryFrom($rawPillar) ?? Pillar::HacksArquitectura)
            : Pillar::HacksArquitectura;
        $category = \is_string($rawCategory) ? ContentCategory::tryFrom($rawCategory) : null;

        return new self(
            botToken: \is_string($rawToken) ? trim($rawToken) : '',
            webhookSecret: \is_string($rawSecret) ? trim($rawSecret) : '',
            allowedChatIds: array_values(array_unique($allowed)),
            apiBaseUrl: \is_string($rawBaseUrl) && trim($rawBaseUrl) !== '' ? rtrim(trim($rawBaseUrl), '/') : 'https://api.telegram.org',
            defaultFormat: $format,
            defaultPillar: $pillar,
            defaultCategory: $category,
            autoRender: (bool) $rawAutoRender,
            statePath: \is_string($rawStatePath) && trim($rawStatePath) !== '' ? $rawStatePath : $appRoot . '/var/telegram-state.json',
        );
    }

    public function isChatAllowed(string $chatId): bool
    {
        if ($this->allowedChatIds === []) {
            return false;
        }

        return \in_array(trim($chatId), $this->allowedChatIds, true);
    }
}
