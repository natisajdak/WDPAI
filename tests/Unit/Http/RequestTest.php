<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Exception\BadRequestException;
use App\Http\Request;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RequestTest extends TestCase
{
    public function testQueryIgnoresArraysAndTrimsValues(): void
    {
        $request = new Request('GET', '/forklifts', ['status' => ' AVAILABLE ', 'fuel' => ['LPG', 'ELECTRIC']]);

        self::assertSame('AVAILABLE', $request->query('status'));
        self::assertNull($request->query('fuel'), 'Tablica ?fuel[]= nie trafia do filtra jako napis.');
        self::assertSame(['status' => ' AVAILABLE '], $request->queryParams());
        self::assertSame('?status=+AVAILABLE+&fuel%5B0%5D=LPG&fuel%5B1%5D=ELECTRIC', $request->queryString());
        self::assertSame('', (new Request('GET', '/'))->queryString());
    }

    public function testReadsJsonBodyOnlyWithJsonContentType(): void
    {
        $json = new Request('POST', '/api/reservations', headers: ['content-type' => 'application/json; charset=utf-8'], rawBody: '{"forklift_id": 3, "start": "2026-10-21T08:00"}');
        $form = new Request('POST', '/reservations', body: ['forklift_id' => '4'], headers: ['content-type' => 'text/plain'], rawBody: '{"forklift_id": 3}');

        self::assertSame(3, $json->input('forklift_id'));
        self::assertSame(['forklift_id' => 3, 'start' => '2026-10-21T08:00'], $json->all());
        self::assertSame('4', $form->input('forklift_id'));
        self::assertSame([], $form->json());
        self::assertSame('brak', $form->input('nie_ma', 'brak'));
    }

    #[DataProvider('invalidJsonBodies')]
    public function testInvalidJsonIsBadRequest(string $body): void
    {
        $request = new Request('POST', '/api/reservations', headers: ['content-type' => 'application/json'], rawBody: $body);

        $this->expectException(BadRequestException::class);

        $request->json();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidJsonBodies(): iterable
    {
        yield 'składnia' => ['{"forklift_id": '];
        yield 'skalar zamiast obiektu' => ['"tekst"'];
        yield 'zbyt głębokie zagnieżdżenie' => [str_repeat('[', 40) . str_repeat(']', 40)];
    }

    public function testWantsJsonForApiPathsAndAcceptHeader(): void
    {
        self::assertTrue((new Request('GET', '/api/me'))->wantsJson());
        self::assertTrue((new Request('GET', '/faults/1', headers: ['accept' => 'application/json']))->wantsJson());
        self::assertFalse((new Request('GET', '/apidocs'))->wantsJson());
        self::assertFalse((new Request('GET', '/faults/1', headers: ['accept' => 'text/html']))->wantsJson());
    }

    public function testSafeMethodsAndHttps(): void
    {
        self::assertTrue((new Request('HEAD', '/'))->isMethodSafe());
        self::assertFalse((new Request('POST', '/'))->isMethodSafe());
        self::assertTrue((new Request('GET', '/', server: ['HTTPS' => 'on']))->isSecure());
        self::assertTrue((new Request('GET', '/', headers: ['x-forwarded-proto' => 'https']))->isSecure());
        self::assertFalse((new Request('GET', '/'))->isSecure());
        self::assertSame('203.0.113.5', (new Request('GET', '/', server: ['REMOTE_ADDR' => '203.0.113.5']))->ip());
    }

    public function testWithMethodsReturnCopiesAndKeepOriginalUnchanged(): void
    {
        $original = new Request('GET', '/forklifts/7');
        $routed = $original->withRouteParams(['id' => '7'])->withAttribute('user', 'jan');

        self::assertSame('7', $routed->param('id'));
        self::assertSame(7, $routed->idParam());
        self::assertSame('jan', $routed->attribute('user'));
        self::assertNull($original->attribute('user'));

        $this->expectException(LogicException::class);
        $original->param('id');
    }

    #[DataProvider('paths')]
    public function testNormalizesPath(string $raw, string $expected): void
    {
        self::assertSame($expected, Request::normalizePath($raw));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function paths(): iterable
    {
        yield 'pusta' => ['', '/'];
        yield 'główna' => ['/', '/'];
        yield 'ukośnik na końcu' => ['/forklifts/', '/forklifts'];
        yield 'bez zmian' => ['/forklifts/4', '/forklifts/4'];
        yield 'podwójne ukośniki na brzegach' => ['//faults//', '/faults'];
    }
}
