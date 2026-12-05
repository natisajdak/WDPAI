<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\ErrorResponder;
use App\Http\Exception\MethodNotAllowedException;
use App\Http\Exception\NotFoundException;
use App\Http\Middleware\ErrorMiddleware;
use App\Http\Request;
use App\Http\RequestHandlerInterface;
use App\Http\Response;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fake\TestViewFactory;

/**
 * Każdy wyjątek kończy się kontrolowaną odpowiedzią w języku użytkownika, bez ujawniania szczegółów.
 */
final class ErrorResponderTest extends TestCase
{
    private Translator $translator;

    protected function setUp(): void
    {
        $this->translator = TestViewFactory::translator();
    }

    public function testNotFoundRendersTranslatedHtmlPage(): void
    {
        $response = $this->responder()->respond(new NotFoundException(), new Request('GET', '/forklifts/999'));

        self::assertSame(404, $response->status());
        self::assertStringContainsString('Nie znaleziono strony', $response->content());

        $this->translator->setLocale('en');
        $english = $this->responder()->respond(new NotFoundException(), new Request('GET', '/forklifts/999'));
        self::assertStringContainsString('Page not found', $english->content());
    }

    public function testApiErrorsAreJson(): void
    {
        $response = $this->responder()->respond(new NotFoundException(), new Request('GET', '/api/forklifts/999/availability'));

        self::assertSame(404, $response->status());
        self::assertStringStartsWith('application/json', (string) $response->header('Content-Type'));
        self::assertSame(
            ['error' => ['code' => 404, 'message' => 'Strona, której szukasz, nie istnieje albo została przeniesiona.']],
            json_decode($response->content(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function testMethodNotAllowedSendsAllowHeader(): void
    {
        $response = $this->responder()->respond(new MethodNotAllowedException(['GET', 'POST']), new Request('DELETE', '/forklifts'));

        self::assertSame(405, $response->status());
        self::assertSame('GET, POST', $response->header('Allow'));
    }

    public function testUnexpectedErrorHidesDetailsInProduction(): void
    {
        $this->expectErrorLog();

        $response = $this->responder(debug: false)->respond(new RuntimeException('SQLSTATE: hasło do bazy w DSN'), new Request('GET', '/dashboard'));

        self::assertSame(500, $response->status());
        self::assertStringContainsString('Coś poszło nie tak', $response->content());
        self::assertStringNotContainsString('SQLSTATE', $response->content());
        self::assertStringNotContainsString('RuntimeException', $response->content());
    }

    public function testUnexpectedErrorShowsEscapedDetailsInDebugMode(): void
    {
        $this->expectErrorLog();

        $response = $this->responder(debug: true)->respond(new RuntimeException('<b>szczegóły</b>'), new Request('GET', '/dashboard'));

        self::assertStringContainsString('RuntimeException: &lt;b&gt;szczegóły&lt;/b&gt;', $response->content());
    }

    public function testErrorMiddlewareTurnsExceptionIntoResponse(): void
    {
        $failing = new class implements RequestHandlerInterface {
            public function handle(Request $request): Response
            {
                throw new NotFoundException();
            }
        };

        $response = (new ErrorMiddleware($this->responder()))->process(new Request('GET', '/nie-ma'), $failing);

        self::assertSame(404, $response->status());
    }

    private function responder(bool $debug = false): ErrorResponder
    {
        return new ErrorResponder(TestViewFactory::view($this->translator), $this->translator, $debug);
    }
}
