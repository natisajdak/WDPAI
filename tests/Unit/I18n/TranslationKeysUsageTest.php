<?php

declare(strict_types=1);

namespace Tests\Unit\I18n;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Każdy klucz tłumaczenia wpisany w kodzie (PHP, szablony, JavaScript) musi istnieć w lang/pl.php.
 * Literówka w kluczu nie psuje strony, tylko pokazuje użytkownikowi surowy klucz, więc łapiemy ją tutaj.
 * Identyczny zestaw kluczy PL/EN sprawdza TranslatorTest, więc wystarczy porównać z jednym katalogiem.
 *
 * Kluczem jest napis w cudzysłowie o postaci „prefiks.reszta”, którego prefiks występuje w katalogu
 * (np. 'nav.dashboard', 'cron.result.udt_sent'). W JavaScripcie funkcja t() z i18n.js sama dodaje prefiks „js.”,
 * więc tam szukamy klucza z tym prefiksem. Klucze składane dynamicznie (sprintf) nie są tu sprawdzane.
 */
final class TranslationKeysUsageTest extends TestCase
{
    private const SCANNED = ['src', 'templates', 'public/assets/js'];

    public function testEveryKeyUsedInCodeExists(): void
    {
        $root = dirname(__DIR__, 3);
        $catalog = require $root . '/lang/pl.php';
        $prefixes = array_flip(array_map(static fn (string $key): string => strstr($key, '.', true) ?: $key, array_keys($catalog)));
        $missing = [];
        $checked = 0;

        foreach ($this->files($root) as $file) {
            preg_match_all('/([\'"`])([a-z][a-z0-9_]*(?:\.[a-z0-9_]+)+)\1/', (string) file_get_contents($file), $matches);
            $keyPrefix = str_ends_with($file, '.js') ? 'js.' : '';

            foreach (array_unique($matches[2]) as $candidate) {
                if (!isset($prefixes[strstr($candidate, '.', true)])) {
                    continue;
                }

                $checked++;

                if (!array_key_exists($keyPrefix . $candidate, $catalog)) {
                    $missing[] = substr($file, strlen($root) + 1) . ': ' . $keyPrefix . $candidate;
                }
            }
        }

        self::assertGreaterThan(300, $checked, 'Skaner powinien znaleźć setki kluczy. Sprawdź wyrażenie regularne.');
        self::assertSame([], $missing, "Brakujące klucze tłumaczeń:\n" . implode("\n", $missing));
    }

    /**
     * @return iterable<string>
     */
    private function files(string $root): iterable
    {
        foreach (self::SCANNED as $directory) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory, RecursiveDirectoryIterator::SKIP_DOTS));

            foreach ($iterator as $file) {
                if (in_array($file->getExtension(), ['php', 'js'], true)) {
                    yield $file->getPathname();
                }
            }
        }
    }
}
