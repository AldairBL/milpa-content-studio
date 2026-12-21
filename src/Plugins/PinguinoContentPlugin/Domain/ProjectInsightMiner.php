<?php

declare(strict_types=1);

namespace App\Plugins\PinguinoContentPlugin\Domain;

use Symfony\Component\Process\Process;

/**
 * Extractor de solo lectura que inspecciona un proyecto local externo para recolectar
 * decisiones técnicas (ADRs, SDDs, RFCs, changelogs, commits y stack) sin exponer secretos.
 */
final class ProjectInsightMiner
{
    private const MAX_ARTIFACTS = 20;
    private const MAX_EXCERPT_CHARS = 900;
    private const MAX_FILE_BYTES = 131072; // 128 KB

    /**
     * @return array<string, mixed>
     */
    public static function mine(
        string $projectPath,
        ?string $projectName = null,
        int $maxCommits = 20,
        ?string $focus = null,
    ): array {
        $trimmedPath = trim($projectPath);
        if ($trimmedPath === '') {
            return ['ok' => false, 'error' => 'project_path es obligatorio.'];
        }

        $resolvedPath = realpath($trimmedPath);
        if ($resolvedPath === false || !is_dir($resolvedPath) || !is_readable($resolvedPath)) {
            return ['ok' => false, 'error' => \sprintf('El directorio del proyecto no existe o no es legible: %s', $trimmedPath)];
        }

        $clampedCommits = max(1, min(50, $maxCommits));
        $normalizedFocus = $focus !== null && trim($focus) !== '' ? trim($focus) : null;

        $detectedName = self::resolveProjectName($resolvedPath, $projectName);
        $stack = self::detectStack($resolvedPath);
        $artifacts = self::collectArtifacts($resolvedPath, $normalizedFocus);
        $commits = self::collectRecentCommits($resolvedPath, $clampedCommits, $normalizedFocus);

        return [
            'ok' => true,
            'projectName' => $detectedName,
            'projectPath' => $resolvedPath,
            'focus' => $normalizedFocus,
            'stack' => $stack,
            'artifactsCount' => \count($artifacts),
            'artifacts' => $artifacts,
            'commitsCount' => \count($commits),
            'recentCommits' => $commits,
        ];
    }

    private static function resolveProjectName(string $root, ?string $override): string
    {
        if ($override !== null && trim($override) !== '') {
            return trim($override);
        }

        foreach (['composer.json', 'package.json'] as $manifest) {
            $path = $root . '/' . $manifest;
            if (!is_file($path) || !is_readable($path)) {
                continue;
            }
            $raw = file_get_contents($path);
            if (!\is_string($raw)) {
                continue;
            }
            $decoded = json_decode($raw, true);
            if (\is_array($decoded) && isset($decoded['name']) && \is_string($decoded['name']) && trim($decoded['name']) !== '') {
                return trim($decoded['name']);
            }
        }

        return basename($root);
    }

    /**
     * @return array<string, mixed>
     */
    private static function detectStack(string $root): array
    {
        $languages = [];
        $dependencies = [];
        $infra = [];

        $composerPath = $root . '/composer.json';
        if (is_file($composerPath) && is_readable($composerPath)) {
            $languages[] = 'PHP';
            $decoded = json_decode((string) file_get_contents($composerPath), true);
            if (\is_array($decoded) && \is_array($decoded['require'] ?? null)) {
                foreach (array_keys($decoded['require']) as $pkg) {
                    if (\is_string($pkg) && $pkg !== 'php' && !str_starts_with($pkg, 'ext-')) {
                        $dependencies[] = $pkg;
                    }
                }
            }
        }

        $packagePath = $root . '/package.json';
        if (is_file($packagePath) && is_readable($packagePath)) {
            $languages[] = 'JavaScript/TypeScript';
            $decoded = json_decode((string) file_get_contents($packagePath), true);
            if (\is_array($decoded)) {
                foreach (['dependencies', 'devDependencies'] as $section) {
                    if (\is_array($decoded[$section] ?? null)) {
                        foreach (array_keys($decoded[$section]) as $pkg) {
                            if (\is_string($pkg)) {
                                $dependencies[] = $pkg;
                            }
                        }
                    }
                }
            }
        }

        if (is_file($root . '/pyproject.toml') || is_file($root . '/requirements.txt')) {
            $languages[] = 'Python';
        }
        if (is_file($root . '/go.mod')) {
            $languages[] = 'Go';
        }
        if (is_file($root . '/Cargo.toml')) {
            $languages[] = 'Rust';
        }

        foreach (['Dockerfile', 'docker-compose.yml', 'docker-compose.yaml', 'compose.yml', 'compose.yaml', '.github/workflows', '.gitlab-ci.yml', 'Makefile', 'terraform', 'k8s'] as $marker) {
            if (file_exists($root . '/' . $marker)) {
                $infra[] = $marker;
            }
        }

        return [
            'languages' => array_values(array_unique($languages)),
            'topDependencies' => \array_slice(array_values(array_unique($dependencies)), 0, 25),
            'infraMarkers' => $infra,
        ];
    }

    /**
     * @return list<array{kind: string, path: string, title: string, excerpt: string}>
     */
    private static function collectArtifacts(string $root, ?string $focus): array
    {
        $candidates = [];

        // 1. Directorios de decisiones / arquitectura (alta señal editorial)
        $docDirs = [
            'docs/adr' => 'adr',
            'docs/adrs' => 'adr',
            'adr' => 'adr',
            '.milpa/decisions' => 'adr',
            'docs/sdd' => 'sdd',
            'docs/rfc' => 'rfc',
            'docs/rfcs' => 'rfc',
            'docs/architecture' => 'architecture',
        ];

        foreach ($docDirs as $relDir => $kind) {
            $absDir = $root . '/' . $relDir;
            if (!is_dir($absDir) || !is_readable($absDir)) {
                continue;
            }
            $entries = scandir($absDir);
            if ($entries === false) {
                continue;
            }
            rsort($entries);
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..' || !str_ends_with(strtolower($entry), '.md')) {
                    continue;
                }
                $relPath = $relDir . '/' . $entry;
                if (self::isSensitivePath($relPath)) {
                    continue;
                }
                $candidates[$relPath] = $kind;
            }
        }

        // 2. Documentos raíz de contexto y decisiones
        $singleDocs = [
            'docs/decisions.md' => 'decision_log',
            'ARCHITECTURE.md' => 'architecture',
            'docs/ARCHITECTURE.md' => 'architecture',
            'CHANGELOG.md' => 'changelog',
            'README.md' => 'readme',
        ];
        foreach ($singleDocs as $relPath => $kind) {
            if (is_file($root . '/' . $relPath) && !self::isSensitivePath($relPath)) {
                $candidates[$relPath] = $kind;
            }
        }

        // 3. Otros markdown en docs/ raíz (SDD/PLAN/guías)
        $docsRoot = $root . '/docs';
        if (is_dir($docsRoot) && is_readable($docsRoot)) {
            $entries = scandir($docsRoot);
            if ($entries !== false) {
                foreach ($entries as $entry) {
                    if ($entry === '.' || $entry === '..' || !str_ends_with(strtolower($entry), '.md')) {
                        continue;
                    }
                    $relPath = 'docs/' . $entry;
                    if (isset($candidates[$relPath]) || self::isSensitivePath($relPath)) {
                        continue;
                    }
                    $candidates[$relPath] = 'doc';
                }
            }
        }

        $focusTerms = self::tokenizeFocus($focus);
        $artifacts = [];

        foreach ($candidates as $relPath => $kind) {
            $absPath = $root . '/' . $relPath;
            if (!is_file($absPath) || !is_readable($absPath) || is_link($absPath)) {
                continue;
            }
            $size = filesize($absPath);
            if ($size === false || $size === 0 || $size > self::MAX_FILE_BYTES) {
                continue;
            }
            $content = file_get_contents($absPath);
            if (!\is_string($content) || trim($content) === '') {
                continue;
            }

            $sanitized = self::redactPotentialSecrets($content);
            if ($focusTerms !== [] && !self::matchesFocus($relPath . "\n" . $sanitized, $focusTerms)) {
                continue;
            }

            $artifacts[] = [
                'kind' => $kind,
                'path' => $relPath,
                'title' => self::extractTitle($sanitized, basename($relPath)),
                'excerpt' => self::buildExcerpt($sanitized),
            ];

            if (\count($artifacts) >= self::MAX_ARTIFACTS) {
                break;
            }
        }

        return $artifacts;
    }

    /**
     * @return list<array{hash: string, date: string, subject: string, body: string}>
     */
    private static function collectRecentCommits(string $root, int $limit, ?string $focus): array
    {
        if (!file_exists($root . '/.git')) {
            return [];
        }

        $process = new Process(
            ['git', 'log', '-n', (string) $limit, '--date=short', '--pretty=format:%h%x1f%ad%x1f%s%x1f%b%x1e'],
            $root,
            null,
            null,
            10.0,
        );
        $process->run();
        if (!$process->isSuccessful()) {
            return [];
        }

        $focusTerms = self::tokenizeFocus($focus);
        $rawRecords = explode("\x1e", trim($process->getOutput()));
        $commits = [];

        foreach ($rawRecords as $record) {
            $record = trim($record);
            if ($record === '') {
                continue;
            }
            $parts = explode("\x1f", $record, 4);
            $hash = trim($parts[0]);
            $date = trim($parts[1] ?? '');
            $subject = self::redactPotentialSecrets(trim($parts[2] ?? ''));
            $body = self::redactPotentialSecrets(trim($parts[3] ?? ''));
            if ($hash === '' || $subject === '') {
                continue;
            }
            if ($focusTerms !== [] && !self::matchesFocus($subject . ' ' . $body, $focusTerms)) {
                continue;
            }

            $commits[] = [
                'hash' => $hash,
                'date' => $date,
                'subject' => $subject,
                'body' => mb_substr((string) preg_replace('/\s+/', ' ', $body), 0, 260),
            ];
        }

        return $commits;
    }

    private static function isSensitivePath(string $relPath): bool
    {
        $lower = strtolower($relPath);

        return preg_match('/(^|\/)(\.env|secrets|credentials|id_rsa|id_ed25519)|(\.pem|\.key|\.p12|\.pfx|\.sqlite|\.db)$/i', $lower) === 1;
    }

    private static function redactPotentialSecrets(string $text): string
    {
        $patterns = [
            '/(?i)(api[_-]?key|secret|token|password|passwd|bearer)\s*[:=]\s*["\']?[A-Za-z0-9_\-\/.+=]{12,}["\']?/' => '$1=[REDACTED]',
            '/\b(?:ghp|gho|ghu|ghs|ghr|sk|pk|xoxb|xoxp)_[A-Za-z0-9_-]{16,}\b/' => '[REDACTED_TOKEN]',
            '/-----BEGIN [A-Z ]+ PRIVATE KEY-----[\s\S]*?-----END [A-Z ]+ PRIVATE KEY-----/' => '[REDACTED_PRIVATE_KEY]',
        ];

        $result = $text;
        foreach ($patterns as $pattern => $replacement) {
            $result = (string) preg_replace($pattern, $replacement, $result);
        }

        return $result;
    }

    private static function extractTitle(string $markdown, string $fallback): string
    {
        if (preg_match('/^\s*#\s+(.+)$/m', $markdown, $matches) === 1) {
            return trim($matches[1]);
        }

        return $fallback;
    }

    private static function buildExcerpt(string $markdown): string
    {
        $clean = trim((string) preg_replace("/\R{3,}/", "\n\n", $markdown));
        if (mb_strlen($clean) <= self::MAX_EXCERPT_CHARS) {
            return $clean;
        }

        return rtrim(mb_substr($clean, 0, self::MAX_EXCERPT_CHARS - 1)) . '…';
    }

    /**
     * @return list<string>
     */
    private static function tokenizeFocus(?string $focus): array
    {
        if ($focus === null || trim($focus) === '') {
            return [];
        }

        $parts = preg_split('/[\s,;]+/u', mb_strtolower(trim($focus))) ?: [];

        return array_values(array_filter($parts, static fn (string $t): bool => mb_strlen($t) >= 2));
    }

    /**
     * @param list<string> $terms
     */
    private static function matchesFocus(string $haystack, array $terms): bool
    {
        $lower = mb_strtolower($haystack);
        foreach ($terms as $term) {
            if (str_contains($lower, $term)) {
                return true;
            }
        }

        return false;
    }
}
