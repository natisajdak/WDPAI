<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\ConfigurationException;
use App\Core\Env;
use PHPUnit\Framework\TestCase;

/**
 * Konfiguracja z .env: brak wymaganej zmiennej albo zła wartość zatrzymuje start aplikacji czytelnym błędem.
 */
final class EnvTest extends TestCase
{
    private const NAME = 'CARGO_TEST_VARIABLE';

    protected function tearDown(): void
    {
        putenv(self::NAME);
    }

    public function testReadsStringOrDefault(): void
    {
        self::assertSame('domyślna', Env::string(self::NAME, 'domyślna'));

        putenv(self::NAME . '=wartość');
        self::assertSame('wartość', Env::string(self::NAME));
    }

    public function testMissingRequiredVariableIsConfigurationError(): void
    {
        putenv(self::NAME . '=');

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage(self::NAME);

        Env::string(self::NAME);
    }

    public function testParsesBooleans(): void
    {
        self::assertTrue(Env::bool(self::NAME, true), 'Brak zmiennej daje wartość domyślną.');

        foreach (['1' => true, 'true' => true, 'on' => true, '0' => false, 'false' => false, 'off' => false] as $raw => $expected) {
            putenv(self::NAME . '=' . $raw);
            self::assertSame($expected, Env::bool(self::NAME), (string) $raw);
        }

        putenv(self::NAME . '=tak');
        $this->expectException(ConfigurationException::class);
        Env::bool(self::NAME);
    }

    public function testParsesIntegers(): void
    {
        self::assertSame(3600, Env::int(self::NAME, 3600));

        putenv(self::NAME . '=1800');
        self::assertSame(1800, Env::int(self::NAME, 3600));

        putenv(self::NAME . '=30 minut');
        $this->expectException(ConfigurationException::class);
        Env::int(self::NAME, 3600);
    }
}
