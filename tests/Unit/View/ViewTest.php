<?php

declare(strict_types=1);

namespace Tests\Unit\View;

use App\Domain\ValueObject\TimeRange;
use App\I18n\Translator;
use App\View\View;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fake\TestViewFactory;

/**
 * Kodowanie wyjścia (ochrona przed XSS) i pomocnicze metody szablonów.
 */
final class ViewTest extends TestCase
{
    private Translator $translator;

    private View $view;

    protected function setUp(): void
    {
        $this->translator = TestViewFactory::translator();
        $this->view = TestViewFactory::view($this->translator);
    }

    public function testEscapesHtmlAndQuotes(): void
    {
        self::assertSame(
            '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt; &amp; &apos;y&apos;',
            $this->view->e('<script>alert("x")</script> & \'y\''),
        );
    }

    public function testTranslationParametersAreEscaped(): void
    {
        self::assertSame(
            'Uruchom teraz zadanie &lt;img src=x onerror=alert(1)&gt;',
            $this->view->t('cron.run_label', ['job' => '<img src=x onerror=alert(1)>']),
        );
    }

    public function testUrlSkipsEmptyQueryValuesAndEscapesAmpersand(): void
    {
        self::assertSame(
            '/forklifts?status=AVAILABLE&amp;page=2',
            $this->view->url('/forklifts', ['status' => 'AVAILABLE', 'fuel' => '', 'sort' => null, 'page' => 2]),
        );
        self::assertSame('/forklifts?q=%22%3E%3Cscript%3E', $this->view->url('/forklifts', ['q' => '"><script>']));
    }

    public function testAssetUrlContainsVersionFromModificationTime(): void
    {
        self::assertMatchesRegularExpression('#^/assets/js/main\.js\?v=[1-9]\d+$#', $this->view->asset('js/main.js'));
        self::assertSame('/assets/nie-ma.css?v=0', $this->view->asset('nie-ma.css'));
    }

    public function testJsTranslationsContainOnlyJsKeysAsSafeJson(): void
    {
        $json = $this->view->jsTranslations();
        $messages = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        self::assertNotEmpty($messages);
        self::assertSame([], array_filter(array_keys($messages), static fn (string $key): bool => !str_starts_with($key, 'js.')));
        self::assertStringNotContainsString('<', $json, 'Znaki < są kodowane, więc nie da się zamknąć znacznika </script>.');
    }

    public function testPeriodShowsEndTimeOnlyWithinOneDay(): void
    {
        $sameDay = new TimeRange(new DateTimeImmutable('2026-10-20 08:00'), new DateTimeImmutable('2026-10-20 16:00'));
        $overnight = new TimeRange(new DateTimeImmutable('2026-10-20 22:00'), new DateTimeImmutable('2026-10-21 06:00'));

        self::assertSame('20.10.2026 08:00–16:00', $this->view->period($sameDay));
        self::assertSame('20.10.2026 22:00–21.10.2026 06:00', $this->view->period($overnight));

        $this->translator->setLocale('en');
        self::assertSame('2026-10-20 08:00–16:00', $this->view->period($sameDay));
    }

    public function testNumberUsesSeparatorsOfCurrentLanguage(): void
    {
        self::assertSame("2\u{00A0}500,5", $this->view->number(2500.5, 1));

        $this->translator->setLocale('en');
        self::assertSame('2,500.5', $this->view->number(2500.5, 1));
    }

    #[DataProvider('sections')]
    public function testCurrentSectionMatchesWholePathSegments(string $currentPath, string $section, bool $expected): void
    {
        $this->view->share('currentPath', $currentPath);

        self::assertSame($expected, $this->view->isCurrentSection($section));
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function sections(): iterable
    {
        yield 'ta sama ścieżka' => ['/forklifts', '/forklifts', true];
        yield 'podstrona sekcji' => ['/forklifts/4', '/forklifts', true];
        yield 'inny prefiks słowa' => ['/forklifts-old', '/forklifts', false];
        yield 'sekcja admina to nie sekcja operatora' => ['/admin/forklifts/1/edit', '/forklifts', false];
        yield 'strona główna nie pasuje do wszystkiego' => ['/faults', '/', false];
    }

    #[DataProvider('unsafeTemplateNames')]
    public function testRejectsTemplateNamesOutsideTemplatesDirectory(string $template): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->view->render($template);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unsafeTemplateNames(): iterable
    {
        yield 'wyjście w górę' => ['../config/app'];
        yield 'ścieżka bezwzględna' => ['/etc/passwd'];
        yield 'rozszerzenie' => ['errors/error.php'];
        yield 'bajt zerowy' => ["errors/error\0"];
    }
}
