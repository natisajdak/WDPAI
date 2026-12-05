<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware;

use App\Http\Middleware\MiddlewareInterface;
use App\Http\Middleware\MiddlewarePipeline;
use App\Http\Request;
use App\Http\RequestHandlerInterface;
use App\Http\Response;
use PHPUnit\Framework\TestCase;
use Tests\Fake\FixedResponseHandler;

final class MiddlewarePipelineTest extends TestCase
{
    /** @var list<string> */
    private array $log = [];

    public function testRunsMiddlewareInOrderAroundHandler(): void
    {
        $handler = new FixedResponseHandler();
        $pipeline = new MiddlewarePipeline([$this->tracing('A'), $this->tracing('B')], $handler);

        $response = $pipeline->handle(new Request('GET', '/'));

        self::assertSame(['A:przed', 'B:przed', 'B:po', 'A:po'], $this->log);
        self::assertSame('OK', $response->content());
        self::assertSame('B', $handler->received?->attribute('last'), 'Handler dostaje żądanie zmienione przez middleware.');
    }

    public function testMiddlewareCanStopTheChain(): void
    {
        $handler = new FixedResponseHandler();
        $blocking = new class implements MiddlewareInterface {
            public function process(Request $request, RequestHandlerInterface $next): Response
            {
                return new Response('Zablokowane', 403);
            }
        };

        $response = (new MiddlewarePipeline([$blocking, $this->tracing('A')], $handler))->handle(new Request('GET', '/'));

        self::assertSame(403, $response->status());
        self::assertNull($handler->received);
        self::assertSame([], $this->log);
    }

    public function testEmptyPipelineCallsHandlerDirectly(): void
    {
        $handler = new FixedResponseHandler();

        (new MiddlewarePipeline([], $handler))->handle(new Request('GET', '/'));

        self::assertNotNull($handler->received);
    }

    private function tracing(string $name): MiddlewareInterface
    {
        $log = &$this->log;

        return new class ($name, $log) implements MiddlewareInterface {
            /**
             * @param list<string> $log
             */
            public function __construct(private readonly string $name, private array &$log)
            {
            }

            public function process(Request $request, RequestHandlerInterface $next): Response
            {
                $this->log[] = $this->name . ':przed';
                $response = $next->handle($request->withAttribute('last', $this->name));
                $this->log[] = $this->name . ':po';

                return $response;
            }
        };
    }
}
