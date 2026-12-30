<?php

declare(strict_types=1);

namespace App\Plugins\TelegramPlugin\Client;

use App\Plugins\PinguinoContentPlugin\Domain\ContentCategory;
use App\Plugins\PinguinoContentPlugin\Domain\ContentFormat;
use App\Plugins\PinguinoContentPlugin\Domain\Pillar;
use App\Plugins\PinguinoContentPlugin\Domain\ScriptSceneBuilder;
use App\Plugins\PinguinoContentPlugin\Domain\Topic;
use App\Plugins\TelegramPlugin\Contract\ContentAdvisorInterface;

/**
 * Adaptador de asesor editorial conectado a Ollama local (`/api/chat` con salida JSON).
 */
final readonly class OllamaContentAdvisor implements ContentAdvisorInterface
{
    public function __construct(
        private string $baseUrl,
        private string $model,
        private string $instructions = '',
    ) {
    }

    public function modelLabel(): string
    {
        return 'ollama:' . ($this->model !== '' ? $this->model : 'no-model');
    }

    public function proposeIdeas(int $count = 3, ?string $focus = null, array $existingTitles = []): array
    {
        $n = max(1, min(5, $count));
        $avoidBlock = $existingTitles !== []
            ? "NO repitas ni recicles ninguno de estos temas ya existentes:\n- " . implode("\n- ", \array_slice($existingTitles, 0, 20))
            : 'Sin temas previos que evitar.';

        $focusLine = $focus !== null && trim($focus) !== ''
            ? 'Enfoque pedido por el usuario: ' . trim($focus)
            : 'Enfoque libre dentro de desarrollo backend, DevOps, Linux, arquitectura de software o noticias tech actuales.';

        $cleanInstructions = self::stripPhoneticInstructions($this->instructions);
        $system = trim($cleanInstructions . "\n\nEres el estratega editorial de @elpinguinoconsombrero (Instagram tech en español). Escribe SIEMPRE con ortografía técnica correcta (ej. deploy, Docker, Kubernetes, Fine-Tuning, AI); NUNCA uses escritura fonética. Responde SIEMPRE exclusivamente con JSON válido sin markdown.");
        $user = <<<PROMPT
Propón exactamente {$n} ideas concretas y virales para Instagram de @elpinguinoconsombrero.
{$focusLine}
{$avoidBlock}

Devuelve ÚNICAMENTE un objeto JSON con esta forma exacta:
{
  "ideas": [
    {
      "title": "Título claro y atractivo en español (máx 75 caracteres)",
      "pillar": "mundo-dev | hacks-arquitectura | backend-devops-fullstack",
      "category": "tips | roadmap | noticias | devops",
      "format": "reel-30s | post-ig",
      "score": 85,
      "hook": "Gancho fuerte en 1 frase para los primeros 3 segundos",
      "summary": "Resumen en 1 frase de qué aprenderá el seguidor"
    }
  ]
}
PROMPT;

        $response = $this->chatJson($system, $user, 120);
        if (!$response['ok']) {
            return ['ok' => false, 'error' => $response['error'] ?? 'Error consultando Ollama local.'];
        }

        $data = $response['data'] ?? [];
        $rawIdeas = \is_array($data['ideas'] ?? null) ? $data['ideas'] : [];
        $normalized = [];

        foreach ($rawIdeas as $item) {
            if (!\is_array($item)) {
                continue;
            }
            $title = trim((string) ($item['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $pillar = Pillar::tryFrom((string) ($item['pillar'] ?? '')) ?? Pillar::HacksArquitectura;
            $category = ContentCategory::tryFrom((string) ($item['category'] ?? '')) ?? ContentCategory::defaultFromPillar($pillar);
            $format = ContentFormat::tryFrom((string) ($item['format'] ?? '')) ?? ContentFormat::Reel30s;
            $score = isset($item['score']) && is_numeric($item['score']) ? max(1, min(100, (int) $item['score'])) : 85;
            $hook = trim((string) ($item['hook'] ?? $title));
            $summary = trim((string) ($item['summary'] ?? $hook));

            $normalized[] = [
                'title' => self::sanitizePhonetics($title),
                'pillar' => $pillar->value,
                'category' => $category->value,
                'format' => $format->value,
                'score' => $score,
                'hook' => self::sanitizePhonetics($hook),
                'summary' => self::sanitizePhonetics($summary),
            ];
            if (\count($normalized) >= $n) {
                break;
            }
        }

        if ($normalized === []) {
            return ['ok' => false, 'error' => 'Ollama no devolvió ideas válidas en el JSON esperado.'];
        }

        return ['ok' => true, 'ideas' => $normalized];
    }

    public function draftTopic(Topic $topic): array
    {
        $category = $topic->effectiveCategory();
        $cleanInstructions = self::stripPhoneticInstructions($this->instructions);
        $system = trim($cleanInstructions . "\n\nEres el guionista técnico y diseñador editorial de @elpinguinoconsombrero. Escribe SIEMPRE con ortografía técnica correcta en español/inglés (ej. deploy, Docker, Kubernetes, API, Fine-Tuning, endpoint). NUNCA uses transcripciones fonéticas ni deformaciones de palabras como 'diplói' o 'dóker'. Responde SIEMPRE exclusivamente con JSON válido sin markdown.");

        $formatHint = $topic->format === ContentFormat::Reel30s
            ? <<<'SCHEMA'
El formato es reel-30s: genera 3 o 4 escenas donde `data` es SIEMPRE un objeto JSON (NUNCA un string):
- intro: {"type":"intro","durationSec":2.5,"data":{"title":"...","hook":"...","category":"tips"}}
- tip: {"type":"tip","data":{"kicker":"TIP","title":"...","filename":"ejemplo.yaml","code":"código o configuración corta (3-6 líneas)","caption":"resumen corto"}}
- terminal: {"type":"terminal","data":{"kicker":"CLI","title":"...","lines":[{"cmd":"comando real","out":["salida 1"]}]}}
- pipeline: {"type":"pipeline","data":{"kicker":"PASOS","title":"...","steps":[{"label":"Paso 1","status":"done"},{"label":"Paso 2","status":"active"}]}}
- news: {"type":"news","layout":"browser","data":{"tag":"TECH","headline":"...","bullets":["punto 1","punto 2"],"source":"noticias.dev"}}
- outro: {"type":"outro","durationSec":3,"data":{"cta":"Guarda este Reel y sígueme en @elpinguinoconsombrero"}}
SCHEMA
            : 'El formato es post-ig (carrusel): genera 3 a 5 slides con `kind` en ["cover", "tip", "news", "list", "pipeline"], `title`, `kicker`, `subtitle`, `items` o `code`.';

        $user = <<<PROMPT
Redacta el borrador completo para este tema de @elpinguinoconsombrero:
- Título: {$topic->title}
- Formato: {$topic->format->value}
- Pilar: {$topic->pillar->value}
- Categoría visual: {$category->value} ({$category->visualSummary()})

{$formatHint}

REGLAS OBLIGATORIAS:
1. Usa ortografía natural y técnica correcta en TODOS los campos (`ig_caption`, `hook`, `script_30s` y `scenes`). PROHIBIDO escribir palabras en fonética (como "diplói", "dóker", "kubernétis", "ricuest").
2. En `ig_caption`, redacta una descripción atractiva, limpia y bien espaciada en TEXTO PLANO para Instagram que COMPLEMENTE el video SIN copiar ni repetir el guion (`script_30s`): aporta una reflexión inicial, un checklist o resumen práctico distinto al guion, una pregunta para generar comentarios, CTA y 6-8 hashtags populares al final. PROHIBIDO usar Markdown (**negrita**, *cursiva*, `backticks`, ###) porque Instagram no soporta Markdown.
3. En `script_30s`, redacta un guion natural de 70-85 palabras listo para narrar en voz alta: PROHIBIDO incluir hashtags (#), arrobas (@), emojis, URLs o markdown (si mencionas la cuenta, escribe "El Pingüino con Sombrero").

Devuelve ÚNICAMENTE un JSON con esta forma:
{
  "ig_caption": "Descripción completa lista para Instagram con CTA y hashtags",
  "ig_hashtags": ["#devops", "#programacion", "#linux", "#elpinguinoconsombrero"],
  "hook": "Gancho inicial fuerte",
  "script_30s": "Guion narrado natural en español",
  "scenes": []
}
PROMPT;

        $response = $this->chatJson($system, $user, 150);
        if (!$response['ok']) {
            return ['ok' => false, 'error' => $response['error'] ?? 'Error redactando borrador con Ollama.'];
        }

        $data = $response['data'] ?? [];
        $script = trim((string) ($data['script_30s'] ?? ''));
        if ($script === '') {
            $script = $topic->title . '. Aprende a aplicarlo en producción paso a paso.';
        }

        $rawHashtags = \is_array($data['ig_hashtags'] ?? null) ? $data['ig_hashtags'] : [];
        $hashtags = array_values(array_filter(array_map(
            static fn (mixed $h): string => trim((string) $h),
            $rawHashtags,
        ), static fn (string $h): bool => $h !== ''));

        $cleanCaption = isset($data['ig_caption']) && \is_string($data['ig_caption'])
            ? self::sanitizePhonetics($data['ig_caption'])
            : null;
        $cleanHook = isset($data['hook']) && \is_string($data['hook'])
            ? self::sanitizePhonetics($data['hook'])
            : null;
        $cleanScript = self::sanitizeSpeechScript(self::sanitizePhonetics($script));

        $fallback = ScriptSceneBuilder::build(
            title: $topic->title,
            script: $cleanScript,
            pillar: $topic->pillar,
            category: $category,
            format: $topic->format,
            igCaption: $cleanCaption,
            igHashtags: $hashtags,
            hook: $cleanHook,
        );

        $rawScenes = \is_array($data['scenes'] ?? null) ? array_values($data['scenes']) : [];
        $validScenes = self::sanitizeScenes(self::filterValidScenes($rawScenes, $topic->format));

        return [
            'ok' => true,
            'igCaption' => $fallback['igCaption'],
            'igHashtags' => $fallback['igHashtags'],
            'hook' => $fallback['hook'],
            'script30s' => $fallback['script30s'],
            'scenes' => \count($validScenes) >= 2 ? $validScenes : $fallback['scenes'],
        ];
    }

    private static function stripPhoneticInstructions(string $instructions): string
    {
        return trim((string) preg_replace('/REGLA DE VOZ\s*\(script_30s\):.*$/is', '', $instructions));
    }

    private static function sanitizeSpeechScript(string $text): string
    {
        $result = (string) preg_replace('/https?:\/\/\S+/i', ' ', $text);
        $result = (string) preg_replace('/(?:^|\s)#[\p{L}\p{N}_-]+/u', ' ', $result);
        $result = (string) preg_replace('/@elpinguinoconsombrero\b/i', 'El Pingüino con Sombrero', $result);
        $result = (string) preg_replace('/@([\p{L}\p{N}_.-]+)/u', '$1', $result);
        $result = (string) preg_replace('/[*_`~#]+/', ' ', $result);
        $result = (string) preg_replace('/[\x{10000}-\x{10FFFF}\x{2600}-\x{27BF}]/u', ' ', $result);

        return trim((string) preg_replace('/\s+/', ' ', $result));
    }

    private static function sanitizePhonetics(string $text): string
    {
        $map = [
            '/\bdipl[oó]i\b/iu' => 'deploy',
            '/\bd[oó]ker\b/iu' => 'Docker',
            '/\bkubern[eé]tis\b/iu' => 'Kubernetes',
            '/\bricuests?\b/iu' => 'request',
            '/\b[eé]ndpoints?\b/iu' => 'endpoint',
            '/\by[eé]ison\b/iu' => 'JSON',
            '/\bgr[eé]isful sh[aá]tdaun\b/iu' => 'graceful shutdown',
            '/\bs[ií]ro d[aá]untaim\b/iu' => 'zero downtime',
            '/\bsigt[eé]rm\b/iu' => 'SIGTERM',
            '/\bp[oó]ds?\b/iu' => 'pod',
        ];

        $result = $text;
        foreach ($map as $pattern => $replacement) {
            $result = (string) preg_replace($pattern, $replacement, $result);
        }

        return $result;
    }

    /**
     * @param list<array<string, mixed>> $scenes
     *
     * @return list<array<string, mixed>>
     */
    private static function sanitizeScenes(array $scenes): array
    {
        return array_map(static function (array $scene): array {
            /** @var array<string, mixed> $cleaned */
            $cleaned = self::sanitizeRecursive($scene);

            return $cleaned;
        }, $scenes);
    }

    private static function sanitizeRecursive(mixed $value): mixed
    {
        if (\is_string($value)) {
            return self::sanitizePhonetics($value);
        }
        if (\is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = self::sanitizeRecursive($v);
            }
        }

        return $value;
    }

    /**
     * @param list<mixed> $scenes
     *
     * @return list<array<string, mixed>>
     */
    private static function filterValidScenes(array $scenes, ContentFormat $format): array
    {
        $out = [];
        foreach ($scenes as $scene) {
            if (!\is_array($scene)) {
                continue;
            }
            if ($format === ContentFormat::Reel30s) {
                $type = $scene['type'] ?? null;
                $data = $scene['data'] ?? null;
                if (!\is_string($type) || !\is_array($data)) {
                    continue;
                }
                if ($type === 'intro' || $type === 'outro') {
                    /** @var array<string, mixed> $scene */
                    $out[] = $scene;
                } elseif ($type === 'tip' && \is_string($data['title'] ?? null) && \is_string($data['code'] ?? null) && trim($data['code']) !== '') {
                    /** @var array<string, mixed> $scene */
                    $out[] = $scene;
                } elseif ($type === 'terminal' && \is_array($data['lines'] ?? null) && $data['lines'] !== []) {
                    $validLines = [];
                    foreach ($data['lines'] as $line) {
                        if (\is_array($line) && \is_string($line['cmd'] ?? null) && trim($line['cmd']) !== '') {
                            $validLines[] = [
                                'cmd' => trim($line['cmd']),
                                'out' => \is_array($line['out'] ?? null) ? array_values(array_map('strval', $line['out'])) : [],
                            ];
                        }
                    }
                    if ($validLines !== []) {
                        $scene['data']['lines'] = $validLines;
                        /** @var array<string, mixed> $scene */
                        $out[] = $scene;
                    }
                } elseif ($type === 'pipeline' && \is_array($data['steps'] ?? null) && $data['steps'] !== []) {
                    $validSteps = [];
                    foreach ($data['steps'] as $step) {
                        if (\is_array($step) && \is_string($step['label'] ?? null) && trim($step['label']) !== '') {
                            $validSteps[] = $step;
                        }
                    }
                    if ($validSteps !== []) {
                        $scene['data']['steps'] = $validSteps;
                        /** @var array<string, mixed> $scene */
                        $out[] = $scene;
                    }
                } elseif ($type === 'news' && \is_string($data['headline'] ?? null) && trim($data['headline']) !== '') {
                    /** @var array<string, mixed> $scene */
                    $out[] = $scene;
                }
            } else {
                $kind = $scene['kind'] ?? null;
                if (\is_string($kind) && \in_array($kind, ['cover', 'tip', 'news', 'list', 'pipeline'], true) && \is_string($scene['title'] ?? null) && trim($scene['title']) !== '') {
                    /** @var array<string, mixed> $scene */
                    $out[] = $scene;
                }
            }
        }

        return $out;
    }

    /**
     * @return array{ok: bool, data?: array<string, mixed>, error?: string}
     */
    private function chatJson(string $system, string $user, int $timeoutSec = 120): array
    {
        if (trim($this->baseUrl) === '' || trim($this->model) === '') {
            return ['ok' => false, 'error' => 'Ollama no está configurado (define agent.baseUrl y agent.model en config/app.php).'];
        }

        $url = rtrim($this->baseUrl, '/') . '/api/chat';
        $ch = curl_init($url);
        if ($ch === false) {
            return ['ok' => false, 'error' => 'No se pudo inicializar curl hacia Ollama.'];
        }

        $payload = [
            'model' => $this->model,
            'stream' => false,
            'format' => 'json',
            'options' => [
                'temperature' => 0.7,
            ],
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ];

        curl_setopt_array($ch, [
            \CURLOPT_POST => true,
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            \CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            \CURLOPT_TIMEOUT => $timeoutSec,
        ]);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int) curl_getinfo($ch, \CURLINFO_HTTP_CODE);

        if (!\is_string($raw)) {
            return ['ok' => false, 'error' => $err !== '' ? $err : 'No se pudo conectar con Ollama local.'];
        }
        if ($status >= 400) {
            return ['ok' => false, 'error' => \sprintf('Ollama respondió HTTP %d: %s', $status, mb_substr($raw, 0, 200))];
        }

        $envelope = json_decode($raw, true);
        $content = \is_array($envelope) && \is_array($envelope['message'] ?? null) && \is_string($envelope['message']['content'] ?? null)
            ? trim($envelope['message']['content'])
            : '';

        if ($content === '') {
            return ['ok' => false, 'error' => 'Ollama devolvió una respuesta vacía.'];
        }

        $decoded = json_decode($content, true);
        if (!\is_array($decoded)) {
            return ['ok' => false, 'error' => 'Ollama devolvió contenido que no es JSON válido.'];
        }

        /** @var array<string, mixed> $decoded */
        return ['ok' => true, 'data' => $decoded];
    }
}
