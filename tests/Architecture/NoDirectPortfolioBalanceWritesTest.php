<?php

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * NoDirectPortfolioBalanceWritesTest
 *
 * Architecture guard: ensures no code outside BalanceMutationService
 * writes directly to portfolios.balance.
 *
 * Sanctioned mutation paths are ONLY:
 *   - BalanceMutationService::applyDelta()
 *   - BalanceMutationService::overwriteFromBroker()
 *   - BalanceMutationService::heal()
 *
 * Any direct write bypasses:
 *   - Lock ordering (Portfolio → Trade)
 *   - Financial snapshot audit trail
 *   - Cache invalidation
 *   - Deposit/withdrawal inclusion in balance formula
 *
 * HOW IT WORKS:
 * Scans every .php file under app/ and fails if it finds a pattern
 * that looks like a direct portfolio balance mutation, excluding the
 * one file that is explicitly allowed to contain them.
 */
class NoDirectPortfolioBalanceWritesTest extends TestCase
{
    /**
     * The one file allowed to contain direct balance writes.
     * All other app/ files must route through this service.
     */
    private const SANCTIONED_FILE = 'app/Services/BalanceMutationService.php';

    /**
     * Regex patterns that indicate a direct balance write.
     *
     * Intentionally narrow — catches only actual DB mutation calls:
     *   - ->update(['balance' => ...])    Eloquent mass-update
     *   - ->increment('balance', ...)     Eloquent increment
     *   - ->decrement('balance', ...)     Eloquent decrement
     *
     * Does NOT catch (no false positives):
     *   - "'balance' => (float) $this->balance"  resource serialization
     *   - "'balance' => 'decimal:2'"             model cast
     *   - "['balance' => 0]"                     array literal / factory
     *   - event payload / log context
     *
     * @var array<string>
     */
    private const FORBIDDEN_PATTERNS = [
        // ->update([ ... 'balance' => ...]) — requires the -> prefix so it's a call, not a key
        '/->update\s*\(\s*\[.*[\'"]balance[\'"]\s*=>/i',
        // Eloquent increment/decrement on the balance column
        '/->increment\s*\(\s*[\'"]balance[\'"]/i',
        '/->decrement\s*\(\s*[\'"]balance[\'"]/i',
    ];

    /**
     * Directories to skip.
     *
     * @var array<string>
     */
    private const SKIP_DIRS = [
        'vendor',
        'tests',
        'database',
        'config',
        'bootstrap',
        'storage',
        'resources',
        'public',
    ];

    public function test_no_direct_portfolio_balance_writes_outside_sanctioned_service(): void
    {
        $appDir = dirname(__DIR__, 2).'/app';
        $sanctionedPath = realpath(dirname(__DIR__, 2).'/'.self::SANCTIONED_FILE);
        $baseDir = dirname(__DIR__, 2);

        $violations = [];

        foreach ($this->phpFilesIn($appDir) as $file) {
            $realPath = $file->getRealPath();

            // Skip the one file that IS allowed to write balance directly
            if ($realPath === $sanctionedPath) {
                continue;
            }

            if ($this->isInSkippedDir($realPath)) {
                continue;
            }

            $lines = file($realPath, FILE_IGNORE_NEW_LINES);

            if ($lines === false) {
                continue;
            }

            foreach ($lines as $lineNumber => $line) {
                $trimmed = ltrim($line);

                // Ignore comment lines
                if (str_starts_with($trimmed, '//') ||
                    str_starts_with($trimmed, '*') ||
                    str_starts_with($trimmed, '#')) {
                    continue;
                }

                foreach (self::FORBIDDEN_PATTERNS as $pattern) {
                    if (preg_match($pattern, $line)) {
                        $rel = ltrim(str_replace($baseDir, '', $realPath), DIRECTORY_SEPARATOR);
                        $violations[] = "[{$rel}:{$lineNumber}] {$trimmed}";
                    }
                }
            }
        }

        $this->assertEmpty(
            $violations,
            "Direct portfolio balance writes found outside BalanceMutationService.\n\n".
            "Sanctioned paths:\n".
            "  BalanceMutationService::applyDelta()\n".
            "  BalanceMutationService::overwriteFromBroker()\n".
            "  BalanceMutationService::heal()\n\n".
            "Violations:\n".implode("\n", $violations)."\n\n".
            'Fix: route all balance mutations through BalanceMutationService.'
        );
    }

    /**
     * @return \Iterator<SplFileInfo>
     */
    private function phpFilesIn(string $dir): \Iterator
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                yield $file;
            }
        }
    }

    private function isInSkippedDir(string $realPath): bool
    {
        foreach (self::SKIP_DIRS as $dir) {
            if (str_contains($realPath, DIRECTORY_SEPARATOR.$dir.DIRECTORY_SEPARATOR)) {
                return true;
            }
        }

        return false;
    }
}
