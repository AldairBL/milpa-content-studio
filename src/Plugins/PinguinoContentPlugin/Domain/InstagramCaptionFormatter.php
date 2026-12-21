<?php

declare(strict_types=1);

namespace App\Plugins\PinguinoContentPlugin\Domain;

/**
 * Normaliza descripciones para Instagram como texto plano limpio:
 * - Elimina sintaxis Markdown (`**negrita**`, `*cursiva*`, `` `código` ``, encabezados `# `) que Instagram no renderiza.
 * - Conserva `snake_case` (ej. `tenant_id`), emojis, saltos de línea y `#hashtags`.
 */
final class InstagramCaptionFormatter
{
    /**
     * @param list<string> $hashtags
     */
    public static function clean(string $caption, array $hashtags = []): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($caption));

        // Bloques de código cercados ```lang ... ```
        $text = (string) preg_replace('/```[a-zA-Z0-9_-]*\n?(.*?)```/s', '$1', $text);
        // Código inline `curl` -> curl
        $text = (string) preg_replace('/`([^`\n]+)`/', '$1', $text);
        // Encabezados Markdown al inicio de línea (### Título -> Título), sin tocar #hashtags
        $text = (string) preg_replace('/^#{1,6}\s+/m', '', $text);
        // Negrita **texto** o __texto__
        $text = (string) preg_replace('/\*\*([^*\n]+)\*\*/u', '$1', $text);
        $text = (string) preg_replace('/(?<![\p{L}\p{N}])__([^_\n]+)__(?![\p{L}\p{N}])/u', '$1', $text);
        // Cursiva *texto* (sin romper multiplicaciones ni viñetas sueltas)
        $text = (string) preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/u', '$1', $text);
        // Tachado ~~texto~~
        $text = (string) preg_replace('/~~([^~\n]+)~~/u', '$1', $text);
        // Links Markdown [texto](url) -> texto (url)
        $text = (string) preg_replace('/\[([^\]]+)\]\((https?:\/\/[^)]+)\)/u', '$1 ($2)', $text);

        // Colapsar exceso de saltos de línea (máx 2 seguidos) y espacios al final de línea
        $text = (string) preg_replace('/[ \t]+$/m', '', $text);
        $text = (string) preg_replace('/\n{3,}/', "\n\n", $text);
        $text = trim($text);

        // Asegurar hashtags al final si no están presentes en la descripción
        $missingTags = [];
        foreach ($hashtags as $tag) {
            $cleanTag = trim($tag);
            if ($cleanTag === '') {
                continue;
            }
            if (!str_starts_with($cleanTag, '#')) {
                $cleanTag = '#' . $cleanTag;
            }
            if (stripos($text, $cleanTag) === false) {
                $missingTags[] = $cleanTag;
            }
        }
        if ($missingTags !== []) {
            $text = trim($text) . "\n\n" . implode(' ', array_values(array_unique($missingTags)));
        }

        return trim($text);
    }
}
