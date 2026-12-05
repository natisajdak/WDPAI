<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware;

use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Request;
use App\Security\ContentSecurityPolicy;
use PHPUnit\Framework\TestCase;
use Tests\Fake\FixedResponseHandler;

final class SecurityHeadersMiddlewareTest extends TestCase
{
    public function testAddsSecurityHeadersToEveryResponse(): void
    {
        $csp = new ContentSecurityPolicy();
        $response = (new SecurityHeadersMiddleware($csp))->process(new Request('GET', '/'), new FixedResponseHandler());

        self::assertSame('nosniff', $response->header('X-Content-Type-Options'));
        self::assertSame('DENY', $response->header('X-Frame-Options'));
        self::assertSame('strict-origin-when-cross-origin', $response->header('Referrer-Policy'));
        self::assertStringContainsString('camera=()', (string) $response->header('Permissions-Policy'));
        self::assertSame($csp->header(), $response->header('Content-Security-Policy'));
    }

    public function testCspAllowsOnlyOwnScriptsAndOneInlineScriptWithNonce(): void
    {
        $csp = new ContentSecurityPolicy();
        $header = $csp->header();

        self::assertStringContainsString(sprintf("script-src 'self' 'nonce-%s'", $csp->nonce()), $header);
        self::assertStringContainsString("frame-ancestors 'none'", $header);
        self::assertStringContainsString("object-src 'none'", $header);
        self::assertStringContainsString("form-action 'self'", $header);
        self::assertStringNotContainsString('unsafe-inline', $header);
        self::assertStringNotContainsString('unsafe-eval', $header);
    }

    public function testNonceIsStableWithinRequestAndRandomBetweenRequests(): void
    {
        $first = new ContentSecurityPolicy();
        $second = new ContentSecurityPolicy();

        self::assertSame($first->nonce(), $first->nonce());
        self::assertNotSame($first->nonce(), $second->nonce());
        self::assertSame(16, strlen(base64_decode($first->nonce(), true) ?: ''), 'Nonce ma 128 bitów losowości.');
    }
}
