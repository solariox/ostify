<?php

namespace App\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Dependencies point inwards: Infrastructure -> Application -> Domain.
 */
final class ArchitectureTest extends TestCase
{
    /**
     * @param list<string> $allowed
     */
    #[DataProvider('layers')]
    public function testALayerOnlyImportsWhatItMayKnow(string $directory, array $allowed): void
    {
        $files = glob(dirname(__DIR__, 2).'/src/'.$directory.'/*.php');
        self::assertNotEmpty($files);

        foreach ($files as $file) {
            preg_match_all('/^use (?:function |const )?([^;]+);/m', (string) file_get_contents($file), $imports);
            foreach ($imports[1] as $import) {
                self::assertTrue(
                    array_any($allowed, static fn (string $prefix): bool => str_starts_with($import, $prefix)),
                    sprintf('%s must not import %s.', basename($file), $import),
                );
            }
        }
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function layers(): iterable
    {
        yield 'domain' => ['Domain/Soundtrack', ['App\Domain\Soundtrack\\']];
        yield 'application' => ['Application/Soundtrack', ['App\Domain\Soundtrack\\', 'App\Application\Soundtrack\\']];
    }
}
