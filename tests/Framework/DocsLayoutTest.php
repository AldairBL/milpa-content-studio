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

namespace App\Tests\Framework;

use App\Tests\Support\TemporaryDirectory;
use PHPUnit\Framework\TestCase;

final class DocsLayoutTest extends TestCase
{
    private string $repoRoot;
    private string $gateScript;

    protected function setUp(): void
    {
        $this->repoRoot = \dirname(__DIR__, 2);
        $this->gateScript = $this->repoRoot . '/scripts/gates/verify-docs-layout.php';
    }

    public function testRepositoryDocsLayoutPassesGate(): void
    {
        [$exitCode, $output] = $this->runGate($this->repoRoot);

        self::assertSame(0, $exitCode, "Expected docs layout gate to pass:\n" . $output);
    }

    public function testNonAdrFileInsideDocsAdrIsRefused(): void
    {
        $tmp = new TemporaryDirectory();
        try {
            mkdir($tmp->path . '/docs/adr', 0775, true);
            mkdir($tmp->path . '/docs/sdd', 0775, true);
            file_put_contents($tmp->path . '/docs/adr/ADR-001-valid.md', "# ADR-001\n");
            file_put_contents($tmp->path . '/docs/adr/README.md', "# Not an ADR\n");

            [$exitCode, $output] = $this->runGate($tmp->path);

            self::assertSame(1, $exitCode);
            self::assertStringContainsString('docs/adr/README.md', $output);
        } finally {
            $tmp->remove();
        }
    }

    public function testStraySddOutsideDocsSddIsRefused(): void
    {
        $tmp = new TemporaryDirectory();
        try {
            mkdir($tmp->path . '/docs/adr', 0775, true);
            mkdir($tmp->path . '/docs/sdd', 0775, true);
            file_put_contents($tmp->path . '/docs/SDD-001-stray.md', "# SDD-001\n");

            [$exitCode, $output] = $this->runGate($tmp->path);

            self::assertSame(1, $exitCode);
            self::assertStringContainsString('docs/SDD-001-stray.md', $output);
        } finally {
            $tmp->remove();
        }
    }

    public function testNonSddFileInsideDocsSddIsRefused(): void
    {
        $tmp = new TemporaryDirectory();
        try {
            mkdir($tmp->path . '/docs/adr', 0775, true);
            mkdir($tmp->path . '/docs/sdd', 0775, true);
            file_put_contents($tmp->path . '/docs/sdd/notes.md', "# Notes\n");

            [$exitCode, $output] = $this->runGate($tmp->path);

            self::assertSame(1, $exitCode);
            self::assertStringContainsString('docs/sdd/notes.md', $output);
        } finally {
            $tmp->remove();
        }
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function runGate(string $root): array
    {
        $cmd = \sprintf(
            '%s %s --root=%s 2>&1',
            escapeshellarg(\PHP_BINARY),
            escapeshellarg($this->gateScript),
            escapeshellarg($root),
        );
        $lines = [];
        $exitCode = 0;
        exec($cmd, $lines, $exitCode);

        return [$exitCode, implode("\n", $lines)];
    }
}
