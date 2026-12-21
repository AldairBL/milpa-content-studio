<?php

/**
 * This file is part of the Milpa framework.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency <hola@teamx.agency>
 *
 * @license Apache-2.0
 *
 * @link    https://github.com/getmilpa/framework
 */

declare(strict_types=1);

/**
 * verify-docs-layout.php — enforces strict separation of ADRs (`docs/adr/`) and SDDs (`docs/sdd/`).
 *
 *   php scripts/gates/verify-docs-layout.php [--root=DIR]
 *
 * Rules:
 *   1. `docs/adr/` must exist and contain EXCLUSIVELY ADR markdown files (`ADR-NNN-slug.md`).
 *      No subdirectories, dotfiles, READMEs, or other file types are permitted inside `docs/adr/`.
 *   2. `docs/sdd/` must exist and contain EXCLUSIVELY SDD markdown files (`SDD-NNN-slug.md`).
 *      No subdirectories, dotfiles, or non-SDD files are permitted inside `docs/sdd/`.
 *   3. No `ADR-*.md` file may live outside `docs/adr/` under `docs/`, and no `SDD-*.md` file
 *      may live outside `docs/sdd/` under `docs/`.
 *
 * Exit codes:
 *   0 — layout valid;
 *   1 — at least one layout violation;
 *   2 — unreadable root or unknown option.
 */
const DOCS_ADR_PATTERN = '/^ADR-\d{3}-[a-z0-9-]+\.md$/';
const DOCS_SDD_PATTERN = '/^SDD-\d{3}-[a-z0-9-]+\.md$/';
const DOCS_USAGE = "usage: php scripts/gates/verify-docs-layout.php [--root=DIR]\n";
const DOCS_KNOWN_OPTIONS = ['root'];

$options = [];
foreach (\array_slice($argv, 1) as $argument) {
    $name = str_starts_with($argument, '--') ? explode('=', substr($argument, 2), 2)[0] : '';
    if (!\in_array($name, DOCS_KNOWN_OPTIONS, true)) {
        fwrite(\STDERR, "verify-docs-layout: unknown argument {$argument}\n" . DOCS_USAGE);

        exit(2);
    }

    $options[$name] = explode('=', $argument, 2)[1] ?? '';
}

$root = rtrim($options['root'] ?? \dirname(__DIR__, 2), '/');
if ($root === '' || !is_dir($root) || !is_readable($root)) {
    fwrite(\STDERR, "verify-docs-layout: cannot read root {$root}\n");

    exit(2);
}

$violations = [];
$docsDir = $root . '/docs';
$adrDir = $docsDir . '/adr';
$sddDir = $docsDir . '/sdd';

if (!is_dir($adrDir)) {
    $violations[] = 'docs/adr/ directory is missing.';
} else {
    $entries = scandir($adrDir);
    if ($entries === false) {
        fwrite(\STDERR, "verify-docs-layout: cannot read {$adrDir}\n");

        exit(2);
    }

    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $fullPath = $adrDir . '/' . $entry;
        if (!is_file($fullPath) || is_link($fullPath)) {
            $violations[] = "docs/adr/{$entry}: only regular ADR files (ADR-NNN-slug.md) are allowed inside docs/adr/.";

            continue;
        }
        if (preg_match(DOCS_ADR_PATTERN, $entry) !== 1) {
            $violations[] = "docs/adr/{$entry}: non-ADR file inside docs/adr/ (expected ADR-NNN-slug.md).";
        }
    }
}

if (!is_dir($sddDir)) {
    $violations[] = 'docs/sdd/ directory is missing.';
} else {
    $entries = scandir($sddDir);
    if ($entries === false) {
        fwrite(\STDERR, "verify-docs-layout: cannot read {$sddDir}\n");

        exit(2);
    }

    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $fullPath = $sddDir . '/' . $entry;
        if (!is_file($fullPath) || is_link($fullPath)) {
            $violations[] = "docs/sdd/{$entry}: only regular SDD files (SDD-NNN-slug.md) are allowed inside docs/sdd/.";

            continue;
        }
        if (preg_match(DOCS_SDD_PATTERN, $entry) !== 1) {
            $violations[] = "docs/sdd/{$entry}: non-SDD file inside docs/sdd/ (expected SDD-NNN-slug.md).";
        }
    }
}

if (is_dir($docsDir)) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($docsDir, FilesystemIterator::SKIP_DOTS),
    );
    /** @var SplFileInfo $file */
    foreach ($iterator as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $rel = ltrim(substr($file->getPathname(), \strlen($docsDir)), '/');
        $base = $file->getFilename();

        if (!str_starts_with($rel, 'adr/') && preg_match('/^ADR-/i', $base) === 1) {
            $violations[] = "docs/{$rel}: ADR files must live exclusively inside docs/adr/.";
        }
        if (!str_starts_with($rel, 'sdd/') && preg_match('/^SDD-/i', $base) === 1) {
            $violations[] = "docs/{$rel}: SDD files must live exclusively inside docs/sdd/.";
        }
    }
}

if ($violations !== []) {
    fwrite(\STDERR, "verify-docs-layout: BLOCKED (" . \count($violations) . " violation(s)):\n");
    foreach ($violations as $violation) {
        fwrite(\STDERR, "  - {$violation}\n");
    }

    exit(1);
}

fwrite(\STDOUT, "verify-docs-layout: OK (docs/adr/ exclusively ADRs, docs/sdd/ exclusively SDDs).\n");

exit(0);
